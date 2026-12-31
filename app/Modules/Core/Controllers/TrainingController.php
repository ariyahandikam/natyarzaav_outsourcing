<?php

namespace App\Modules\Core\Controllers;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\Core\Models\TrainingAttendance;
use App\Modules\Core\Models\TrainingSession;
use App\Modules\Core\Services\NotificationService;
use App\Modules\Recruitment\Services\QrCodeService;
use App\Support\AuditLogger;
use App\Support\ExcelExporter;
use App\Support\SettingsRepository;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

class TrainingController extends Controller
{
    public function index(Request $request): View
    {
        $query = TrainingSession::query()
            ->with('creator')
            ->withCount([
                'attendances',
                'attendances as present_count' => fn ($q) => $q->where('status', 'present'),
                'attendances as excused_count' => fn ($q) => $q->where('status', 'excused'),
                'attendances as absent_count' => fn ($q) => $q->where('status', 'absent'),
            ]);

        if ($search = trim((string) $request->input('q'))) {
            $query->where(function ($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                    ->orWhere('code', 'like', "%{$search}%")
                    ->orWhere('location', 'like', "%{$search}%")
                    ->orWhere('instructor', 'like', "%{$search}%");
            });
        }

        if ($cat = $request->input('category')) {
            $query->where('category', $cat);
        }

        if ($status = $request->input('status')) {
            $query->where('status', $status);
        }

        $sessions = $query
            ->orderByDesc('session_date')
            ->orderByDesc('id')
            ->paginate(12)
            ->withQueryString();

        $summary = [
            'total_sessions' => TrainingSession::where('status', '!=', 'cancelled')->count(),
            'ongoing' => TrainingSession::where('status', 'ongoing')->count(),
            'completed' => TrainingSession::where('status', 'completed')->count(),
            'total_present' => TrainingAttendance::where('status', 'present')
                ->whereHas('session', fn ($q) => $q->where('status', '!=', 'cancelled'))
                ->count(),
        ];

        $categories = TrainingSession::CATEGORIES;
        $statuses = TrainingSession::STATUSES;

        return view('core.trainings.index', compact('sessions', 'summary', 'categories', 'statuses'));
    }

