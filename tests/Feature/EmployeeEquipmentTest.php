<?php

namespace Tests\Feature;

use App\Models\User;
use App\Modules\Core\Models\EmployeeEquipment;
use App\Modules\Core\Models\EquipmentItem;
use App\Modules\Core\Models\UserCategory;
use Database\Seeders\CoreMasterSeeder;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class EmployeeEquipmentTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $pimpinan;

    private User $driverLengkap;

    private User $driverBelum;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
        $this->seed(RolePermissionSeeder::class);
        $this->seed(CoreMasterSeeder::class);

        $driverCat = UserCategory::where('code', 'sopir_angkot')->firstOrFail();
        $staffCat = UserCategory::where('code', 'karyawan_kantor')->firstOrFail();

        $this->admin = User::create([
            'username' => 'admin_eq_test',
            'name' => 'Admin Kelengkapan',
            'email' => 'admin-eq@test.local',
            'password' => bcrypt('password123'),
            'user_category_id' => $staffCat->id,
            'status' => 'active',
            'must_change_password' => false,
        ]);
        $this->admin->assignRole('Admin');

        $this->pimpinan = User::create([
            'username' => 'pimpinan_eq_test',
            'name' => 'Pimpinan Kelengkapan',
            'email' => 'pimpinan-eq@test.local',
            'password' => bcrypt('password123'),
            'user_category_id' => $staffCat->id,
            'status' => 'active',
            'must_change_password' => false,
        ]);
        $this->pimpinan->assignRole('Pimpinan');

        $this->driverLengkap = User::create([
            'username' => 'driver_eq_1',
            'identity_number' => 'NTZ-DRV-601',
            'name' => 'Dadang Lengkap',
            'phone' => '081266660001',
            'password' => bcrypt('password123'),
            'user_category_id' => $driverCat->id,
            'status' => 'active',
            'must_change_password' => false,
        ]);
        $this->driverLengkap->assignRole('Pengguna');

        $this->driverBelum = User::create([
            'username' => 'driver_eq_2',
            'identity_number' => 'NTZ-DRV-602',
            'name' => 'Cecep Kurang',
            'phone' => '081266660002',
            'password' => bcrypt('password123'),
            'user_category_id' => $driverCat->id,
            'status' => 'active',
            'must_change_password' => false,
        ]);
        $this->driverBelum->assignRole('Pengguna');
    }

    public function test_kelola_kelengkapan_tambah_item_kustom_filter_cetak_a4_export_csv_dan_rbac(): void
    {
        // 1. Pastikan 3 item bawaan otomatis ter-seed
        $idCard = EquipmentItem::where('code', 'id_card')->firstOrFail();
        $seragam = EquipmentItem::where('code', 'seragam')->firstOrFail();
        $kip = EquipmentItem::where('code', 'kip')->firstOrFail();

        // 2. Admin bisa menambah jenis kelengkapan baru sendiri (opsional)
        $this->actingAs($this->admin)
            ->post(route('equipment.items.store'), [
                'name' => 'Rompi Safety',
                'has_size' => '1',
                'is_required' => '0',
            ])
            ->assertRedirect();

        $rompi = EquipmentItem::where('name', 'Rompi Safety')->firstOrFail();
        $this->assertTrue($rompi->has_size);
        $this->assertFalse($rompi->is_required);

        // 3. Admin lengkapi ID Card, Seragam XL (2 stel), dan KIP untuk driverLengkap
        $this->actingAs($this->admin)
            ->put(route('equipment.update', $this->driverLengkap), [
                'items' => [
                    $idCard->id => [
                        'status' => 'issued',
                        'item_number' => 'IDC-2026-001',
                        'quantity' => 1,
                        'issued_date' => now()->toDateString(),
                        'receipt_photo' => UploadedFile::fake()->image('idcard.jpg'),
                    ],
                    $seragam->id => [
                        'status' => 'issued',
                        'size' => 'XL',
                        'quantity' => 2,
                        'issued_date' => now()->toDateString(),
                    ],
                    $kip->id => [
                        'status' => 'issued',
                        'item_number' => 'KIP-BDG-889',
                        'quantity' => 1,
                        'issued_date' => now()->toDateString(),
                        'expires_at' => now()->addYear()->toDateString(),
                    ],
                    $rompi->id => [
                        'status' => 'not_issued',
                        'quantity' => 1,
                    ],
                ],
            ])
            ->assertRedirect();

        $eqIdCard = EmployeeEquipment::where('user_id', $this->driverLengkap->id)
            ->where('equipment_item_id', $idCard->id)
            ->firstOrFail();
        $this->assertNotNull($eqIdCard->receipt_photo_path);

        // 4. Filter Lengkap vs Belum Lengkap di Kelengkapan Driver & Manajemen Driver
        $this->actingAs($this->admin)
            ->get(route('equipment.index', ['equipment_filter' => 'complete']))
            ->assertOk()
            ->assertSee('Dadang Lengkap')
            ->assertSee('Rompi Safety')
            ->assertDontSee('Cecep Kurang')
            ->assertDontSee('Pimpinan Kelengkapan');

        $this->actingAs($this->admin)
            ->get(route('equipment.index', ['equipment_filter' => 'missing:'.$kip->id]))
            ->assertOk()
            ->assertSee('Cecep Kurang')
            ->assertDontSee('Dadang Lengkap');

        $this->actingAs($this->driverLengkap)
            ->get(route('equipment.mine'))
            ->assertOk()
            ->assertSee('3/4 Diterima')
            ->assertSee('KIP-BDG-889')
            ->assertSee('Rompi Safety');

        $this->actingAs($this->admin)
            ->get(route('drivers.index', ['equipment_filter' => 'complete']))
            ->assertOk()
            ->assertSee('Dadang Lengkap')
            ->assertSee('Lengkap (3/3)')
            ->assertDontSee('Cecep Kurang');

        // 5. Profil HP driver & Cetak Tanda Terima A4 (driver lain 403)
        $this->actingAs($this->driverLengkap)
            ->get(route('profile.show'))
            ->assertOk()
            ->assertSee('Kelengkapan Kerja Saya')
            ->assertSee('IDC-2026-001')
            ->assertSee('KIP-BDG-889');

        $this->actingAs($this->driverLengkap)
            ->get(route('equipment.print', $this->driverLengkap))
            ->assertOk()
            ->assertSee('BERITA ACARA')
            ->assertSee('IDC-2026-001')
            ->assertSee('KIP-BDG-889');

        $this->actingAs($this->driverBelum)
            ->get(route('equipment.print', $this->driverLengkap))
            ->assertForbidden();

        // 6. Export Excel (.xlsx) & RBAC Pimpinan (view only)
        $xlsx = $this->actingAs($this->pimpinan)
            ->get(route('equipment.export', ['equipment_filter' => 'complete']));

        $xlsx->assertOk()
            ->assertHeader('content-type', \App\Support\ExcelExporter::XLSX_MIME);
        $content = \App\Support\ExcelExporter::extractSheetXml($xlsx->getContent());
        $this->assertStringContainsString('Dadang Lengkap', $content);
        $this->assertStringContainsString('XL (2 pcs)', $content);
        $this->assertStringContainsString('KIP-BDG-889', $content);
        $this->assertStringNotContainsString('Cecep Kurang', $content);

        $this->actingAs($this->pimpinan)
            ->get(route('equipment.edit', $this->driverBelum))
            ->assertForbidden();
    }
}
