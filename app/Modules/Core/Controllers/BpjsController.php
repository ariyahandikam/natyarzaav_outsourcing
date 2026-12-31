<?php

namespace App\Modules\Core\Controllers;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\Core\Models\EmployeeBpjs;
use App\Modules\Core\Models\UserCategory;
use App\Modules\Core\Services\PrivateFileService;
use App\Support\AuditLogger;
use App\Support\ExcelExporter;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

class BpjsController extends Controller
{
    public function index(Request $request): View
    {
        $query = $this->filteredQuery($request);
        $employees = $query->orderBy('name')->paginate(15)->withQueryString();
        $categories = UserCategory::orderBy('name')->get();

        $activeBase = User::query()->operationalEmployees()->where('status', 'active');
        $totalActive = (clone $activeBase)->count();
        $completeCount = (clone $activeBase)
            ->whereHas('bpjs', fn ($q) => $q->where('health_status', 'active')->where('employment_status', 'active'))
            ->count();
        $healthUnregisteredCount = (clone $activeBase)
            ->where(function ($q) {
                $q->whereDoesntHave('bpjs')
                    ->orWhereHas('bpjs', fn ($bq) => $bq->where('health_status', '!=', 'active'));
            })
            ->count();
        $employmentUnregisteredCount = (clone $activeBase)
            ->where(function ($q) {
                $q->whereDoesntHave('bpjs')
                    ->orWhereHas('bpjs', fn ($bq) => $bq->where('employment_status', '!=', 'active'));
            })
            ->count();

        $summary = [
            'total_active' => $totalActive,
            'complete' => $completeCount,
            'health_unregistered' => $healthUnregisteredCount,
            'employment_unregistered' => $employmentUnregisteredCount,
        ];

        return view('core.bpjs.index', compact('employees', 'categories', 'summary'));
    }

    public function exportCsv(Request $request): Response
    {
        $employees = $this->filteredQuery($request)->orderBy('name')->get();
        $filename = 'rekap-bpjs-driver-'.now()->format('Ymd-His').'.xlsx';

        $headers = [
            'Nama Lengkap',
            'Username',
            'No. Identitas',
            'Kategori',
            'No. HP',
            'Status Akun',
            'Status BPJS Kesehatan',
            'No. Kartu BPJS Kesehatan',
            'Kelas Kesehatan',
            'BPJS Kesehatan Aktif Sejak',
            'Status BPJS Ketenagakerjaan (JKK)',
            'No. KPJ / Ketenagakerjaan',
            'Program Ketenagakerjaan',
            'BPJS Ketenagakerjaan Aktif Sejak',
            'Catatan',
        ];

        $data = [];
        foreach ($employees as $emp) {
            $bpjs = $emp->bpjs;
            $programs = is_array($bpjs?->employment_programs) ? implode(', ', $bpjs->employment_programs) : '';

            $data[] = [
                $emp->name,
                $emp->username,
                $emp->identity_number ?? '',
                $emp->category?->name ?? '',
                $emp->phone ?? '',
                $emp->isActive() ? 'Aktif' : 'Nonaktif',
                EmployeeBpjs::statusLabel($bpjs?->health_status),
                $bpjs?->health_number ?? '',
                $bpjs?->health_class ?? '',
                $bpjs?->health_active_since?->format('Y-m-d') ?? '',
                EmployeeBpjs::statusLabel($bpjs?->employment_status),
                $bpjs?->employment_number ?? '',
                $programs,
                $bpjs?->employment_active_since?->format('Y-m-d') ?? '',
                $bpjs?->notes ?? '',
            ];
        }

        return ExcelExporter::download(
            filename: $filename,
            sheetName: 'BPJS Driver',
            title: 'Rekap BPJS Kesehatan & Ketenagakerjaan (JKK) Driver',
            headers: $headers,
            rows: $data
        );
    }

    public function mine(Request $request): View
    {
        $user = $request->user()->load(['bpjs.updatedBy', 'category']);
        $bpjs = $user->bpjs;
        $healthStatus = $user->bpjsHealthStatus();
        $employmentStatus = $user->bpjsEmploymentStatus();
        $programs = is_array($bpjs?->employment_programs) ? $bpjs->employment_programs : [];
        $activeCount = ($healthStatus === 'active' ? 1 : 0) + ($employmentStatus === 'active' ? 1 : 0);

        return view('core.bpjs.mine', compact('user', 'bpjs', 'healthStatus', 'employmentStatus', 'programs', 'activeCount'));
    }