    public function create(): View
    {
        $categories = TrainingSession::CATEGORIES;
        $employees = User::query()
            ->operationalEmployees()
            ->where('status', 'active')
            ->with('category')
            ->orderBy('name')
            ->get();

        return view('core.trainings.create', compact('categories', 'employees'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:180'],
            'category' => ['required', 'string', Rule::in(array_keys(TrainingSession::CATEGORIES))],
            'session_date' => ['required', 'date'],
            'start_time' => ['nullable', 'date_format:H:i'],
            'end_time' => ['nullable', 'date_format:H:i'],
            'location' => ['required', 'string', 'max:180'],
            'instructor' => ['nullable', 'string', 'max:150'],
            'description' => ['nullable', 'string', 'max:3000'],
            'open_now' => ['nullable', 'boolean'],
            'target_scope' => ['required', Rule::in(['all_drivers', 'all_operational', 'selected'])],
            'participant_ids' => ['nullable', 'array'],
            'participant_ids.*' => ['integer', 'exists:users,id'],
        ]);

        $session = DB::transaction(function () use ($validated, $request) {
            $year = date('Y', strtotime($validated['session_date']));
            $seq = TrainingSession::whereYear('session_date', $year)->count() + 1;
            do {
                $code = sprintf('BMT-%s-%03d', $year, $seq);
                $seq++;
            } while (TrainingSession::where('code', $code)->exists());

            $checkinCode = $this->generateCheckinCode();

            $session = TrainingSession::create([
                'code' => $code,
                'title' => $validated['title'],
                'category' => $validated['category'],
                'session_date' => $validated['session_date'],
                'start_time' => ($validated['start_time'] ?? null) ?: null,
                'end_time' => ($validated['end_time'] ?? null) ?: null,
                'location' => $validated['location'],
                'instructor' => trim((string) ($validated['instructor'] ?? '')) ?: null,
                'description' => trim((string) ($validated['description'] ?? '')) ?: null,
                'status' => $request->boolean('open_now') ? 'ongoing' : 'scheduled',
                'checkin_code' => $checkinCode,
                'created_by' => $request->user()->id,
            ]);

            $targetUserIds = $this->resolveTargetUserIds(
                $validated['target_scope'],
                $validated['participant_ids'] ?? []
            );

            $now = now();
            $rows = [];
            foreach ($targetUserIds as $uid) {
                $rows[] = [
                    'training_session_id' => $session->id,
                    'user_id' => $uid,
                    'status' => 'invited',
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }

            if (! empty($rows)) {
                TrainingAttendance::insert($rows);
            }

            AuditLogger::log('core', 'training.created', $session, null, [
                'code' => $session->code,
                'title' => $session->title,
                'participants_count' => count($rows),
                'status' => $session->status,
            ]);

            return $session;
        });

        return redirect()
            ->route('trainings.show', $session)
            ->with('success', "Kegiatan {$session->title} ({$session->code}) berhasil dibuat.");
    }

    public function show(TrainingSession $training, QrCodeService $qr): View
    {
        $training->load([
            'creator',
            'attendances' => fn ($q) => $q->with(['user.category', 'marker'])
                ->join('users', 'users.id', '=', 'training_attendances.user_id')
                ->orderBy('users.name')
                ->select('training_attendances.*'),
        ]);

        $assignedIds = $training->attendances->pluck('user_id')->all();
        $availableUsers = User::query()
            ->operationalEmployees()
            ->where('status', 'active')
            ->whereNotIn('id', $assignedIds)
            ->with('category')
            ->orderBy('name')
            ->get();

        $currentDynamicCode = $training->currentDynamicCode();
        $secondsRemaining = $training->secondsUntilNextCode();
        $checkinUrl = route('trainings.mine', ['code' => $currentDynamicCode]);
        $checkinQrSvg = $qr->makeSvg($checkinUrl, 170);
        $projectorQrSvg = $qr->makeSvg($checkinUrl, 300);

        $stats = [
            'total' => $training->attendances->count(),
            'present' => $training->attendances->where('status', 'present')->count(),
            'excused' => $training->attendances->where('status', 'excused')->count(),
            'absent' => $training->attendances->where('status', 'absent')->count(),
            'invited' => $training->attendances->where('status', 'invited')->count(),
        ];

        return view('core.trainings.show', compact(
            'training',
            'availableUsers',
            'currentDynamicCode',
            'secondsRemaining',
            'checkinUrl',
            'checkinQrSvg',
            'projectorQrSvg',
            'stats'
        ));
    }

    public function dynamicCode(TrainingSession $training, QrCodeService $qr): JsonResponse
    {
        $presentCount = $training->attendances()->where('status', 'present')->count();
        $totalCount = $training->attendances()->count();

        if (! $training->isCheckinOpen()) {
            return response()->json([
                'open' => false,
                'status_label' => $training->statusLabel(),
                'present_count' => $presentCount,
                'total_count' => $totalCount,
            ]);
        }

        $code = $training->currentDynamicCode();
        $url = route('trainings.mine', ['code' => $code]);

        return response()->json([
            'open' => true,
            'code' => $code,
            'qr_svg' => $qr->makeSvg($url, 170),
            'projector_qr_svg' => $qr->makeSvg($url, 300),
            'seconds_remaining' => $training->secondsUntilNextCode(),
            'period_seconds' => TrainingSession::DYNAMIC_CODE_PERIOD_SECONDS,
            'present_count' => $presentCount,
            'total_count' => $totalCount,
        ])->header('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0');
    }

    public function updateStatus(Request $request, TrainingSession $training): RedirectResponse
    {
        $validated = $request->validate([
            'status' => ['required', Rule::in(array_keys(TrainingSession::STATUSES))],
            'mark_unmarked_absent' => ['nullable', 'boolean'],
        ]);

        $oldStatus = $training->status;
        $newStatus = $validated['status'];

        DB::transaction(function () use ($training, $newStatus, $request) {
            $training->update(['status' => $newStatus]);

            // Saat kegiatan diselesaikan, peserta yang belum absen otomatis ditandai Tidak Hadir
            if ($newStatus === 'completed' && $request->boolean('mark_unmarked_absent', true)) {
                $training->attendances()
                    ->where('status', 'invited')
                    ->update([
                        'status' => 'absent',
                        'attendance_method' => 'admin_manual',
                        'marked_by' => $request->user()->id,
                        'updated_at' => now(),
                    ]);
            }
        });

        AuditLogger::log('core', 'training.status_updated', $training, ['status' => $oldStatus], [
            'code' => $training->code,
            'status' => $newStatus,
        ]);

        if ($oldStatus !== 'ongoing' && $newStatus === 'ongoing') {
            NotificationService::sendToAllActiveDrivers(
                'training',
                'Absensi Bimtek Dibuka',
                "Kegiatan \"{$training->title}\" sedang berlangsung. Ketuk untuk scan QR / isi kode kehadiran.",
                route('trainings.mine'),
                'bi-mortarboard-fill',
                'success'
            );
        }

        return back()->with('success', "Status kegiatan diperbarui menjadi: {$training->statusLabel()}.");
    }

    public function saveAttendance(Request $request, TrainingSession $training): RedirectResponse
    {
        $validated = $request->validate([
            'attendance' => ['required', 'array'],
            'attendance.*.status' => ['required', Rule::in(array_keys(TrainingAttendance::STATUSES))],
            'attendance.*.notes' => ['nullable', 'string', 'max:255'],
        ]);

        $actorId = $request->user()->id;
        $now = now();

        DB::transaction(function () use ($training, $validated, $actorId, $now) {
            $existing = $training->attendances()->get()->keyBy('id');

            foreach ($validated['attendance'] as $attId => $row) {
                $record = $existing->get((int) $attId);
                if (! $record) {
                    continue;
                }

                $newStatus = $row['status'];
                $notes = trim((string) ($row['notes'] ?? '')) ?: null;

                $record->update([
                    'status' => $newStatus,
                    'notes' => $notes,
                    'checked_in_at' => $newStatus === 'present' ? ($record->checked_in_at ?? $now) : null,
                    'attendance_method' => $newStatus === 'invited'
                        ? null
                        : ($record->attendance_method === 'self_code' && $newStatus === 'present' ? 'self_code' : 'admin_manual'),
                    'marked_by' => $actorId,
                ]);
            }
        });

        AuditLogger::log('core', 'training.attendance_saved', $training, null, [
            'code' => $training->code,
            'present_count' => $training->attendances()->where('status', 'present')->count(),
        ]);

        return back()->with('success', 'Daftar kehadiran peserta berhasil disimpan.');
    }

    public function markAllPresent(Request $request, TrainingSession $training): RedirectResponse
    {
        $now = now();
        $training->attendances()
            ->where('status', '!=', 'present')
            ->update([
                'status' => 'present',
                'checked_in_at' => $now,
                'attendance_method' => 'admin_manual',
                'marked_by' => $request->user()->id,
                'updated_at' => $now,
            ]);

        AuditLogger::log('core', 'training.marked_all_present', $training, null, [
            'code' => $training->code,
        ]);

        return back()->with('success', 'Seluruh peserta telah ditandai Hadir.');
    }

    public function addParticipants(Request $request, TrainingSession $training): RedirectResponse
    {
        $validated = $request->validate([
            'user_ids' => ['required', 'array', 'min:1'],
            'user_ids.*' => ['integer', 'exists:users,id'],
        ]);

        $now = now();
        $added = 0;
        foreach (array_unique($validated['user_ids']) as $uid) {
            $exists = $training->attendances()->where('user_id', $uid)->exists();
            if (! $exists) {
                TrainingAttendance::create([
                    'training_session_id' => $training->id,
                    'user_id' => $uid,
                    'status' => 'invited',
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
                $added++;
            }
        }

        return back()->with('success', "{$added} peserta baru ditambahkan ke kegiatan ini.");
    }

    public function printAttendance(TrainingSession $training): View
    {
        $training->load([
            'creator',
            'attendances' => fn ($q) => $q->with('user.category')
                ->join('users', 'users.id', '=', 'training_attendances.user_id')
                ->orderBy('users.name')
                ->select('training_attendances.*'),
        ]);

        $organization = SettingsRepository::get('organization_name', 'PT. Natyarza Artha Vardhana');
        $orgAddress = SettingsRepository::get(
            'organization_address',
            'Jl. Santosa Asih III No. 39, Kelurahan Cipamokolan, Kecamatan Rancasari, Kota Bandung, Jawa Barat 40292'
        );
        $orgPhone = SettingsRepository::get('organization_phone', '08212300627');
        $orgEmail = SettingsRepository::get('organization_email', 'Natyarzaarthavardhana@gmail.com');
        $signerName = SettingsRepository::get('contract_signer_name', 'Zata Amani');
        $signerTitle = SettingsRepository::get('contract_signer_title', 'Direktur');
        $city = SettingsRepository::get('contract_city', 'Bandung');

        return view('core.trainings.print', compact(
            'training',
            'organization',
            'orgAddress',
            'orgPhone',
            'orgEmail',
            'signerName',
            'signerTitle',
            'city'
        ));
    }

    public function recap(Request $request): View
    {
        $rows = $this->buildRecapRows($request);
        $categories = TrainingSession::CATEGORIES;

        $summary = [
            'total_employees' => $rows->count(),
            'always_present' => $rows->where('predicate', 'always')->count(),
            'active_participants' => $rows->where('predicate', 'active')->count(),
            'needs_attention' => $rows->where('predicate', 'needs_attention')->count(),
        ];

        return view('core.trainings.recap', compact('rows', 'summary', 'categories'));
    }

    public function exportRecapCsv(Request $request): Response
    {
        $rows = $this->buildRecapRows($request);
        $filename = 'rekap-keaktifan-bimtek-'.now()->format('Ymd-His').'.xlsx';

        $headers = [
            'Nama Lengkap',
            'No. Identitas',
            'Kategori',
            'No. HP',
            'Total Kegiatan Diundang',
            'Total Hadir',
            'Total Izin',
            'Total Tidak Hadir',
            'Persentase Kehadiran (%)',
            'Predikat Keaktifan',
        ];

        $data = [];
        foreach ($rows as $r) {
            $data[] = [
                $r['user']->name,
                $r['user']->identity_number ?? '',
                $r['user']->category?->name ?? '',
                $r['user']->phone ?? '',
                (int) $r['total_sessions'],
                (int) $r['present_count'],
                (int) $r['excused_count'],
                (int) $r['absent_count'],
                $r['rate'] !== null ? $r['rate'].'%' : '-',
                $r['predicate_label'],
            ];
        }

        return ExcelExporter::download(
            filename: $filename,
            sheetName: 'Rekap Bimtek',
            title: 'Rekap Keaktifan Bimtek & Pembinaan Driver',
            headers: $headers,
            rows: $data
        );
    }

    public function mine(Request $request): View
    {
        $user = $request->user();
        $prefillCode = strtoupper(trim((string) $request->query('code', '')));

        $openSessions = TrainingSession::query()
            ->where('status', 'ongoing')
            ->orderByDesc('session_date')
            ->get();

        $attendances = $user->trainingAttendances()
            ->with('session')
            ->whereHas('session', fn ($q) => $q->where('status', '!=', 'cancelled'))
            ->get()
            ->sortByDesc(fn ($a) => $a->session?->session_date?->timestamp ?? 0)
            ->values();

        $totalSessions = $attendances->count();
        $presentCount = $attendances->where('status', 'present')->count();
        $rate = $totalSessions > 0 ? (int) round(($presentCount / $totalSessions) * 100) : null;

        return view('core.trainings.mine', compact(
            'openSessions',
            'attendances',
            'prefillCode',
            'totalSessions',
            'presentCount',
            'rate'
        ));
    }

    public function selfCheckIn(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'checkin_code' => ['required', 'string', 'max:12'],
        ], [
            'checkin_code.required' => 'Masukkan kode absensi Bimtek terlebih dahulu.',
        ]);

        $code = strtoupper(trim($validated['checkin_code']));
        $ongoingSessions = TrainingSession::where('status', 'ongoing')->get();

        $session = $ongoingSessions->first(fn (TrainingSession $s) => $s->matchesDynamicCode($code));

        if (! $session) {
            $expiredMatch = $ongoingSessions->first(fn (TrainingSession $s) => $s->isRecentlyExpiredCode($code));
            if ($expiredMatch) {
                return back()->withInput()->withErrors([
                    'checkin_code' => 'Kode sudah kedaluwarsa. Silakan masukkan kode terbaru yang sedang tampil di layar Admin/Pembina.',
                ]);
            }

            return back()->withInput()->withErrors([
                'checkin_code' => "Kode '{$code}' tidak valid atau absensi kegiatan belum dibuka. Periksa kode terbaru dari Admin/Pembina.",
            ]);
        }

        $user = $request->user();
        $attendance = TrainingAttendance::firstOrNew([
            'training_session_id' => $session->id,
            'user_id' => $user->id,
        ]);

        if ($attendance->exists && $attendance->status === 'present') {
            return redirect()
                ->route('trainings.mine')
                ->with('success', "Anda sudah tercatat Hadir pada kegiatan \"{$session->title}\" pukul {$attendance->checked_in_at?->format('H:i')} WIB.");
        }

        $attendance->fill([
            'status' => 'present',
            'checked_in_at' => now(),
            'attendance_method' => 'self_code',
            'marked_by' => $user->id,
        ])->save();

        AuditLogger::log('core', 'training.self_checked_in', $attendance, null, [
            'session_code' => $session->code,
            'user_id' => $user->id,
        ]);

        return redirect()
            ->route('trainings.mine')
            ->with('success', "Absensi berhasil! Anda tercatat Hadir pada kegiatan \"{$session->title}\".");
    }

    /**
     * @return Collection<int, array<string, mixed>>
     */
    private function buildRecapRows(Request $request): Collection
    {
        $dateFrom = $request->input('date_from');
        $dateTo = $request->input('date_to');
        $category = $request->input('category');
        $predicateFilter = $request->input('predicate');
        $search = trim((string) $request->input('q'));

        $usersQuery = User::query()
            ->operationalEmployees()
            ->where('status', 'active')
            ->with([
                'category',
                'trainingAttendances' => function ($q) use ($dateFrom, $dateTo, $category) {
                    $q->whereHas('session', function ($sq) use ($dateFrom, $dateTo, $category) {
                        $sq->where('status', '!=', 'cancelled');
                        if ($dateFrom) {
                            $sq->whereDate('session_date', '>=', $dateFrom);
                        }
                        if ($dateTo) {
                            $sq->whereDate('session_date', '<=', $dateTo);
                        }
                        if ($category) {
                            $sq->where('category', $category);
                        }
                    });
                },
            ]);

        if ($search !== '') {
            $usersQuery->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('username', 'like', "%{$search}%")
                    ->orWhere('identity_number', 'like', "%{$search}%")
                    ->orWhere('phone', 'like', "%{$search}%");
            });
        }

