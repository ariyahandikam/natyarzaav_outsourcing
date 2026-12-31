<?php

namespace App\Modules\Core\Controllers;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\Core\Models\LeaveRequest;
use App\Modules\Core\Services\NotificationService;
use App\Modules\Core\Services\PrivateFileService;
use App\Support\AuditLogger;
use App\Support\ExcelExporter;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

class LeaveRequestController extends Controller
{
    // ================== DRIVER ROUTES ==================

    public function mine(Request $request): View
    {
        $user = $request->user();
        $now = now();
        $nextMonth = $now->copy()->addMonthNoOverflow();
        $quota = LeaveRequest::monthlyQuota();
        $usedThisMonth = LeaveRequest::usedQuotaForMonth($user->id, (int) $now->year, (int) $now->month);
        $remaining = max(0, $quota - $usedThisMonth);
        $usedNextMonth = LeaveRequest::usedQuotaForMonth($user->id, (int) $nextMonth->year, (int) $nextMonth->month);
        $remainingNextMonth = max(0, $quota - $usedNextMonth);

        $leaves = LeaveRequest::query()
            ->with('decider')
            ->where('user_id', $user->id)
            ->latest('created_at')
            ->paginate(15);

        return view('core.leaves.mine', compact(
            'leaves',
            'quota',
            'usedThisMonth',
            'remaining',
            'nextMonth',
            'usedNextMonth',
            'remainingNextMonth'
        ));
    }

    public function createSelf(Request $request): View
    {
        $user = $request->user();
        $now = now();
        $quota = LeaveRequest::monthlyQuota();
        $usedThisMonth = LeaveRequest::usedQuotaForMonth($user->id, (int) $now->year, (int) $now->month);
        $remaining = max(0, $quota - $usedThisMonth);

        return view('core.leaves.create-self', compact('quota', 'usedThisMonth', 'remaining'));
    }

