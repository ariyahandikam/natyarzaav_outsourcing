<?php

namespace App\Modules\Core\Controllers;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\Core\Models\AccidentCase;
use App\Modules\Core\Models\AccidentCostItem;
use App\Modules\Core\Models\AccidentRepayment;
use App\Modules\Core\Services\NotificationService;
use App\Modules\Core\Services\PrivateFileService;
use App\Support\AuditLogger;
use App\Support\ExcelExporter;
use App\Support\SettingsRepository;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

class AccidentCaseController extends Controller
{
    public function index(Request $request): View
    {
        $query = $this->filteredQuery($request)
            ->with(['user.category', 'user.bpjs', 'handler'])
            ->withCount(['costItems', 'repayments']);

        $cases = $query->orderByDesc('incident_at')->orderByDesc('id')->paginate(15)->withQueryString();

        $allCases = AccidentCase::query()->select([
            'id',
            'status',
            'total_cost',
            'advance_amount',
            'repaid_amount',
            'advance_status',
        ])->get();

        $stats = [
            'total' => $allCases->count(),
            'active' => $allCases->where('status', '!=', 'closed')->count(),
            'reported' => $allCases->where('status', 'reported')->count(),
            'total_cost' => (int) $allCases->sum('total_cost'),
            'outstanding_advance' => (int) $allCases->sum(fn (AccidentCase $c) => $c->remainingAdvance()),
            'active_advance_cases' => $allCases->filter(fn (AccidentCase $c) => $c->hasActiveAdvance())->count(),
        ];

        return view('core.kasuistis.index', compact('cases', 'stats'));
    }

    public function exportCsv(Request $request): Response
    {
        $cases = $this->filteredQuery($request)
            ->with(['user.category', 'handler'])
            ->orderByDesc('incident_at')
            ->orderByDesc('id')
            ->get();

        $filename = 'rekap-kasuistis-'.now()->format('Ymd-His').'.xlsx';

        $headers = [
            'No. Kasus',
            'Tanggal & Jam Kejadian',
            'Nama Driver / Pegawai',
            'No. Identitas',
            'Armada / No. Polisi',
            'Lokasi Kejadian',
            'Keparahan',
            'Status Penanganan',
            'Pihak Bertanggung Jawab',
            'Klaim BPJS JKK',
            'Total Biaya Kerusakan (Rp)',
            'Skema Pembiayaan',
            'Porsi Perusahaan (Rp)',
            'Porsi Asuransi/JKK (Rp)',
            'Porsi Pihak Ketiga (Rp)',
            'Porsi Driver (Rp)',
            'Nominal Talangan (Rp)',
            'Sudah Dibayar (Rp)',
            'Sisa Talangan (Rp)',
            'Status Talangan',
            'Ringkasan Kejadian',
        ];

        $data = [];
        foreach ($cases as $c) {
            $data[] = [
                $c->case_number,
                $c->incident_at?->format('Y-m-d H:i') ?? '',
                $c->user?->name ?? '-',
                $c->user?->identity_number ?? '-',
                $c->vehicle_plate ?? '-',
                $c->location,
                $c->severityLabel(),
                $c->statusLabel(),
                $c->faultLabel(),
                $c->bpjs_jkk_claimed ? 'Ya' : 'Tidak',
                (int) $c->total_cost,
                $c->financingLabel(),
                (int) $c->company_share,
                (int) $c->insurance_share,
                (int) $c->third_party_share,
                (int) $c->driver_share,
                (int) $c->advance_amount,
                (int) $c->repaid_amount,
                (int) $c->remainingAdvance(),
                $c->advanceStatusLabel(),
                $c->summary,
            ];
        }

        return ExcelExporter::download(
            filename: $filename,
            sheetName: 'Rekap Kasuistis',
            title: 'Rekap Penanganan Kecelakaan (Kasuistis) & Status Talangan',
            headers: $headers,
            rows: $data
        );
    }

