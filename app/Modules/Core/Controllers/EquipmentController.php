<?php

namespace App\Modules\Core\Controllers;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\Core\Models\EmployeeEquipment;
use App\Modules\Core\Models\EquipmentItem;
use App\Modules\Core\Models\UserCategory;
use App\Modules\Core\Services\PrivateFileService;
use App\Support\AuditLogger;
use App\Support\ExcelExporter;
use App\Support\SettingsRepository;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

class EquipmentController extends Controller
{
    public function mine(Request $request): View
    {
        $user = $request->user()->load(['equipments', 'category']);
        $equipmentItems = EquipmentItem::where('is_active', true)->orderBy('sort_order')->orderBy('id')->get();
        $eqMap = $user->equipments->keyBy('equipment_item_id');
        $totalCount = $equipmentItems->count();
        $receivedCount = $equipmentItems->filter(fn ($i) => ($eqMap->get($i->id)?->status ?? 'not_issued') === 'issued')->count();

        return view('core.equipment.mine', compact('user', 'equipmentItems', 'eqMap', 'totalCount', 'receivedCount'));
    }

    public function index(Request $request): View
    {
        $items = EquipmentItem::where('is_active', true)
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();

        $requiredItemIds = $items->where('is_required', true)->pluck('id')->all();

        $query = $this->filteredQuery($request, $requiredItemIds);
        $employees = $query->orderBy('name')->paginate(15)->withQueryString();
        $categories = UserCategory::orderBy('name')->get();

        // Statistik pada pegawai operasional aktif (non Admin/Super Admin/Pimpinan)
        $activeBase = User::query()->operationalEmployees()->where('status', 'active');
        $totalActive = (clone $activeBase)->count();

        $completeQuery = clone $activeBase;
        self::applyEquipmentFilter($completeQuery, 'complete', $requiredItemIds);
        $completeCount = $completeQuery->count();

        $incompleteCount = max(0, $totalActive - $completeCount);

        $damagedCount = (clone $activeBase)
            ->whereHas('equipments', fn ($q) => $q->where('status', 'damaged_lost')->whereIn('equipment_item_id', $items->pluck('id')))
            ->count();

        $summary = [
            'total_active' => $totalActive,
            'complete' => $completeCount,
            'incomplete' => $incompleteCount,
            'damaged_lost' => $damagedCount,
        ];

        return view('core.equipment.index', compact('employees', 'items', 'categories', 'summary'));
    }

    public function exportCsv(Request $request): Response
    {
        $items = EquipmentItem::where('is_active', true)
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();

        $requiredItemIds = $items->where('is_required', true)->pluck('id')->all();
        $employees = $this->filteredQuery($request, $requiredItemIds)->orderBy('name')->get();
        $filename = 'rekap-kelengkapan-driver-'.now()->format('Ymd-His').'.xlsx';

        $headers = ['Nama Lengkap', 'No. Identitas', 'Kategori', 'No. HP', 'Status Akun'];
        foreach ($items as $item) {
            $headers[] = $item->name.' (Status)';
            if ($item->has_size) {
                $headers[] = $item->shortName().' (Ukuran / Qty)';
            }
            if ($item->has_number) {
                $headers[] = $item->shortName().' (Nomor)';
            }
            if ($item->has_expiry) {
                $headers[] = $item->shortName().' (Berlaku s/d)';
            }
        }

        $data = [];
        foreach ($employees as $emp) {
            $eqMap = $emp->equipments->keyBy('equipment_item_id');
            $row = [
                $emp->name,
                $emp->identity_number ?? '',
                $emp->category?->name ?? '',
                $emp->phone ?? '',
                $emp->isActive() ? 'Aktif' : 'Nonaktif',
            ];

            foreach ($items as $item) {
                $eq = $eqMap->get($item->id);
                $row[] = EmployeeEquipment::statusLabel($eq?->status);
                if ($item->has_size) {
                    $row[] = $eq?->size ? ($eq->size.' ('.$eq->quantity.' pcs)') : ($eq && $eq->status === 'issued' ? $eq->quantity.' pcs' : '');
                }
                if ($item->has_number) {
                    $row[] = $eq?->item_number ?? '';
                }
                if ($item->has_expiry) {
                    $row[] = $eq?->expires_at?->format('Y-m-d') ?? '';
                }
            }

            $data[] = $row;
        }

        return ExcelExporter::download(
            filename: $filename,
            sheetName: 'Kelengkapan Driver',
            title: 'Rekap Kelengkapan Kerja Driver',
            headers: $headers,
            rows: $data
        );
    }

    public function edit(User $user): View
    {
        $user->load(['category', 'profile', 'equipments.updatedBy']);
        $items = EquipmentItem::where('is_active', true)
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();

        $eqMap = $user->equipments->keyBy('equipment_item_id');
        $statuses = EmployeeEquipment::STATUSES;
        $sizes = EmployeeEquipment::SIZES;

        return view('core.equipment.edit', compact('user', 'items', 'eqMap', 'statuses', 'sizes'));
    }

