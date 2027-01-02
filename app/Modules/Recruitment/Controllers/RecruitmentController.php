<?php

namespace App\Modules\Recruitment\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Core\Services\PrivateFileService;
use App\Modules\Recruitment\Models\DriverApplication;
use App\Modules\Recruitment\Models\DriverApplicationDocument;
use App\Modules\Recruitment\Services\DriverContractService;
use App\Support\AuditLogger;
use App\Support\RecaptchaService;
use Illuminate\Validation\ValidationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

class RecruitmentController extends Controller
{
    private const DOC_TYPES = ['ktp', 'sim', 'kk', 'pas_foto', 'skck', 'surat_sehat'];

    public function publicForm(Request $request): View
    {
        $draftDocs = $this->getActiveDraftDocs($request, 'self_register');

        return view('recruitment.public.register', compact('draftDocs'));
    }

    public function publicStore(
        Request $request,
        DriverContractService $contractService,
        PrivateFileService $files,
        RecaptchaService $recaptcha
    ): RedirectResponse {
        if ($recaptcha->isEnabled()) {
            $check = $recaptcha->verify(
                token: $request->input('g-recaptcha-response'),
                expectedAction: 'recruitment_register',
                remoteIp: $request->ip()
            );

            if (! $check['ok']) {
                AuditLogger::log('recruitment', 'recruitment.recaptcha_failed', null, null, [
                    'phone' => (string) $request->input('phone'),
                    'reason' => $check['reason'],
                    'score' => $check['score'],
                    'action' => $check['action'],
                ]);

                throw ValidationException::withMessages([
                    'g-recaptcha-response' => [$check['message']],
                ]);
            }
        }

        $application = $this->createApplicationFromRequest($request, $contractService, $files, 'self_register');

        return redirect()
            ->route('recruitment.public.status', [
                'code' => $application->application_code,
                'phone' => $application->phone,
            ])
            ->with('success', "Lamaran Mitra Driver berhasil dikirim! Simpan Kode Lamaran Anda: {$application->application_code}");
    }

    public function statusCheck(Request $request): View
    {
        $code = trim((string) $request->input('code'));
        $phone = trim((string) $request->input('phone'));
        $application = null;
        $notFound = false;

        if ($code !== '' && $phone !== '') {
            $application = DriverApplication::query()
                ->with(['documents', 'contract.certificate'])
                ->where('application_code', strtoupper($code))
                ->where('phone', $phone)
                ->first();

            $notFound = $application === null;
        }

        return view('recruitment.public.status', compact('code', 'phone', 'application', 'notFound'));
    }