        $rows = $usersQuery->orderBy('name')->get()->map(function (User $u) {
            $atts = $u->trainingAttendances;
            $total = $atts->count();
            $present = $atts->where('status', 'present')->count();
            $excused = $atts->where('status', 'excused')->count();
            $absent = $atts->where('status', 'absent')->count();
            $pending = $atts->where('status', 'invited')->count();
            $rate = $total > 0 ? (int) round(($present / $total) * 100) : null;

            if ($total === 0) {
                $predicate = 'none';
                $predicateLabel = 'Belum Ada Kegiatan';
                $predicateClass = 'bg-light text-muted border';
            } elseif ($present === $total) {
                $predicate = 'always';
                $predicateLabel = 'Selalu Ikut (100%)';
                $predicateClass = 'bg-success';
            } elseif ($rate >= 75) {
                $predicate = 'active';
                $predicateLabel = 'Aktif';
                $predicateClass = 'bg-primary';
            } else {
                $predicate = 'needs_attention';
                $predicateLabel = 'Perlu Pembinaan';
                $predicateClass = 'bg-danger';
            }

            return [
                'user' => $u,
                'total_sessions' => $total,
                'present_count' => $present,
                'excused_count' => $excused,
                'absent_count' => $absent,
                'pending_count' => $pending,
                'rate' => $rate,
                'predicate' => $predicate,
                'predicate_label' => $predicateLabel,
                'predicate_class' => $predicateClass,
            ];
        });