    public function create(Request $request): View
    {
        $employees = User::operationalEmployees()
            ->with(['category', 'profile', 'bpjs'])
            ->orderBy('name')
            ->get();

        $selectedUserId = (int) $request->input('user_id', 0);

        return view('core.kasuistis.create', compact('employees', 'selectedUserId'));
    }

    public function store(Request $request, PrivateFileService $files): RedirectResponse
    {
        $validated = $request->validate([
            'user_id' => ['required', 'integer', 'exists:users,id'],
            'incident_at' => ['required', 'date'],
            'location' => ['required', 'string', 'max:255'],
            'vehicle_plate' => ['nullable', 'string', 'max:40'],
            'route_info' => ['nullable', 'string', 'max:120'],
            'severity' => ['required', Rule::in(array_keys(AccidentCase::SEVERITY_LABELS))],
            'status' => ['required', Rule::in(array_keys(AccidentCase::STATUS_LABELS))],
            'fault_party' => ['required', Rule::in(array_keys(AccidentCase::FAULT_LABELS))],
            'summary' => ['required', 'string', 'max:200'],
            'chronology' => ['required', 'string', 'max:5000'],
            'damage_description' => ['nullable', 'string', 'max:3000'],
            'injury_info' => ['nullable', 'string', 'max:255'],
            'third_party_info' => ['nullable', 'string', 'max:2000'],
            'police_report_number' => ['nullable', 'string', 'max:80'],
            'bpjs_jkk_claimed' => ['nullable', 'boolean'],
            'bpjs_jkk_note' => ['nullable', 'string', 'max:255'],
            'evidence_photo' => ['nullable', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:5120'],
        ]);

        $driver = User::with('profile')->findOrFail($validated['user_id']);
        $incidentAt = Carbon::parse($validated['incident_at']);

        $evidencePath = null;
        $evidenceMime = null;
        $evidenceName = null;
        if ($request->hasFile('evidence_photo')) {
            $stored = $files->storeUploadedFile($request->file('evidence_photo'), 'kasuistis/evidence', true);
            $evidencePath = $stored['path'];
            $evidenceMime = $stored['mime_type'];
            $evidenceName = $stored['original_name'];
        }

        $case = AccidentCase::create([
            'case_number' => AccidentCase::generateCaseNumber($incidentAt),
            'user_id' => $driver->id,
            'reported_by' => $request->user()->id,
            'reported_via' => 'admin',
            'incident_at' => $incidentAt,
            'location' => $validated['location'],
            'vehicle_plate' => ($validated['vehicle_plate'] ?? null) ?: null,
            'route_info' => ($validated['route_info'] ?? null) ?: ($driver->profile?->route_info ?? null),
            'severity' => $validated['severity'],
            'status' => $validated['status'],
            'fault_party' => $validated['fault_party'],
            'summary' => $validated['summary'],
            'chronology' => $validated['chronology'],
            'damage_description' => ($validated['damage_description'] ?? null) ?: null,
            'injury_info' => ($validated['injury_info'] ?? null) ?: null,
            'third_party_info' => ($validated['third_party_info'] ?? null) ?: null,
            'police_report_number' => ($validated['police_report_number'] ?? null) ?: null,
            'bpjs_jkk_claimed' => $request->boolean('bpjs_jkk_claimed'),
            'bpjs_jkk_note' => ($validated['bpjs_jkk_note'] ?? null) ?: null,
            'evidence_photo_path' => $evidencePath,
            'evidence_photo_mime' => $evidenceMime,
            'evidence_photo_name' => $evidenceName,
            'handled_by' => $request->user()->id,
            'closed_at' => $validated['status'] === 'closed' ? now() : null,
        ]);

        AuditLogger::log('core', 'kasuistis.created', $case, null, [
            'case_number' => $case->case_number,
            'driver' => $driver->name,
            'severity' => $case->severity,
        ]);

        return redirect()
            ->route('kasuistis.show', $case)
            ->with('success', "Kasus kecelakaan {$case->case_number} berhasil dicatat. Silakan lengkapi rincian biaya kerusakan dan mekanisme pembiayaan.");
    }

    public function show(AccidentCase $accident): View
    {
        $accident->load([
            'user.category',
            'user.profile',
            'user.bpjs',
            'reporter',
            'handler',
            'costItems.creator',
            'repayments.recorder',
        ]);

        return view('core.kasuistis.show', compact('accident'));
    }

    public function updateHandling(Request $request, AccidentCase $accident, PrivateFileService $files): RedirectResponse
    {
        $validated = $request->validate([
            'incident_at' => ['required', 'date'],
            'location' => ['required', 'string', 'max:255'],
            'vehicle_plate' => ['nullable', 'string', 'max:40'],
            'route_info' => ['nullable', 'string', 'max:120'],
            'severity' => ['required', Rule::in(array_keys(AccidentCase::SEVERITY_LABELS))],
            'status' => ['required', Rule::in(array_keys(AccidentCase::STATUS_LABELS))],
            'fault_party' => ['required', Rule::in(array_keys(AccidentCase::FAULT_LABELS))],
            'summary' => ['required', 'string', 'max:200'],
            'chronology' => ['required', 'string', 'max:5000'],
            'damage_description' => ['nullable', 'string', 'max:3000'],
            'injury_info' => ['nullable', 'string', 'max:255'],
            'third_party_info' => ['nullable', 'string', 'max:2000'],
            'police_report_number' => ['nullable', 'string', 'max:80'],
            'bpjs_jkk_claimed' => ['nullable', 'boolean'],
            'bpjs_jkk_note' => ['nullable', 'string', 'max:255'],
            'resolution_notes' => ['nullable', 'string', 'max:3000'],
            'evidence_photo' => ['nullable', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:5120'],
        ]);

        $oldStatus = $accident->status;

        $evidencePath = $accident->evidence_photo_path;
        $evidenceMime = $accident->evidence_photo_mime;
        $evidenceName = $accident->evidence_photo_name;
        if ($request->hasFile('evidence_photo')) {
            $files->deleteIfExists($evidencePath);
            $stored = $files->storeUploadedFile($request->file('evidence_photo'), 'kasuistis/evidence', true);
            $evidencePath = $stored['path'];
            $evidenceMime = $stored['mime_type'];
            $evidenceName = $stored['original_name'];
        }

        $closedAt = $accident->closed_at;
        if ($validated['status'] === 'closed' && $closedAt === null) {
            $closedAt = now();
        } elseif ($validated['status'] !== 'closed') {
            $closedAt = null;
        }

        $accident->update([
            'incident_at' => Carbon::parse($validated['incident_at']),
            'location' => $validated['location'],
            'vehicle_plate' => ($validated['vehicle_plate'] ?? null) ?: null,
            'route_info' => ($validated['route_info'] ?? null) ?: null,
            'severity' => $validated['severity'],
            'status' => $validated['status'],
            'fault_party' => $validated['fault_party'],
            'summary' => $validated['summary'],
            'chronology' => $validated['chronology'],
            'damage_description' => ($validated['damage_description'] ?? null) ?: null,
            'injury_info' => ($validated['injury_info'] ?? null) ?: null,
            'third_party_info' => ($validated['third_party_info'] ?? null) ?: null,
            'police_report_number' => ($validated['police_report_number'] ?? null) ?: null,
            'bpjs_jkk_claimed' => $request->boolean('bpjs_jkk_claimed'),
            'bpjs_jkk_note' => ($validated['bpjs_jkk_note'] ?? null) ?: null,
            'resolution_notes' => ($validated['resolution_notes'] ?? null) ?: null,
            'evidence_photo_path' => $evidencePath,
            'evidence_photo_mime' => $evidenceMime,
            'evidence_photo_name' => $evidenceName,
            'handled_by' => $request->user()->id,
            'closed_at' => $closedAt,
        ]);

        AuditLogger::log('core', 'kasuistis.handling_updated', $accident, ['status' => $oldStatus], [
            'status' => $accident->status,
            'fault_party' => $accident->fault_party,
            'bpjs_jkk_claimed' => $accident->bpjs_jkk_claimed,
        ]);

        return redirect()
            ->route('kasuistis.show', $accident)
            ->with('success', 'Data penanganan & investigasi kasus berhasil diperbarui.');
    }

    public function storeCostItem(Request $request, AccidentCase $accident, PrivateFileService $files): RedirectResponse
    {
        $validated = $request->validate([
            'category' => ['required', Rule::in(array_keys(AccidentCostItem::CATEGORY_LABELS))],
            'description' => ['required', 'string', 'max:255'],
            'vendor_name' => ['nullable', 'string', 'max:150'],
            'amount' => ['required', 'integer', 'min:1', 'max:9999999999'],
            'cost_date' => ['nullable', 'date'],
            'receipt' => ['nullable', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:5120'],
        ]);

        $receiptPath = null;
        $receiptMime = null;
        $receiptName = null;
        if ($request->hasFile('receipt')) {
            $stored = $files->storeUploadedFile($request->file('receipt'), 'kasuistis/receipts', true);
            $receiptPath = $stored['path'];
            $receiptMime = $stored['mime_type'];
            $receiptName = $stored['original_name'];
        }

        $item = $accident->costItems()->create([
            'category' => $validated['category'],
            'description' => $validated['description'],
            'vendor_name' => ($validated['vendor_name'] ?? null) ?: null,
            'amount' => (int) $validated['amount'],
            'cost_date' => ($validated['cost_date'] ?? null) ?: now()->toDateString(),
            'receipt_path' => $receiptPath,
            'receipt_mime' => $receiptMime,
            'receipt_name' => $receiptName,
            'created_by' => $request->user()->id,
        ]);

        $accident->recalculateFinancials();

        AuditLogger::log('core', 'kasuistis.cost_added', $accident, null, [
            'cost_item_id' => $item->id,
            'category' => $item->category,
            'amount' => $item->amount,
            'total_cost' => $accident->total_cost,
        ]);

        return redirect()
            ->to(route('kasuistis.show', $accident).'#bagian-biaya')
            ->with('success', 'Rincian biaya kerusakan berhasil ditambahkan.');
    }

    public function destroyCostItem(AccidentCase $accident, AccidentCostItem $costItem, PrivateFileService $files): RedirectResponse
    {
        abort_unless($costItem->accident_case_id === $accident->id, 404);

        $deletedAmount = $costItem->amount;
        $files->deleteIfExists($costItem->receipt_path);
        $costItem->delete();

        $accident->recalculateFinancials();

        AuditLogger::log('core', 'kasuistis.cost_deleted', $accident, ['amount' => $deletedAmount], [
            'total_cost' => $accident->total_cost,
        ]);

        return redirect()
            ->to(route('kasuistis.show', $accident).'#bagian-biaya')
            ->with('success', 'Item biaya kerusakan berhasil dihapus.');
    }

    public function updateFinancing(Request $request, AccidentCase $accident): RedirectResponse
    {
        $validated = $request->validate([
            'financing_scheme' => ['required', Rule::in(array_keys(AccidentCase::FINANCING_LABELS))],
            'company_share' => ['nullable', 'integer', 'min:0', 'max:9999999999'],
            'insurance_share' => ['nullable', 'integer', 'min:0', 'max:9999999999'],
            'third_party_share' => ['nullable', 'integer', 'min:0', 'max:9999999999'],
            'driver_share' => ['nullable', 'integer', 'min:0', 'max:9999999999'],
            'advance_amount' => ['nullable', 'integer', 'min:0', 'max:9999999999'],
            'advance_status' => ['required', Rule::in(array_keys(AccidentCase::ADVANCE_STATUS_LABELS))],
            'advance_disbursed_at' => ['nullable', 'date'],
            'installment_plan_note' => ['nullable', 'string', 'max:255'],
        ]);

        $advanceAmount = (int) ($validated['advance_amount'] ?? 0);
        $advanceStatus = $validated['advance_status'];

        if ($advanceAmount > 0 && $advanceStatus === 'none') {
            $advanceStatus = 'outstanding';
        } elseif ($advanceAmount === 0 && $advanceStatus !== 'waived') {
            $advanceStatus = 'none';
        }

        $accident->update([
            'financing_scheme' => $validated['financing_scheme'],
            'company_share' => (int) ($validated['company_share'] ?? 0),
            'insurance_share' => (int) ($validated['insurance_share'] ?? 0),
            'third_party_share' => (int) ($validated['third_party_share'] ?? 0),
            'driver_share' => (int) ($validated['driver_share'] ?? 0),
            'advance_amount' => $advanceAmount,
            'advance_status' => $advanceStatus,
            'advance_disbursed_at' => ($validated['advance_disbursed_at'] ?? null) ?: null,
            'installment_plan_note' => ($validated['installment_plan_note'] ?? null) ?: null,
            'handled_by' => $request->user()->id,
        ]);

        $accident->recalculateFinancials();

        AuditLogger::log('core', 'kasuistis.financing_updated', $accident, null, [
            'financing_scheme' => $accident->financing_scheme,
            'advance_amount' => $accident->advance_amount,
            'advance_status' => $accident->advance_status,
        ]);

        NotificationService::sendToUser(
            $accident->user_id,
            'kasuistis',
            'Update Pembiayaan Kasuistis',
            "Skema pembiayaan kasus {$accident->case_number} telah diperbarui oleh Admin.",
            route('kasuistis.mine.show', $accident),
            'bi-car-front-fill',
            'warning'
        );

        return redirect()
            ->to(route('kasuistis.show', $accident).'#bagian-pembiayaan')
            ->with('success', 'Mekanisme pembiayaan dan status talangan berhasil disimpan.');
    }

    public function storeRepayment(Request $request, AccidentCase $accident, PrivateFileService $files): RedirectResponse
    {
        $validated = $request->validate([
            'paid_date' => ['required', 'date'],
            'amount' => ['required', 'integer', 'min:1', 'max:9999999999'],
            'method' => ['required', Rule::in(array_keys(AccidentRepayment::METHOD_LABELS))],
            'reference_note' => ['nullable', 'string', 'max:255'],
            'proof' => ['nullable', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:5120'],
        ]);

        $proofPath = null;
        $proofMime = null;
        $proofName = null;
        if ($request->hasFile('proof')) {
            $stored = $files->storeUploadedFile($request->file('proof'), 'kasuistis/repayments', true);
            $proofPath = $stored['path'];
            $proofMime = $stored['mime_type'];
            $proofName = $stored['original_name'];
        }

        $repayment = $accident->repayments()->create([
            'paid_date' => $validated['paid_date'],
            'amount' => (int) $validated['amount'],
            'method' => $validated['method'],
            'reference_note' => ($validated['reference_note'] ?? null) ?: null,
            'proof_path' => $proofPath,
            'proof_mime' => $proofMime,
            'proof_name' => $proofName,
            'recorded_by' => $request->user()->id,
        ]);

        $accident->recalculateFinancials();

        AuditLogger::log('core', 'kasuistis.repayment_recorded', $accident, null, [
            'repayment_id' => $repayment->id,
            'amount' => $repayment->amount,
            'method' => $repayment->method,
            'repaid_amount' => $accident->repaid_amount,
            'advance_status' => $accident->advance_status,
        ]);

        return redirect()
            ->to(route('kasuistis.show', $accident).'#bagian-cicilan')
            ->with('success', 'Pembayaran / cicilan talangan berhasil dicatat.');
    }

    public function destroyRepayment(AccidentCase $accident, AccidentRepayment $repayment, PrivateFileService $files): RedirectResponse
    {
        abort_unless($repayment->accident_case_id === $accident->id, 404);

        $deletedAmount = $repayment->amount;
        $files->deleteIfExists($repayment->proof_path);
        $repayment->delete();

        $accident->recalculateFinancials();

        AuditLogger::log('core', 'kasuistis.repayment_deleted', $accident, ['amount' => $deletedAmount], [
            'repaid_amount' => $accident->repaid_amount,
            'advance_status' => $accident->advance_status,
        ]);

        return redirect()
            ->to(route('kasuistis.show', $accident).'#bagian-cicilan')
            ->with('success', 'Catatan pembayaran talangan berhasil dihapus.');
    }

    public function printReport(Request $request, AccidentCase $accident): View
    {
        $viewer = $request->user();
        abort_unless(
            $viewer->can('kasuistis.view') || $viewer->id === $accident->user_id,
            403
        );

        $accident->load(['user.category', 'user.profile', 'user.bpjs', 'reporter', 'handler', 'costItems', 'repayments']);

        $organization = SettingsRepository::get('organization_name', 'PT. Natyarza Artha Vardhana');
        $orgAddress = SettingsRepository::get('organization_address', 'Jl. Jupiter Utama Blok E2 No. 40, Kel. Sekejati, Kec. Buahbatu, Kota Bandung');
        $orgPhone = SettingsRepository::get('organization_phone', '0811-2345-6789');
        $orgEmail = SettingsRepository::get('organization_email', 'admin@natyarzaav.co.id');
        $directorName = SettingsRepository::get('organization_director_name', 'Pimpinan Operasional');

        return view('core.kasuistis.print', compact(
            'accident',
            'organization',
            'orgAddress',
            'orgPhone',
            'orgEmail',
            'directorName'
        ));
    }

    public function streamAttachment(
        Request $request,
        PrivateFileService $files,
        AccidentCase $accident,
        string $type,
        ?int $itemId = null
    ): Response {
        $viewer = $request->user();
        abort_unless(
            $viewer->can('kasuistis.view') || $viewer->id === $accident->user_id,
            403
        );

        if ($type === 'evidence') {
            abort_if(! $accident->evidence_photo_path, 404);

            return $files->streamInline(
                $accident->evidence_photo_path,
                $accident->evidence_photo_mime ?: 'image/jpeg',
                $accident->evidence_photo_name ?: 'bukti-tkp.jpg',
                true
            );
        }

        if ($type === 'cost') {
            $item = $accident->costItems()->findOrFail($itemId);
            abort_if(! $item->receipt_path, 404);

            return $files->streamInline(
                $item->receipt_path,
                $item->receipt_mime ?: 'image/jpeg',
                $item->receipt_name ?: 'nota-biaya.jpg',
                true
            );
        }

        if ($type === 'repayment') {
            $rep = $accident->repayments()->findOrFail($itemId);
            abort_if(! $rep->proof_path, 404);

            return $files->streamInline(
                $rep->proof_path,
                $rep->proof_mime ?: 'image/jpeg',
                $rep->proof_name ?: 'bukti-cicilan.jpg',
                true
            );
        }

        abort(404);
    }

    // ==================== DRIVER SELF-SERVICE ====================

    public function mine(Request $request): View
    {
        $user = $request->user();
        $cases = AccidentCase::query()
            ->where('user_id', $user->id)
            ->withCount(['costItems', 'repayments'])
            ->orderByDesc('incident_at')
            ->orderByDesc('id')
            ->get();

        $summary = [
            'total' => $cases->count(),
            'active' => $cases->where('status', '!=', 'closed')->count(),
            'remaining_advance' => (int) $cases->sum(fn (AccidentCase $c) => $c->remainingAdvance()),
        ];

        return view('core.kasuistis.mine', compact('user', 'cases', 'summary'));
    }

    public function createSelf(Request $request): View
    {
        $user = $request->user()->load('profile');

        return view('core.kasuistis.create-self', compact('user'));
    }

    public function storeSelf(Request $request, PrivateFileService $files): RedirectResponse
    {
        $validated = $request->validate([
            'incident_at' => ['required', 'date'],
            'location' => ['required', 'string', 'max:255'],
            'vehicle_plate' => ['nullable', 'string', 'max:40'],
            'route_info' => ['nullable', 'string', 'max:120'],
            'severity' => ['required', Rule::in(array_keys(AccidentCase::SEVERITY_LABELS))],
            'summary' => ['required', 'string', 'max:200'],
            'chronology' => ['required', 'string', 'max:5000'],
            'damage_description' => ['nullable', 'string', 'max:3000'],
            'injury_info' => ['nullable', 'string', 'max:255'],
            'third_party_info' => ['nullable', 'string', 'max:2000'],
            'evidence_photo' => ['nullable', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:5120'],
        ]);

        $user = $request->user()->load('profile');
        $incidentAt = Carbon::parse($validated['incident_at']);

        $evidencePath = null;
        $evidenceMime = null;
        $evidenceName = null;
        if ($request->hasFile('evidence_photo')) {
            $stored = $files->storeUploadedFile($request->file('evidence_photo'), 'kasuistis/evidence', true);
            $evidencePath = $stored['path'];
            $evidenceMime = $stored['mime_type'];
            $evidenceName = $stored['original_name'];
        }

        $case = AccidentCase::create([
            'case_number' => AccidentCase::generateCaseNumber($incidentAt),
            'user_id' => $user->id,
            'reported_by' => $user->id,
            'reported_via' => 'driver',
            'incident_at' => $incidentAt,
            'location' => $validated['location'],
            'vehicle_plate' => ($validated['vehicle_plate'] ?? null) ?: null,
            'route_info' => ($validated['route_info'] ?? null) ?: ($user->profile?->route_info ?? null),
            'severity' => $validated['severity'],
            'status' => 'reported',
            'fault_party' => 'investigating',
            'summary' => $validated['summary'],
            'chronology' => $validated['chronology'],
            'damage_description' => ($validated['damage_description'] ?? null) ?: null,
            'injury_info' => ($validated['injury_info'] ?? null) ?: null,
            'third_party_info' => ($validated['third_party_info'] ?? null) ?: null,
            'evidence_photo_path' => $evidencePath,
            'evidence_photo_mime' => $evidenceMime,
            'evidence_photo_name' => $evidenceName,
        ]);

        AuditLogger::log('core', 'kasuistis.driver_reported', $case, null, [
            'case_number' => $case->case_number,
            'severity' => $case->severity,
            'location' => $case->location,
        ]);

        return redirect()
            ->route('kasuistis.mine.show', $case)
            ->with('success', "Laporan kecelakaan ({$case->case_number}) berhasil dikirim ke Admin. Tim operasional akan segera menindaklanjuti.");
    }

    public function showMine(Request $request, AccidentCase $accident): View
    {
        abort_unless($accident->user_id === $request->user()->id, 403);

        $accident->load(['user.bpjs', 'handler', 'costItems', 'repayments']);

        return view('core.kasuistis.show-mine', compact('accident'));
    }

    private function filteredQuery(Request $request)
    {
        $query = AccidentCase::query();

        if ($search = trim((string) $request->input('q'))) {
            $query->where(function ($q) use ($search) {
                $q->where('case_number', 'like', "%{$search}%")
                    ->orWhere('vehicle_plate', 'like', "%{$search}%")
                    ->orWhere('location', 'like', "%{$search}%")
                    ->orWhere('summary', 'like', "%{$search}%")
                    ->orWhereHas('user', function ($uq) use ($search) {
                        $uq->where('name', 'like', "%{$search}%")
                            ->orWhere('username', 'like', "%{$search}%")
                            ->orWhere('identity_number', 'like', "%{$search}%");
                    });
            });
        }

        if ($status = $request->input('status')) {
            $query->where('status', $status);
        }

        if ($severity = $request->input('severity')) {
            $query->where('severity', $severity);
        }

        if ($scheme = $request->input('financing_scheme')) {
            $query->where('financing_scheme', $scheme);
        }

        if ($advStatus = $request->input('advance_status')) {
            if ($advStatus === 'active_debt') {
                $query->whereIn('advance_status', ['pending_disbursement', 'outstanding', 'partial'])
                    ->whereColumn('advance_amount', '>', 'repaid_amount');
            } else {
                $query->where('advance_status', $advStatus);
            }
        }

        if ($driverId = (int) $request->input('user_id', 0)) {
            $query->where('user_id', $driverId);
        }

        return $query;
    }
}