    public function edit(User $user): View
    {
        $user->load(['category', 'profile', 'bpjs.updatedBy']);
        $bpjs = $user->bpjs;
        $statuses = EmployeeBpjs::STATUSES;
        $healthClasses = EmployeeBpjs::HEALTH_CLASSES;
        $programs = EmployeeBpjs::EMPLOYMENT_PROGRAMS;

        return view('core.bpjs.edit', compact('user', 'bpjs', 'statuses', 'healthClasses', 'programs'));
    }

    public function update(Request $request, User $user, PrivateFileService $files): RedirectResponse
    {
        $validated = $request->validate([
            'health_status' => ['required', 'string', Rule::in(array_keys(EmployeeBpjs::STATUSES))],
            'health_number' => ['nullable', 'string', 'max:40'],
            'health_class' => ['nullable', 'string', Rule::in(array_keys(EmployeeBpjs::HEALTH_CLASSES))],
            'health_active_since' => ['nullable', 'date'],
            'health_card' => ['nullable', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:4096'],

            'employment_status' => ['required', 'string', Rule::in(array_keys(EmployeeBpjs::STATUSES))],
            'employment_number' => ['nullable', 'string', 'max:40'],
            'employment_programs' => ['nullable', 'array'],
            'employment_programs.*' => ['string', Rule::in(array_keys(EmployeeBpjs::EMPLOYMENT_PROGRAMS))],
            'employment_active_since' => ['nullable', 'date'],
            'employment_card' => ['nullable', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:4096'],

            'notes' => ['nullable', 'string', 'max:1000'],
            'redirect_to' => ['nullable', 'string', 'max:255'],
        ]);

        $existing = $user->bpjs;
        $oldSnapshot = $existing ? [
            'health_status' => $existing->health_status,
            'health_number' => $existing->health_number,
            'employment_status' => $existing->employment_status,
            'employment_number' => $existing->employment_number,
            'employment_programs' => $existing->employment_programs,
        ] : null;

        $programs = array_values(array_unique($validated['employment_programs'] ?? []));
        if ($validated['employment_status'] === 'active' && empty($programs)) {
            $programs = ['JKK', 'JKM'];
        }

        $payload = [
            'health_status' => $validated['health_status'],
            'health_number' => trim((string) ($validated['health_number'] ?? '')) ?: null,
            'health_class' => $validated['health_class'] ?: null,
            'health_active_since' => $validated['health_active_since'] ?: null,
            'employment_status' => $validated['employment_status'],
            'employment_number' => trim((string) ($validated['employment_number'] ?? '')) ?: null,
            'employment_programs' => empty($programs) ? null : $programs,
            'employment_active_since' => $validated['employment_active_since'] ?: null,
            'notes' => trim((string) ($validated['notes'] ?? '')) ?: null,
            'updated_by' => $request->user()->id,
        ];

        if ($request->hasFile('health_card')) {
            $stored = $files->storeUploadedFile($request->file('health_card'), 'bpjs/'.$user->id.'/health', true);
            $payload['health_card_path'] = $stored['path'];
            $payload['health_card_mime'] = $stored['mime_type'];
            $payload['health_card_original_name'] = $stored['original_name'];
            $payload['health_card_is_encrypted'] = $stored['is_encrypted'];
        }

        if ($request->hasFile('employment_card')) {
            $stored = $files->storeUploadedFile($request->file('employment_card'), 'bpjs/'.$user->id.'/employment', true);
            $payload['employment_card_path'] = $stored['path'];
            $payload['employment_card_mime'] = $stored['mime_type'];
            $payload['employment_card_original_name'] = $stored['original_name'];
            $payload['employment_card_is_encrypted'] = $stored['is_encrypted'];
        }

        $bpjs = EmployeeBpjs::updateOrCreate(['user_id' => $user->id], $payload);

        AuditLogger::log('core', 'bpjs.updated', $bpjs, $oldSnapshot, [
            'user_id' => $user->id,
            'user_name' => $user->name,
            'health_status' => $bpjs->health_status,
            'employment_status' => $bpjs->employment_status,
            'employment_programs' => $bpjs->employment_programs,
        ]);

        $redirectTo = (string) ($validated['redirect_to'] ?? '');
        if ($redirectTo !== '' && str_starts_with($redirectTo, url('/'))) {
            return redirect($redirectTo)->with('success', "Data BPJS untuk {$user->name} berhasil diperbarui.");
        }

        return redirect()
            ->route('bpjs.index')
            ->with('success', "Data BPJS untuk {$user->name} berhasil diperbarui.");
    }

    public function streamCard(Request $request, User $user, string $type, PrivateFileService $files): Response
    {
        $auth = $request->user();
        if ($user->id !== $auth->id && ! $auth->can('bpjs.view')) {
            abort(403, 'Anda tidak memiliki izin mengakses kartu BPJS ini.');
        }

        $bpjs = $user->bpjs;
        if (! $bpjs) {
            abort(404, 'Data BPJS belum tersedia.');
        }

        if ($type === 'health' && $bpjs->health_card_path) {
            return $files->streamInline(
                $bpjs->health_card_path,
                $bpjs->health_card_mime ?: 'application/octet-stream',
                $bpjs->health_card_original_name ?: 'kartu-bpjs-kesehatan',
                $bpjs->health_card_is_encrypted
            );
        }

        if ($type === 'employment' && $bpjs->employment_card_path) {
            return $files->streamInline(
                $bpjs->employment_card_path,
                $bpjs->employment_card_mime ?: 'application/octet-stream',
                $bpjs->employment_card_original_name ?: 'kartu-bpjs-ketenagakerjaan',
                $bpjs->employment_card_is_encrypted
            );
        }

        abort(404, 'Kartu BPJS belum diunggah.');
    }

    public static function applyBpjsFilter(Builder $query, ?string $filter): void
    {
        if (! $filter) {
            return;
        }

        match ($filter) {
            'complete' => $query->whereHas('bpjs', fn ($q) => $q->where('health_status', 'active')->where('employment_status', 'active')),
            'incomplete' => $query->where(function ($q) {
                $q->whereDoesntHave('bpjs')
                    ->orWhereHas('bpjs', fn ($bq) => $bq->where('health_status', '!=', 'active')->orWhere('employment_status', '!=', 'active'));
            }),
            'health_unregistered' => $query->where(function ($q) {
                $q->whereDoesntHave('bpjs')
                    ->orWhereHas('bpjs', fn ($bq) => $bq->where('health_status', '!=', 'active'));
            }),
            'employment_unregistered' => $query->where(function ($q) {
                $q->whereDoesntHave('bpjs')
                    ->orWhereHas('bpjs', fn ($bq) => $bq->where('employment_status', '!=', 'active'));
            }),
            'health_active' => $query->whereHas('bpjs', fn ($q) => $q->where('health_status', 'active')),
            'employment_active' => $query->whereHas('bpjs', fn ($q) => $q->where('employment_status', 'active')),
            'in_progress' => $query->whereHas('bpjs', fn ($q) => $q->where('health_status', 'in_progress')->orWhere('employment_status', 'in_progress')),
            default => null,
        };
    }

    private function filteredQuery(Request $request): Builder
    {
        $query = User::query()->operationalEmployees()->with(['category', 'bpjs']);

        if ($search = trim((string) $request->input('q'))) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('username', 'like', "%{$search}%")
                    ->orWhere('identity_number', 'like', "%{$search}%")
                    ->orWhere('phone', 'like', "%{$search}%")
                    ->orWhereHas('bpjs', function ($bq) use ($search) {
                        $bq->where('health_number', 'like', "%{$search}%")
                            ->orWhere('employment_number', 'like', "%{$search}%");
                    });
            });
        }

        if ($categoryId = $request->input('category_id')) {
            $query->where('user_category_id', $categoryId);
        }

        $accountStatus = $request->input('account_status', 'active');
        if ($accountStatus && $accountStatus !== 'all') {
            $query->where('status', $accountStatus);
        }

        self::applyBpjsFilter($query, $request->input('bpjs_filter'));

        return $query;
    }
}
