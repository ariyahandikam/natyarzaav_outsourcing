<?php

namespace App\Modules\Core\Controllers;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\Core\Models\EmployeeWarning;
use App\Modules\Core\Services\NotificationService;
use App\Modules\Core\Services\PrivateFileService;
use App\Modules\Core\Services\WarningLetterService;
use App\Support\SettingsRepository;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

class WarningController extends Controller
{
    public function index(Request $request): View
    {
        $today = now()->toDateString();

        $query = EmployeeWarning::query()
            ->with(['user.category', 'issuer']);

        if ($search = trim((string) $request->input('q'))) {
            $query->where(function ($q) use ($search) {
                $q->where('warning_number', 'like', "%{$search}%")
                    ->orWhere('subject', 'like', "%{$search}%")
                    ->orWhereHas('user', function ($uq) use ($search) {
                        $uq->where('name', 'like', "%{$search}%")
                            ->orWhere('username', 'like', "%{$search}%")
                            ->orWhere('identity_number', 'like', "%{$search}%");
                    });
            });
        }

        if ($level = $request->input('level')) {
            if (in_array((int) $level, [1, 2, 3], true)) {
                $query->where('level', (int) $level);
            }
        }

        if ($status = $request->input('status')) {
            if ($status === 'active') {
                $query->activeOn($today);
            } elseif ($status === 'expired') {
                $query->expiredOn($today);
            } elseif ($status === 'revoked') {
                $query->where('status', 'revoked');
            }
        }

        $warnings = $query
            ->orderByDesc('issued_date')
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        $summary = [
            'active_sp1' => EmployeeWarning::activeOn($today)->where('level', 1)->count(),
            'active_sp2' => EmployeeWarning::activeOn($today)->where('level', 2)->count(),
            'active_sp3' => EmployeeWarning::activeOn($today)->where('level', 3)->count(),
            'total_all' => EmployeeWarning::count(),
        ];

        return view('core.warnings.index', compact('warnings', 'summary'));
    }

    public function create(Request $request): View
    {
        $selectedUserId = $request->integer('user_id') ?: null;

        $employees = User::query()
            ->operationalEmployees()
            ->with(['category', 'activeWarnings'])
            ->orderBy('name')
            ->get();

        $employeeMeta = $employees->mapWithKeys(function (User $u) {
            $highest = $u->highestActiveWarning();

            return [
                $u->id => [
                    'id' => $u->id,
                    'name' => $u->name,
                    'username' => $u->username,
                    'phone' => $u->phone ?? '',
                    'category' => $u->category?->name ?? '-',
                    'identity_number' => $u->identity_number ?? '-',
                    'active_level' => $highest?->level,
                    'active_number' => $highest?->warning_number,
                    'active_valid_until' => $highest?->valid_until?->format('d/m/Y'),
                    'recommended_level' => $u->recommendedNextWarningLevel(),
                ],
            ];
        });

        $categories = EmployeeWarning::CATEGORIES;

        return view('core.warnings.create', compact(
            'employees',
            'employeeMeta',
            'selectedUserId',
            'categories'
        ));
    }