    public function update(Request $request, User $user, PrivateFileService $files): RedirectResponse
    {
        $items = EquipmentItem::where('is_active', true)->orderBy('sort_order')->get();

        $rules = [
            'redirect_to' => ['nullable', 'string', 'max:255'],
            'items' => ['required', 'array'],
        ];
        foreach ($items as $item) {
            $id = $item->id;
            $rules["items.{$id}.status"] = ['required', Rule::in(array_keys(EmployeeEquipment::STATUSES))];
            $rules["items.{$id}.item_number"] = ['nullable', 'string', 'max:80'];
            $rules["items.{$id}.size"] = ['nullable', 'string', 'max:20'];
            $rules["items.{$id}.quantity"] = ['nullable', 'integer', 'min:1', 'max:50'];
            $rules["items.{$id}.issued_date"] = ['nullable', 'date'];
            $rules["items.{$id}.expires_at"] = ['nullable', 'date'];
            $rules["items.{$id}.returned_date"] = ['nullable', 'date'];
            $rules["items.{$id}.notes"] = ['nullable', 'string', 'max:255'];
            $rules["items.{$id}.receipt_photo"] = ['nullable', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:4096'];
        }

        $validated = $request->validate($rules);
        $actorId = $request->user()->id;

        DB::transaction(function () use ($request, $user, $items, $validated, $files, $actorId) {
            $summaryLog = [];

            foreach ($items as $item) {
                $input = $validated['items'][$item->id] ?? null;
                if (! $input) {
                    continue;
                }

                $status = $input['status'];
                $payload = [
                    'status' => $status,
                    'item_number' => trim((string) ($input['item_number'] ?? '')) ?: null,
                    'size' => trim((string) ($input['size'] ?? '')) ?: null,
                    'quantity' => (int) ($input['quantity'] ?? 1) ?: 1,
                    'issued_date' => ($input['issued_date'] ?? null) ?: ($status === 'issued' ? now()->toDateString() : null),
                    'expires_at' => ($input['expires_at'] ?? null) ?: null,
                    'returned_date' => ($input['returned_date'] ?? null) ?: ($status === 'returned' ? now()->toDateString() : null),
                    'notes' => trim((string) ($input['notes'] ?? '')) ?: null,
                    'updated_by' => $actorId,
                ];

                if ($request->hasFile("items.{$item->id}.receipt_photo")) {
                    $stored = $files->storeUploadedFile(
                        $request->file("items.{$item->id}.receipt_photo"),
                        "equipment/{$user->id}/{$item->id}",
                        true
                    );
                    $payload['receipt_photo_path'] = $stored['path'];
                    $payload['receipt_photo_mime'] = $stored['mime_type'];
                    $payload['receipt_photo_original_name'] = $stored['original_name'];
                    $payload['receipt_photo_is_encrypted'] = $stored['is_encrypted'];
                }

                EmployeeEquipment::updateOrCreate(
                    [
                        'user_id' => $user->id,
                        'equipment_item_id' => $item->id,
                    ],
                    $payload
                );

                $summaryLog[$item->code] = $status;
            }

            AuditLogger::log('core', 'equipment.updated', $user, null, [
                'user_id' => $user->id,
                'user_name' => $user->name,
                'items' => $summaryLog,
            ]);
        });

        $redirectTo = (string) ($validated['redirect_to'] ?? '');
        if ($redirectTo !== '' && str_starts_with($redirectTo, url('/'))) {
            return redirect($redirectTo)->with('success', "Data kelengkapan kerja untuk {$user->name} berhasil diperbarui.");
        }

        return redirect()
            ->route('equipment.index')
            ->with('success', "Data kelengkapan kerja untuk {$user->name} berhasil diperbarui.");
    }

    public function printReceipt(Request $request, User $user): View
    {
        $auth = $request->user();
        if ($user->id !== $auth->id && ! $auth->can('equipment.view')) {
            abort(403, 'Anda tidak memiliki izin mengakses tanda terima kelengkapan ini.');
        }

        $user->load(['category', 'profile', 'equipments']);
        $items = EquipmentItem::where('is_active', true)->orderBy('sort_order')->orderBy('id')->get();
        $eqMap = $user->equipments->keyBy('equipment_item_id');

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

        return view('core.equipment.print', compact(
            'user',
            'items',
            'eqMap',
            'organization',
            'orgAddress',
            'orgPhone',
            'orgEmail',
            'signerName',
            'signerTitle',
            'city'
        ));
    }

    public function streamPhoto(Request $request, User $user, EmployeeEquipment $equipment, PrivateFileService $files): Response
    {
        $auth = $request->user();
        if ($user->id !== $auth->id && ! $auth->can('equipment.view')) {
            abort(403, 'Anda tidak memiliki izin mengakses bukti serah terima ini.');
        }

        abort_unless($equipment->user_id === $user->id && $equipment->receipt_photo_path, 404);

        return $files->streamInline(
            $equipment->receipt_photo_path,
            $equipment->receipt_photo_mime ?: 'application/octet-stream',
            $equipment->receipt_photo_original_name ?: 'bukti-kelengkapan',
            $equipment->receipt_photo_is_encrypted
        );
    }

    public function itemsIndex(): View
    {
        $items = EquipmentItem::withCount([
            'employeeEquipments as issued_count' => fn ($q) => $q->where('status', 'issued'),
        ])
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();

        return view('core.equipment.items', compact('items'));
    }

    public function itemsStore(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'has_size' => ['nullable', 'boolean'],
            'has_number' => ['nullable', 'boolean'],
            'has_expiry' => ['nullable', 'boolean'],
            'is_required' => ['nullable', 'boolean'],
        ]);