    public function storeSelf(Request $request, PrivateFileService $files): RedirectResponse
    {
        $user = $request->user();

        $validated = $request->validate([
            'type' => ['required', Rule::in(array_keys(LeaveRequest::TYPE_LABELS))],
            'start_date' => ['required', 'date'],
            'end_date' => ['required', 'date', 'after_or_equal:start_date'],
            'reason' => ['required', 'string', 'min:5', 'max:1000'],
            'attachment' => ['nullable', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:4096'],
            'attachment_base64' => ['nullable', 'string', 'max:6000000'],
        ], [
            'end_date.after_or_equal' => 'Tanggal selesai tidak boleh lebih awal dari tanggal mulai.',
        ]);

        $hasFile = $request->hasFile('attachment');
        $rawBase64 = (string) ($validated['attachment_base64'] ?? '');
        $decodedCameraBytes = null;

        if (! $hasFile && $rawBase64 !== '') {
            if (preg_match('/^data:image\/(jpeg|jpg|png);base64,(.+)$/i', $rawBase64, $m)) {
                $decoded = base64_decode($m[2], true);
                if ($decoded !== false && strlen($decoded) > 100 && strlen($decoded) <= 4 * 1024 * 1024) {
                    $decodedCameraBytes = $decoded;
                }
            }
        }

        if (! $hasFile && $decodedCameraBytes === null) {
            return back()
                ->withErrors(['attachment' => 'Bukti lampiran wajib diunggah (untuk Sakit ≥ 2 hari wajib Surat Keterangan Dokter).'])
                ->withInput();
        }

        $start = Carbon::parse($validated['start_date'])->startOfDay();
        $end = Carbon::parse($validated['end_date'])->startOfDay();
        $totalDays = (int) $start->diffInDays($end) + 1;

        if ($totalDays > 30) {
            return back()
                ->withErrors(['end_date' => 'Durasi pengajuan maksimal 30 hari per sekali pengajuan.'])
                ->withInput();
        }

        // Cek kuota bulanan pada bulan tanggal mulai
        $quota = LeaveRequest::monthlyQuota();
        $used = LeaveRequest::usedQuotaForMonth($user->id, (int) $start->year, (int) $start->month);
        if ($used >= $quota) {
            $bulanLabel = $start->copy()->locale('id')->translatedFormat('F Y');

            return back()
                ->withErrors(['start_date' => "Kuota pengajuan Izin/Sakit/Cuti Anda pada bulan {$bulanLabel} sudah habis ({$used}/{$quota} kali). Hubungi Admin bila ada keadaan darurat."])
                ->withInput();
        }

        // Cek bentrok tanggal
        if (LeaveRequest::hasOverlap($user->id, $start->toDateString(), $end->toDateString())) {
            return back()
                ->withErrors(['start_date' => 'Tanggal yang dipilih bentrok dengan pengajuan Izin/Sakit/Cuti lain yang masih menunggu atau sudah disetujui.'])
                ->withInput();
        }

        if ($hasFile) {
            $stored = $files->storeUploadedFile($request->file('attachment'), 'leave_attachments/'.$user->id, true);
        } else {
            $stored = $files->storeRawBytes(
                $decodedCameraBytes,
                'leave_attachments/'.$user->id,
                'bukti-izin-'.now()->format('Ymd-His').'.jpg',
                'image/jpeg',
                true
            );
        }

        $leave = LeaveRequest::create([
            'request_number' => LeaveRequest::generateNumber($start),
            'user_id' => $user->id,
            'submitted_by' => $user->id,
            'submitted_via' => 'driver',
            'type' => $validated['type'],
            'start_date' => $start->toDateString(),
            'end_date' => $end->toDateString(),
            'total_days' => $totalDays,
            'reason' => trim($validated['reason']),
            'attachment_path' => $stored['path'],
            'attachment_mime' => $stored['mime_type'],
            'attachment_name' => $stored['original_name'],
            'status' => 'pending',
        ]);

        AuditLogger::log('core', 'leave.submitted', $leave, null, [
            'request_number' => $leave->request_number,
            'type' => $leave->type,
            'start_date' => $leave->start_date->toDateString(),
            'end_date' => $leave->end_date->toDateString(),
            'total_days' => $leave->total_days,
        ]);

        return redirect()
            ->route('leaves.mine.show', $leave)
            ->with('success', "Pengajuan {$leave->typeLabel()} ({$leave->request_number}) berhasil dikirim dan menunggu persetujuan Admin.");
    }

    public function showMine(Request $request, LeaveRequest $leave): View
    {
        abort_unless((int) $leave->user_id === (int) $request->user()->id, 403);
        $leave->load(['decider', 'canceller']);

        return view('core.leaves.show-mine', compact('leave'));
    }

    public function cancelSelf(Request $request, LeaveRequest $leave): RedirectResponse
    {
        abort_unless((int) $leave->user_id === (int) $request->user()->id, 403);

        if ($leave->status !== 'pending') {
            return back()->with('error', 'Hanya pengajuan berstatus Menunggu Persetujuan yang dapat dibatalkan sendiri.');
        }

        $leave->update([
            'status' => 'cancelled',
            'cancelled_by' => $request->user()->id,
            'cancelled_at' => now(),
            'decision_note' => 'Dibatalkan oleh driver sebelum diproses Admin.',
        ]);

        AuditLogger::log('core', 'leave.cancelled_by_driver', $leave, null, [
            'request_number' => $leave->request_number,
        ]);

        return redirect()
            ->route('leaves.mine')
            ->with('success', "Pengajuan {$leave->request_number} berhasil dibatalkan. Kuota bulanan Anda kembali tersedia.");
    }

    // ================== ADMIN / STAFF ROUTES ==================

    public function index(Request $request): View
    {
        $status = (string) $request->input('status', 'all');
        $type = (string) $request->input('type', 'all');
        $month = $request->has('month')
            ? (string) $request->input('month')
            : ($status === 'pending' ? '' : now()->format('Y-m'));
        $search = trim((string) $request->input('q'));

        $query = LeaveRequest::query()
            ->with(['user', 'decider'])
            ->when(array_key_exists($status, LeaveRequest::STATUS_LABELS), fn ($q) => $q->where('status', $status))
            ->when(array_key_exists($type, LeaveRequest::TYPE_LABELS), fn ($q) => $q->where('type', $type))
            ->when($month !== '' && preg_match('/^\d{4}-\d{2}$/', $month), function ($q) use ($month) {
                [$y, $m] = explode('-', $month);
                $q->whereYear('created_at', (int) $y)->whereMonth('created_at', (int) $m);
            })
            ->when($search !== '', fn ($q) => $q->where(function ($sub) use ($search) {
                $sub->where('request_number', 'like', "%{$search}%")
                    ->orWhere('reason', 'like', "%{$search}%")
                    ->orWhereHas('user', fn ($u) => $u->where('name', 'like', "%{$search}%")
                        ->orWhere('username', 'like', "%{$search}%")
                        ->orWhere('phone', 'like', "%{$search}%"));
            }));

        $leaves = $query
            ->orderByRaw("CASE WHEN status = 'pending' THEN 0 ELSE 1 END")
            ->latest('created_at')
            ->paginate(20)
            ->withQueryString();

        $today = now()->toDateString();
        $stats = [
            'pending' => LeaveRequest::where('status', 'pending')->count(),
            'active_today' => LeaveRequest::where('status', 'approved')->coveringDate($today)->count(),
            'approved_month' => LeaveRequest::where('status', 'approved')
                ->whereYear('start_date', now()->year)
                ->whereMonth('start_date', now()->month)
                ->count(),
            'quota' => LeaveRequest::monthlyQuota(),
        ];

        return view('core.leaves.index', compact('leaves', 'status', 'type', 'month', 'search', 'stats'));
    }

    public function create(): View
    {
        $drivers = User::query()
            ->whereHas('category', fn ($q) => $q->where('requires_attendance', true))
            ->where('status', 'active')
            ->orderBy('name')
            ->get(['id', 'name', 'username', 'identity_number']);

        $quota = LeaveRequest::monthlyQuota();

        return view('core.leaves.create', compact('drivers', 'quota'));
    }

    public function store(Request $request, PrivateFileService $files): RedirectResponse
    {
        $validated = $request->validate([
            'user_id' => ['required', 'exists:users,id'],
            'type' => ['required', Rule::in(array_keys(LeaveRequest::TYPE_LABELS))],
            'start_date' => ['required', 'date'],
            'end_date' => ['required', 'date', 'after_or_equal:start_date'],
            'reason' => ['required', 'string', 'min:3', 'max:1000'],
            'attachment' => ['nullable', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:4096'],
            'initial_status' => ['required', Rule::in(['pending', 'approved'])],
            'decision_note' => ['nullable', 'string', 'max:500'],
        ]);

        $start = Carbon::parse($validated['start_date'])->startOfDay();
        $end = Carbon::parse($validated['end_date'])->startOfDay();
        $totalDays = (int) $start->diffInDays($end) + 1;

        if (LeaveRequest::hasOverlap((int) $validated['user_id'], $start->toDateString(), $end->toDateString())) {
            return back()
                ->withErrors(['start_date' => 'Tanggal bentrok dengan pengajuan lain milik driver ini yang masih Menunggu / Disetujui.'])
                ->withInput();
        }

        $attPath = null;
        $attMime = null;
        $attName = null;
        if ($request->hasFile('attachment')) {
            $stored = $files->storeUploadedFile($request->file('attachment'), 'leave_attachments/'.$validated['user_id'], true);
            $attPath = $stored['path'];
            $attMime = $stored['mime_type'];
            $attName = $stored['original_name'];
        }

        $isApproved = $validated['initial_status'] === 'approved';
        $leave = LeaveRequest::create([
            'request_number' => LeaveRequest::generateNumber($start),
            'user_id' => $validated['user_id'],
            'submitted_by' => $request->user()->id,
            'submitted_via' => 'admin',
            'type' => $validated['type'],
            'start_date' => $start->toDateString(),
            'end_date' => $end->toDateString(),
            'total_days' => $totalDays,
            'reason' => trim($validated['reason']),
            'attachment_path' => $attPath,
            'attachment_mime' => $attMime,
            'attachment_name' => $attName,
            'status' => $validated['initial_status'],
            'decision_note' => $validated['decision_note'] ?? null,
            'decided_by' => $isApproved ? $request->user()->id : null,
            'decided_at' => $isApproved ? now() : null,
        ]);

        AuditLogger::log('core', 'leave.admin_created', $leave, null, [
            'request_number' => $leave->request_number,
            'type' => $leave->type,
            'status' => $leave->status,
        ]);

        return redirect()
            ->route('leaves.admin.show', $leave)
            ->with('success', "Pengajuan {$leave->typeLabel()} ({$leave->request_number}) berhasil dicatat.");
    }

    public function show(LeaveRequest $leave): View
    {
        $leave->load(['user', 'submitter', 'decider', 'canceller']);
        $quota = LeaveRequest::monthlyQuota();
        $usedMonth = LeaveRequest::usedQuotaForMonth(
            $leave->user_id,
            (int) $leave->start_date->year,
            (int) $leave->start_date->month
        );

        return view('core.leaves.show', compact('leave', 'quota', 'usedMonth'));
    }

    public function approve(Request $request, LeaveRequest $leave): RedirectResponse
    {
        if ($leave->status !== 'pending') {
            return back()->with('error', 'Hanya pengajuan berstatus Menunggu Persetujuan yang dapat disetujui.');
        }

        $validated = $request->validate([
            'decision_note' => ['nullable', 'string', 'max:500'],
        ]);

        $leave->update([
            'status' => 'approved',
            'decision_note' => trim((string) ($validated['decision_note'] ?? '')) ?: null,
            'decided_by' => $request->user()->id,
            'decided_at' => now(),
        ]);

        AuditLogger::log('core', 'leave.approved', $leave, ['status' => 'pending'], [
            'status' => 'approved',
            'decision_note' => $leave->decision_note,
        ]);

        NotificationService::sendToUser(
            $leave->user_id,
            'leave',
            "Pengajuan {$leave->typeLabel()} Disetujui",
            "Pengajuan {$leave->request_number} ({$leave->formattedDateRange()}) telah disetujui Admin.",
            route('leaves.mine.show', $leave),
            'bi-calendar2-check-fill',
            'success'
        );

        return back()->with('success', "Pengajuan {$leave->request_number} berhasil DISETUJUI. Absensi driver otomatis dikunci pada tanggal tersebut.");
    }

    public function reject(Request $request, LeaveRequest $leave): RedirectResponse
    {
        if ($leave->status !== 'pending') {
            return back()->with('error', 'Hanya pengajuan berstatus Menunggu Persetujuan yang dapat ditolak.');
        }

        $validated = $request->validate([
            'decision_note' => ['required', 'string', 'min:3', 'max:500'],
        ], [
            'decision_note.required' => 'Alasan penolakan wajib diisi agar driver mengetahui alasannya.',
        ]);

        $leave->update([
            'status' => 'rejected',
            'decision_note' => trim($validated['decision_note']),
            'decided_by' => $request->user()->id,
            'decided_at' => now(),
        ]);

        AuditLogger::log('core', 'leave.rejected', $leave, ['status' => 'pending'], [
            'status' => 'rejected',
            'decision_note' => $leave->decision_note,
        ]);

        NotificationService::sendToUser(
            $leave->user_id,
            'leave',
            "Pengajuan {$leave->typeLabel()} Ditolak",
            "Pengajuan {$leave->request_number} ditolak: {$leave->decision_note}",
            route('leaves.mine.show', $leave),
            'bi-calendar2-x-fill',
            'danger'
        );

        return back()->with('success', "Pengajuan {$leave->request_number} telah ditolak. Kuota bulanan driver kembali tersedia.");
    }

    public function revoke(Request $request, LeaveRequest $leave): RedirectResponse
    {
        if ($leave->status !== 'approved') {
            return back()->with('error', 'Hanya pengajuan yang sudah Disetujui yang dapat dibatalkan.');
        }

        $validated = $request->validate([
            'decision_note' => ['required', 'string', 'min:3', 'max:500'],
        ], [
            'decision_note.required' => 'Alasan pembatalan wajib diisi.',
        ]);

        $leave->update([
            'status' => 'cancelled',
            'decision_note' => trim($validated['decision_note']),
            'cancelled_by' => $request->user()->id,
            'cancelled_at' => now(),
        ]);

        AuditLogger::log('core', 'leave.revoked', $leave, ['status' => 'approved'], [
            'status' => 'cancelled',
            'decision_note' => $leave->decision_note,
        ]);

        NotificationService::sendToUser(
            $leave->user_id,
            'leave',
            "Izin/Cuti {$leave->request_number} Dibatalkan",
            "Admin membatalkan izin/cuti ({$leave->formattedDateRange()}). Absensi aktif kembali & kuota dipulihkan.",
            route('leaves.mine.show', $leave),
            'bi-arrow-counterclockwise',
            'warning'
        );

        return back()->with('success', "Izin/Cuti {$leave->request_number} berhasil dibatalkan. Tombol absensi driver aktif kembali dan kuota bulanan dipulihkan.");
    }

    public function streamAttachment(Request $request, LeaveRequest $leave, PrivateFileService $files): Response
    {
        $user = $request->user();
        $isOwner = (int) $leave->user_id === (int) $user->id;
        $isStaff = $user->hasRole('Super Admin') || $user->can('leaves.view');

        abort_unless($isOwner || $isStaff, 403);
        abort_unless($leave->attachment_path && Storage::disk('local')->exists($leave->attachment_path), 404);

        return $files->streamInline(
            $leave->attachment_path,
            $leave->attachment_mime ?: 'application/octet-stream',
            $leave->attachment_name ?: 'bukti-'.$leave->request_number,
            true,
            'local'
        );
    }

    public function exportExcel(Request $request): Response
    {
        $status = (string) $request->input('status', 'all');
        $type = (string) $request->input('type', 'all');
        $month = $request->has('month') ? (string) $request->input('month') : now()->format('Y-m');

        $rows = LeaveRequest::query()
            ->with(['user', 'decider'])
            ->when(array_key_exists($status, LeaveRequest::STATUS_LABELS), fn ($q) => $q->where('status', $status))
            ->when(array_key_exists($type, LeaveRequest::TYPE_LABELS), fn ($q) => $q->where('type', $type))
            ->when($month !== '' && preg_match('/^\d{4}-\d{2}$/', $month), function ($q) use ($month) {
                [$y, $m] = explode('-', $month);
                $q->whereYear('created_at', (int) $y)->whereMonth('created_at', (int) $m);
            })
            ->latest('created_at')
            ->get();

        AuditLogger::log('core', 'leave.exported_excel', null, null, ['rows_count' => $rows->count(), 'month' => $month ?: 'semua']);

        $headers = [
            'No. Pengajuan',
            'Tanggal Pengajuan',
            'Nama Driver',
            'No. Identitas',
            'Jenis',
            'Tanggal Mulai Izin',
            'Tanggal Selesai Izin',
            'Durasi (Hari)',
            'Alasan',
            'Status',
            'Diproses Oleh',
            'Catatan Admin',
        ];

        $data = [];
        foreach ($rows as $row) {
            $data[] = [
                $row->request_number,
                $row->created_at?->format('Y-m-d H:i') ?? '-',
                $row->user?->name ?? '-',
                $row->user?->identity_number ?? $row->user?->username ?? '-',
                $row->typeLabel(),
                $row->start_date?->format('Y-m-d') ?? '-',
                $row->end_date?->format('Y-m-d') ?? '-',
                (int) $row->total_days,
                $row->reason,
                $row->statusLabel(),
                $row->decider?->name ?? '-',
                $row->decision_note ?? '-',
            ];
        }

        $labelPeriode = $month !== '' ? $month : 'semua-bulan';

        return ExcelExporter::download(
            filename: "rekap-izin-cuti-{$labelPeriode}.xlsx",
            sheetName: 'Izin & Cuti',
            title: "Rekap Perizinan & Cuti Driver (Bulan Pengajuan: {$labelPeriode})",
            headers: $headers,
            rows: $data,
        );
    }
}