        if ($predicateFilter) {
            $rows = $rows->where('predicate', $predicateFilter);
        }

        return $rows
            ->sortByDesc(fn ($r) => [($r['rate'] ?? -1), $r['present_count']])
            ->values();
    }

    /**
     * @param  array<int, int|string>  $selectedIds
     * @return array<int, int>
     */
    private function resolveTargetUserIds(string $scope, array $selectedIds): array
    {
        if ($scope === 'all_drivers') {
            return User::query()
                ->operationalEmployees()
                ->where('status', 'active')
                ->whereHas('category', fn ($q) => $q->where('code', 'sopir_angkot'))
                ->pluck('id')
                ->all();
        }

        if ($scope === 'all_operational') {
            return User::query()
                ->operationalEmployees()
                ->where('status', 'active')
                ->pluck('id')
                ->all();
        }

        return User::query()
            ->operationalEmployees()
            ->whereIn('id', array_map('intval', $selectedIds))
            ->pluck('id')
            ->all();
    }

    private function generateCheckinCode(): string
    {
        $alphabet = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
        do {
            $code = '';
            for ($i = 0; $i < 6; $i++) {
                $code .= $alphabet[random_int(0, strlen($alphabet) - 1)];
            }
        } while (TrainingSession::where('checkin_code', $code)->exists());

        return $code;
    }
}