        $baseCode = Str::slug($validated['name'], '_');
        $baseCode = $baseCode !== '' ? substr($baseCode, 0, 32) : 'item';
        $code = $baseCode;
        $i = 2;
        while (EquipmentItem::where('code', $code)->exists()) {
            $code = substr($baseCode, 0, 28).'_'.$i;
            $i++;
        }

        $nextOrder = ((int) EquipmentItem::max('sort_order')) + 1;

        $item = EquipmentItem::create([
            'code' => $code,
            'name' => $validated['name'],
            'has_size' => $request->boolean('has_size'),
            'has_number' => $request->boolean('has_number'),
            'has_expiry' => $request->boolean('has_expiry'),
            'is_required' => $request->boolean('is_required', true),
            'is_active' => true,
            'sort_order' => $nextOrder,
        ]);

        AuditLogger::log('core', 'equipment_item.created', $item, null, [
            'code' => $item->code,
            'name' => $item->name,
        ]);

        return back()->with('success', "Jenis kelengkapan \"{$item->name}\" berhasil ditambahkan.");
    }

    public function itemsUpdate(Request $request, EquipmentItem $item): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'has_size' => ['nullable', 'boolean'],
            'has_number' => ['nullable', 'boolean'],
            'has_expiry' => ['nullable', 'boolean'],
            'is_required' => ['nullable', 'boolean'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $item->update([
            'name' => $validated['name'],
            'has_size' => $request->boolean('has_size'),
            'has_number' => $request->boolean('has_number'),
            'has_expiry' => $request->boolean('has_expiry'),
            'is_required' => $request->boolean('is_required'),
            'is_active' => $request->boolean('is_active'),
        ]);

        AuditLogger::log('core', 'equipment_item.updated', $item, null, [
            'code' => $item->code,
            'name' => $item->name,
            'is_active' => $item->is_active,
        ]);

        return back()->with('success', "Pengaturan jenis kelengkapan \"{$item->name}\" berhasil diperbarui.");
    }

    /**
     * @param  array<int, int>  $requiredItemIds
     */
    public static function applyEquipmentFilter(Builder $query, ?string $filter, array $requiredItemIds): void
    {
        if (! $filter) {
            return;
        }

        if ($filter === 'complete') {
            foreach ($requiredItemIds as $itemId) {
                $query->whereHas('equipments', fn ($q) => $q->where('equipment_item_id', $itemId)->where('status', 'issued'));
            }

            return;
        }

        if ($filter === 'incomplete') {
            if (empty($requiredItemIds)) {
                $query->whereRaw('1 = 0');

                return;
            }
            $query->where(function ($outer) use ($requiredItemIds) {
                foreach ($requiredItemIds as $itemId) {
                    $outer->orWhereDoesntHave('equipments', fn ($q) => $q->where('equipment_item_id', $itemId)->where('status', 'issued'));
                }
            });

            return;
        }

        if ($filter === 'damaged_lost') {
            $query->whereHas('equipments', fn ($q) => $q->where('status', 'damaged_lost'));

            return;
        }

        if (str_starts_with($filter, 'missing:')) {
            $itemId = (int) substr($filter, 8);
            if ($itemId > 0) {
                $query->whereDoesntHave('equipments', fn ($q) => $q->where('equipment_item_id', $itemId)->where('status', 'issued'));
            }
        }
    }

    /**
     * @param  array<int, int>  $requiredItemIds
     */
    private function filteredQuery(Request $request, array $requiredItemIds): Builder
    {
        $query = User::query()
            ->operationalEmployees()
            ->with(['category', 'equipments']);

        if ($search = trim((string) $request->input('q'))) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('username', 'like', "%{$search}%")
                    ->orWhere('identity_number', 'like', "%{$search}%")
                    ->orWhere('phone', 'like', "%{$search}%")
                    ->orWhereHas('equipments', fn ($eq) => $eq->where('item_number', 'like', "%{$search}%"));
            });
        }

        if ($categoryId = $request->input('category_id')) {
            $query->where('user_category_id', $categoryId);
        }

        $accountStatus = $request->input('account_status', 'active');
        if ($accountStatus && $accountStatus !== 'all') {
            $query->where('status', $accountStatus);
        }

        self::applyEquipmentFilter($query, $request->input('equipment_filter'), $requiredItemIds);

        return $query;
    }
}