    public function resubmitDocuments(Request $request, PrivateFileService $files): RedirectResponse
    {
        $validated = $request->validate([
            'application_code' => ['required', 'string', 'max:40'],
            'phone' => ['required', 'string', 'max:30'],
            'ktp' => ['nullable', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:4096'],
            'sim' => ['nullable', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:4096'],
            'kk' => ['nullable', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:4096'],
            'pas_foto' => ['nullable', 'file', 'mimes:jpg,jpeg,png', 'max:3072'],
            'skck' => ['nullable', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:4096'],
            'surat_sehat' => ['nullable', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:4096'],
            'bebas_narkoba' => ['nullable', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:4096'],
            'driver_license_expires_at' => ['nullable', 'date'],
        ]);

        $application = DriverApplication::where('application_code', strtoupper($validated['application_code']))
            ->where('phone', $validated['phone'])
            ->firstOrFail();

        if ($application->status !== 'revision_needed') {
            return back()->with('error', 'Lamaran ini tidak sedang berada pada status Perlu Revisi Berkas.');
        }

        $uploadedAny = false;
        DB::transaction(function () use ($request, $validated, $application, $files, &$uploadedAny) {
            foreach (['ktp', 'sim', 'kk', 'pas_foto', 'skck', 'surat_sehat', 'bebas_narkoba'] as $docType) {
                if ($request->hasFile($docType)) {
                    $uploadedAny = true;
                    $stored = $files->storeUploadedFile($request->file($docType), 'recruitment_docs/'.$application->id, true);

                    DriverApplicationDocument::create([
                        'driver_application_id' => $application->id,
                        'document_type' => $docType,
                        ...$stored,
                        'expires_at' => $docType === 'sim' ? ($validated['driver_license_expires_at'] ?? $application->driver_license_expires_at) : null,
                        'verification_status' => 'pending',
                    ]);
                }
            }

            if ($uploadedAny) {
                $application->update([
                    'status' => 'document_review',
                    'driver_license_expires_at' => $validated['driver_license_expires_at'] ?? $application->driver_license_expires_at,
                ]);

                AuditLogger::log('recruitment', 'recruitment.documents_resubmitted', $application, null, [
                    'application_code' => $application->application_code,
                ]);
            }
        });

        if (! $uploadedAny) {
            return back()->with('error', 'Pilih minimal satu berkas perbaikan untuk diunggah.');
        }

        return redirect()
            ->route('recruitment.public.status', ['code' => $application->application_code, 'phone' => $application->phone])
            ->with('success', 'Berkas perbaikan berhasil diunggah dan masuk kembali ke antrean Verifikasi Berkas.');
    }

    public function index(Request $request): View
    {
        $status = (string) $request->input('status', 'all');
        $search = trim((string) $request->input('q'));

        $applications = DriverApplication::query()
            ->with(['documents', 'contract', 'reviewer'])
            ->when($status !== 'all', fn ($q) => $q->where('status', $status))
            ->when($search !== '', function ($q) use ($search) {
                $q->where(function ($sub) use ($search) {
                    $sub->where('application_code', 'like', "%{$search}%")
                        ->orWhere('name', 'like', "%{$search}%")
                        ->orWhere('phone', 'like', "%{$search}%")
                        ->orWhere('username', 'like', "%{$search}%")
                        ->orWhere('driver_license_number', 'like', "%{$search}%");
                });
            })
            ->when($status === 'interview_scheduled', fn ($q) => $q->orderBy('interview_scheduled_at', 'asc'), fn ($q) => $q->latest())
            ->paginate(15)
            ->withQueryString();

        $counts = DriverApplication::query()
            ->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        return view('recruitment.applications.index', compact('applications', 'status', 'search', 'counts'));
    }

    public function create(Request $request): View
    {
        $draftDocs = $this->getActiveDraftDocs($request, 'admin_entry');

        return view('recruitment.applications.create', compact('draftDocs'));
    }

    public function store(
        Request $request,
        DriverContractService $contractService,
        PrivateFileService $files
    ): RedirectResponse {
        $application = $this->createApplicationFromRequest($request, $contractService, $files, 'admin_entry');

        return redirect()
            ->route('recruitment.applications.show', $application)
            ->with('success', "Lamaran calon driver {$application->name} ({$application->application_code}) berhasil dicatat.");
    }

    public function show(DriverApplication $application): View
    {
        $application->load(['documents.verifier', 'reviewer', 'user', 'contract.certificate']);

        return view('recruitment.applications.show', compact('application'));
    }

    public function updateStage(Request $request, DriverApplication $application): RedirectResponse
    {
        if (in_array($application->status, ['contracted', 'rejected'], true)) {
            return back()->with('error', 'Lamaran yang sudah dikontrak atau ditolak tidak dapat diubah tahapannya.');
        }

        $validated = $request->validate([
            'action' => ['required', Rule::in(['document_review', 'revision_needed', 'interview_scheduled', 'assessment', 'passed', 'rejected'])],
            'interview_scheduled_at' => ['nullable', 'date'],
            'interview_location' => ['nullable', 'string', 'max:200'],
            'interview_pic' => ['nullable', 'string', 'max:120'],
            'interview_notes' => ['nullable', 'string', 'max:1000'],
            'check_physical_id_verified' => ['nullable', 'boolean'],
            'check_driving_test' => ['nullable', Rule::in(['pending', 'passed', 'failed', 'waived'])],
            'check_orientation_completed' => ['nullable', 'boolean'],
            'assessment_notes' => ['nullable', 'string', 'max:1000'],
            'revision_notes' => ['nullable', 'string', 'max:1000'],
            'rejection_reason' => ['nullable', 'string', 'max:1000'],
        ]);

        $action = $validated['action'];

        // Penegakan urutan tahap seleksi (tidak boleh lompat tahap)
        if (! in_array($action, $application->allowedNextStages(), true)) {
            return back()->withErrors([
                'action' => "Tahap tidak dapat dipindahkan langsung dari '{$application->statusLabel()}' ke tahap tersebut. Ikuti urutan proses seleksi.",
            ])->withInput();
        }

        // Untuk masuk ke Jadwal Wawancara, berkas wajib (KTP & SIM) harus sudah diverifikasi Valid
        if ($action === 'interview_scheduled') {
            if ($application->status !== 'interview_scheduled') {
                $unverified = $application->unverifiedRequiredDocuments();
                if (! empty($unverified)) {
                    return back()->withErrors([
                        'documents' => 'Berkas wajib ('.implode(' & ', $unverified).') harus diverifikasi "Valid" terlebih dahulu sebelum menjadwalkan wawancara.',
                    ])->withInput();
                }
            }

            $interviewErrors = [];
            if (empty($validated['interview_scheduled_at'])) {
                $interviewErrors['interview_scheduled_at'] = 'Tanggal dan jam wawancara wajib diisi.';
            }
            if (empty(trim((string) ($validated['interview_location'] ?? '')))) {
                $interviewErrors['interview_location'] = 'Lokasi wawancara wajib diisi.';
            }
            if (! empty($interviewErrors)) {
                return back()->withErrors($interviewErrors)->withInput();
            }
        }

        if ($action === 'revision_needed' && empty(trim((string) ($validated['revision_notes'] ?? '')))) {
            return back()->withErrors(['revision_notes' => 'Catatan revisi berkas wajib diisi agar calon mengetahui bagian yang harus diperbaiki.'])->withInput();
        }

        if ($action === 'rejected' && empty(trim((string) ($validated['rejection_reason'] ?? '')))) {
            return back()->withErrors(['rejection_reason' => 'Alasan penolakan wajib diisi.'])->withInput();
        }

        $physicalOk = $request->has('check_physical_id_verified')
            ? $request->boolean('check_physical_id_verified')
            : $application->check_physical_id_verified;
        $drivingTest = $validated['check_driving_test'] ?? $application->check_driving_test;
        $orientationOk = $request->has('check_orientation_completed')
            ? $request->boolean('check_orientation_completed')
            : $application->check_orientation_completed;

        if ($action === 'passed') {
            $errors = [];
            if (! $physicalOk) {
                $errors['check_physical_id_verified'] = 'Verifikasi fisik KTP & SIM asli wajib dicentang sebelum meluluskan calon.';
            }
            if (! $orientationOk) {
                $errors['check_orientation_completed'] = 'Briefing tata tertib & orientasi PT Natyarzaav wajib dicentang sebelum meluluskan calon.';
            }
            if ($drivingTest === 'failed' || $drivingTest === 'pending') {
                $errors['check_driving_test'] = 'Status uji mengemudi harus Lulus atau Tidak Diperlukan (waived) sebelum meluluskan calon.';
            }
            if (! empty($errors)) {
                return back()->withErrors($errors)->withInput();
            }
        }

        $oldStatus = $application->status;
        $isReschedule = $oldStatus === 'interview_scheduled' && $action === 'interview_scheduled';

        $updateData = [
            'status' => $action,
            'check_physical_id_verified' => $physicalOk,
            'check_driving_test' => $drivingTest,
            'check_orientation_completed' => $orientationOk,
            'assessment_notes' => $validated['assessment_notes'] ?? $application->assessment_notes,
            'revision_notes' => $action === 'revision_needed' ? ($validated['revision_notes'] ?? null) : $application->revision_notes,
            'rejection_reason' => $action === 'rejected' ? ($validated['rejection_reason'] ?? null) : $application->rejection_reason,
            'reviewed_by' => $request->user()->id,
            'reviewed_at' => now(),
            'passed_at' => $action === 'passed' ? now() : $application->passed_at,
        ];

        if ($action === 'interview_scheduled') {
            $updateData['interview_scheduled_at'] = $validated['interview_scheduled_at'];
            $updateData['interview_location'] = trim((string) $validated['interview_location']);
            $updateData['interview_pic'] = trim((string) ($validated['interview_pic'] ?? '')) ?: null;
            $updateData['interview_notes'] = trim((string) ($validated['interview_notes'] ?? '')) ?: null;
            if ($isReschedule) {
                $updateData['interview_rescheduled_count'] = ((int) $application->interview_rescheduled_count) + 1;
            }
        }

        if ($action === 'assessment' && $oldStatus === 'interview_scheduled' && ! $application->interview_attended_at) {
            $updateData['interview_attended_at'] = now();
        }

        $application->update($updateData);

        AuditLogger::log('recruitment', $isReschedule ? 'recruitment.interview_rescheduled' : 'recruitment.stage_updated', $application, [
            'status' => $oldStatus,
            'interview_scheduled_at' => $application->getOriginal('interview_scheduled_at'),
        ], [
            'status' => $action,
            'interview_scheduled_at' => $application->interview_scheduled_at?->toIso8601String(),
            'interview_location' => $application->interview_location,
            'interview_pic' => $application->interview_pic,
            'check_physical_id_verified' => $physicalOk,
            'check_driving_test' => $drivingTest,
            'check_orientation_completed' => $orientationOk,
        ]);

        $successMessage = $isReschedule
            ? 'Jadwal wawancara berhasil diperbarui (reschedule).'
            : ($action === 'interview_scheduled'
                ? 'Jadwal wawancara berhasil ditetapkan. Anda dapat mengirim undangan ke calon melalui tombol WhatsApp.'
                : "Status lamaran berhasil diperbarui menjadi: {$application->statusLabel()}.");

        return back()->with('success', $successMessage);
    }

    public function verifyDocument(Request $request, DriverApplicationDocument $document): RedirectResponse
    {
        $validated = $request->validate([
            'verification_status' => ['required', Rule::in(['verified', 'revision_needed'])],
            'verification_note' => ['nullable', 'string', 'max:255'],
        ]);

        $document->update([
            'verification_status' => $validated['verification_status'],
            'verification_note' => $validated['verification_note'] ?? null,
            'verified_by' => $request->user()->id,
            'verified_at' => now(),
        ]);

        // Otomatis pindahkan dari "Diajukan" ke "Verifikasi Berkas" saat Admin mulai memverifikasi berkas
        $application = $document->application;
        if ($application && $application->status === 'submitted') {
            $application->update([
                'status' => 'document_review',
                'reviewed_by' => $request->user()->id,
                'reviewed_at' => now(),
            ]);
        }

        AuditLogger::log('recruitment', 'recruitment.document_verified', $document, null, [
            'document_type' => $document->document_type,
            'status' => $validated['verification_status'],
            'note' => $validated['verification_note'] ?? null,
        ]);

        return back()->with('success', "Status berkas {$document->typeLabel()} diperbarui.");
    }

    public function streamDocument(DriverApplicationDocument $document, PrivateFileService $files): Response
    {
        AuditLogger::log('recruitment', 'recruitment.document_viewed', $document, null, [
            'application_id' => $document->driver_application_id,
            'document_type' => $document->document_type,
        ]);

        return $files->streamInline($document->path, $document->mime_type, $document->original_name, $document->is_encrypted, $document->disk);
    }

    private function createApplicationFromRequest(
        Request $request,
        DriverContractService $contractService,
        PrivateFileService $files,
        string $source
    ): DriverApplication {
        // Amankan berkas valid yang baru diunggah ke draft sementara (session) sebelum validasi lain berjalan,
        // sehingga jika ada kolom biodata yang salah, user tidak perlu mengunggah ulang berkas dari awal.
        $draftDocs = $this->stageValidUploadedDrafts($request, $files, $source);

        $hasDraftKtp = ! empty($draftDocs['ktp']);
        $hasDraftSim = ! empty($draftDocs['sim']);

        $validated = $request->validate([
            'username' => ['required', 'string', 'min:3', 'max:60', 'regex:/^[A-Za-z0-9][A-Za-z0-9._-]*$/', Rule::unique('users', 'username')],
            'identity_number' => ['nullable', 'string', 'max:50', Rule::unique('users', 'identity_number')],
            'nik' => ['nullable', 'digits:16'],
            'name' => ['required', 'string', 'min:2', 'max:150', 'regex:/^[\p{L}\s]+$/u'],
            'phone' => ['required', 'regex:/^(08|628)[0-9]{8,12}$/'],
            'email' => ['nullable', 'email:rfc', 'regex:/^[^@\s]+@[^@\s]+\.[^@\s]{2,}$/', 'max:150', Rule::unique('users', 'email')],
            'gender' => ['nullable', Rule::in(['L', 'P'])],
            'birth_place' => ['nullable', 'string', 'max:100', 'regex:/^[\p{L}\s]+$/u'],
            'birth_date' => ['nullable', 'date'],
            'address' => ['required', 'string', 'max:500'],
            'driver_license_number' => ['required', 'digits_between:12,16'],
            'driver_license_type' => ['required', Rule::in(['SIM A', 'SIM A Umum', 'SIM B1', 'SIM B1 Umum'])],
            'driver_license_expires_at' => ['required', 'date', 'after:today'],
            'route_preference' => ['nullable', 'string', 'max:150'],
            'experience_years' => ['nullable', 'integer', 'min:0', 'max:60'],
            'applicant_notes' => ['nullable', 'string', 'max:500'],
            'ktp' => [$hasDraftKtp ? 'nullable' : 'required', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:4096'],
            'sim' => [$hasDraftSim ? 'nullable' : 'required', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:4096'],
            'kk' => ['nullable', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:4096'],
            'pas_foto' => ['nullable', 'file', 'mimes:jpg,jpeg,png', 'max:3072'],
            'skck' => ['nullable', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:4096'],
            'surat_sehat' => ['nullable', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:4096'],
        ], [
            'name.regex' => 'Nama lengkap hanya boleh berisi huruf dan spasi (tanpa angka atau simbol).',
            'birth_place.regex' => 'Tempat lahir hanya boleh berisi huruf dan spasi (tanpa angka atau simbol).',
            'phone.regex' => 'Nomor HP harus berupa 10–14 digit angka yang valid (diawali 08 atau 628).',
            'email.regex' => 'Format email tidak valid (contoh: nama@email.com).',
            'nik.digits' => 'NIK (KTP) harus terdiri dari tepat 16 digit angka.',
            'driver_license_number.digits_between' => 'Nomor SIM harus berupa 12–16 digit angka saja (tanpa huruf atau simbol).',
            'driver_license_expires_at.after' => 'Masa berlaku SIM harus masih aktif (setelah hari ini).',
            'ktp.required' => 'Foto/scan KTP wajib diunggah.',
            'sim.required' => 'Foto/scan SIM wajib diunggah.',
        ]);

        return DB::transaction(function () use ($request, $validated, $contractService, $files, $source, $draftDocs) {
            $application = DriverApplication::create([
                'application_code' => $contractService->generateApplicationCode(),
                'source' => $source,
                'username' => Str::lower($validated['username']),
                'identity_number' => ($validated['identity_number'] ?? null) ?: null,
                'nik' => ($validated['nik'] ?? null) ?: null,
                'name' => $validated['name'],
                'phone' => $validated['phone'],
                'email' => ($validated['email'] ?? null) ?: null,
                'gender' => $validated['gender'] ?? null,
                'birth_place' => ($validated['birth_place'] ?? null) ?: null,
                'birth_date' => $validated['birth_date'] ?? null,
                'address' => $validated['address'],
                'driver_license_number' => $validated['driver_license_number'],
                'driver_license_type' => $validated['driver_license_type'],
                'driver_license_expires_at' => $validated['driver_license_expires_at'],
                'route_preference' => $validated['route_preference'] ?? null,
                'experience_years' => $validated['experience_years'] ?? null,
                'applicant_notes' => $validated['applicant_notes'] ?? null,
                'status' => 'submitted',
            ]);

            foreach (self::DOC_TYPES as $docType) {
                $stored = null;
                $draft = $draftDocs[$docType] ?? null;

                if ($draft && ! empty($draft['path'])) {
                    $disk = $draft['disk'] ?? 'local';
                    if (Storage::disk($disk)->exists($draft['path'])) {
                        $finalPath = 'recruitment_docs/'.$application->id.'/'.basename($draft['path']);
                        Storage::disk($disk)->move($draft['path'], $finalPath);
                        $stored = $draft;
                        $stored['path'] = $finalPath;
                    }
                } elseif ($request->hasFile($docType)) {
                    $stored = $files->storeUploadedFile($request->file($docType), 'recruitment_docs/'.$application->id, true);
                }

                if ($stored !== null) {
                    DriverApplicationDocument::create([
                        'driver_application_id' => $application->id,
                        'document_type' => $docType,
                        ...$stored,
                        'expires_at' => $docType === 'sim' ? $validated['driver_license_expires_at'] : null,
                        'verification_status' => 'pending',
                    ]);
                }
            }

            $request->session()->forget("recruitment_draft_docs.{$source}");

            AuditLogger::log('recruitment', 'recruitment.application_submitted', $application, null, [
                'application_code' => $application->application_code,
                'source' => $source,
                'name' => $application->name,
            ]);

            return $application;
        });
    }

    /**
     * @return array<string, array<string, mixed>>
     */
    private function getActiveDraftDocs(Request $request, string $source): array
    {
        $sessionKey = "recruitment_draft_docs.{$source}";
        $raw = (array) $request->session()->get($sessionKey, []);
        $active = [];

        foreach ($raw as $docType => $meta) {
            if (! is_array($meta) || empty($meta['path'])) {
                continue;
            }
            $disk = $meta['disk'] ?? 'local';
            if (Storage::disk($disk)->exists($meta['path'])) {
                $active[$docType] = $meta;
            }
        }

        if (count($active) !== count($raw)) {
            $request->session()->put($sessionKey, $active);
        }

        return $active;
    }

    /**
     * @return array<string, array<string, mixed>>
     */
    private function stageValidUploadedDrafts(Request $request, PrivateFileService $files, string $source): array
    {
        $sessionKey = "recruitment_draft_docs.{$source}";
        $drafts = $this->getActiveDraftDocs($request, $source);
        $draftDir = 'recruitment_drafts/'.substr(hash('sha256', (string) $request->session()->getId()), 0, 16);

        foreach (self::DOC_TYPES as $docType) {
            if (! $request->hasFile($docType)) {
                continue;
            }

            $file = $request->file($docType);
            if (! $file || ! $file->isValid()) {
                continue;
            }

            $fileRules = $docType === 'pas_foto'
                ? ['file', 'mimes:jpg,jpeg,png', 'max:3072']
                : ['file', 'mimes:jpg,jpeg,png,pdf', 'max:4096'];

            $v = Validator::make([$docType => $file], [$docType => $fileRules]);
            if ($v->fails()) {
                continue;
            }

            if (! empty($drafts[$docType]['path'])) {
                $files->deleteIfExists($drafts[$docType]['path'], $drafts[$docType]['disk'] ?? 'local');
            }

            $drafts[$docType] = $files->storeUploadedFile($file, $draftDir, true);
        }

        if (! empty($drafts)) {
            $request->session()->put($sessionKey, $drafts);
        }

        return $drafts;
    }
}