    public function store(Request $request, WarningLetterService $service): RedirectResponse
    {
        $validated = $request->validate([
            'user_id' => ['required', 'exists:users,id'],
            'level' => ['required', 'integer', Rule::in([1, 2, 3])],
            'category' => ['required', 'string', Rule::in(array_keys(EmployeeWarning::CATEGORIES))],
            'subject' => ['required', 'string', 'max:180'],
            'description' => ['required', 'string', 'max:5000'],
            'incident_date' => ['nullable', 'date'],
            'issued_date' => ['required', 'date'],
            'valid_until' => ['required', 'date', 'after_or_equal:issued_date'],
            'evidence' => ['nullable', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:4096'],
        ], [
            'valid_until.after_or_equal' => 'Tanggal berakhir masa berlaku harus sama atau setelah tanggal terbit surat.',
        ]);

        $targetUser = User::findOrFail($validated['user_id']);
        $warning = $service->issue($targetUser, $validated, $request->user(), $request->file('evidence'));

        NotificationService::sendToUser(
            $targetUser,
            'warning',
            $warning->levelFullLabel() . ' Diterbitkan',
            "{$warning->subject} (berlaku s/d {$warning->valid_until->format('d/m/Y')}).",
            route('warnings.mine'),
            'bi-exclamation-triangle-fill',
            'danger'
        );

        return redirect()
            ->route('warnings.show', $warning)
            ->with('success', "{$warning->levelFullLabel()} ({$warning->warning_number}) untuk {$targetUser->name} berhasil diterbitkan.");
    }

    public function show(EmployeeWarning $warning): View
    {
        $warning->load(['user.category', 'user.profile', 'user.latestDriverContract', 'issuer', 'revoker']);

        $otherWarnings = EmployeeWarning::where('user_id', $warning->user_id)
            ->where('id', '!=', $warning->id)
            ->orderByDesc('issued_date')
            ->orderByDesc('id')
            ->get();

        return view('core.warnings.show', compact('warning', 'otherWarnings'));
    }

    public function print(Request $request, EmployeeWarning $warning): View
    {
        $auth = $request->user();
        if ($warning->user_id !== $auth->id && ! $auth->can('warnings.view')) {
            abort(403, 'Anda tidak memiliki izin mengakses surat peringatan ini.');
        }

        $warning->load(['user.category', 'user.profile', 'issuer']);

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

        return view('core.warnings.print', compact(
            'warning',
            'organization',
            'orgAddress',
            'orgPhone',
            'orgEmail',
            'signerName',
            'signerTitle',
            'city'
        ));
    }

    public function uploadSigned(Request $request, EmployeeWarning $warning, WarningLetterService $service): RedirectResponse
    {
        $request->validate([
            'signed_document' => ['required', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:4096'],
        ]);

        $service->uploadSignedDocument($warning, $request->file('signed_document'), $request->user());

        return back()->with('success', 'Arsip scan/foto Surat Peringatan bertanda tangan berhasil diunggah.');
    }

    public function revoke(Request $request, EmployeeWarning $warning, WarningLetterService $service): RedirectResponse
    {
        if ($warning->isRevoked()) {
            return back()->with('warning', 'Surat Peringatan ini sudah berstatus Dicabut.');
        }

        $validated = $request->validate([
            'revoke_reason' => ['required', 'string', 'min:5', 'max:500'],
        ], [
            'revoke_reason.required' => 'Alasan pencabutan Surat Peringatan wajib diisi.',
        ]);

        $service->revoke($warning, $validated['revoke_reason'], $request->user());

        return back()->with('success', "Surat Peringatan {$warning->warning_number} berhasil dicabut.");
    }

    public function streamDocument(
        Request $request,
        EmployeeWarning $warning,
        string $type,
        PrivateFileService $files
    ): Response {
        $auth = $request->user();
        if ($warning->user_id !== $auth->id && ! $auth->can('warnings.view')) {
            abort(403, 'Anda tidak memiliki izin mengakses berkas ini.');
        }

        if ($type === 'evidence' && $warning->evidence_path) {
            return $files->streamInline(
                $warning->evidence_path,
                $warning->evidence_mime ?: 'application/octet-stream',
                $warning->evidence_original_name ?: 'bukti-sp',
                $warning->evidence_is_encrypted
            );
        }

        if ($type === 'signed' && $warning->signed_document_path) {
            return $files->streamInline(
                $warning->signed_document_path,
                $warning->signed_document_mime ?: 'application/octet-stream',
                $warning->signed_document_original_name ?: 'sp-bertanda-tangan',
                $warning->signed_document_is_encrypted
            );
        }

        abort(404, 'Berkas tidak ditemukan.');
    }

    public function mine(Request $request): View
    {
        $warnings = $request->user()
            ->warnings()
            ->with('issuer')
            ->get();

        return view('core.warnings.mine', compact('warnings'));
    }
}
