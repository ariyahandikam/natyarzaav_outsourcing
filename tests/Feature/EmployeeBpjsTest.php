<?php

namespace Tests\Feature;

use App\Models\User;
use App\Modules\Core\Models\EmployeeBpjs;
use App\Modules\Core\Models\UserCategory;
use Database\Seeders\CoreMasterSeeder;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class EmployeeBpjsTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $pimpinan;

    private User $driverA;

    private User $driverB;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
        $this->seed(RolePermissionSeeder::class);
        $this->seed(CoreMasterSeeder::class);

        $driverCat = UserCategory::where('code', 'sopir_angkot')->firstOrFail();
        $staffCat = UserCategory::where('code', 'karyawan_kantor')->firstOrFail();

        $this->admin = User::create([
            'username' => 'admin_bpjs_test',
            'name' => 'Admin BPJS',
            'email' => 'admin-bpjs@test.local',
            'password' => bcrypt('password123'),
            'user_category_id' => $staffCat->id,
            'status' => 'active',
            'must_change_password' => false,
        ]);
        $this->admin->assignRole('Admin');

        $this->pimpinan = User::create([
            'username' => 'pimpinan_bpjs_test',
            'name' => 'Pimpinan BPJS',
            'email' => 'pimpinan-bpjs@test.local',
            'password' => bcrypt('password123'),
            'user_category_id' => $staffCat->id,
            'status' => 'active',
            'must_change_password' => false,
        ]);
        $this->pimpinan->assignRole('Pimpinan');

        $this->driverA = User::create([
            'username' => 'driver_bpjs_a',
            'identity_number' => 'NTZ-DRV-801',
            'name' => 'Dedi Terdaftar',
            'phone' => '081255550001',
            'password' => bcrypt('password123'),
            'user_category_id' => $driverCat->id,
            'status' => 'active',
            'must_change_password' => false,
        ]);
        $this->driverA->assignRole('Pengguna');

        $this->driverB = User::create([
            'username' => 'driver_bpjs_b',
            'identity_number' => 'NTZ-DRV-802',
            'name' => 'Rudi Belum',
            'phone' => '081255550002',
            'password' => bcrypt('password123'),
            'user_category_id' => $driverCat->id,
            'status' => 'active',
            'must_change_password' => false,
        ]);
        $this->driverB->assignRole('Pengguna');
    }

    public function test_kelola_bpjs_filter_daftar_pegawai_export_csv_profil_driver_dan_rbac(): void
    {
        // 1. Awalnya kedua driver berstatus belum terdaftar
        $this->actingAs($this->admin)
            ->get(route('drivers.index', ['bpjs_filter' => 'incomplete']))
            ->assertOk()
            ->assertSee('Dedi Terdaftar')
            ->assertSee('Rudi Belum')
            ->assertSee('Kes: Belum')
            ->assertSee('TK/JKK: Belum');

        // 2. Admin lengkapi BPJS Kesehatan + BPJS Ketenagakerjaan (JKK, JKM) + upload kartu untuk driverA
        $this->actingAs($this->admin)
            ->put(route('bpjs.update', $this->driverA), [
                'health_status' => 'active',
                'health_number' => '0001234567890',
                'health_class' => 'Kelas 2',
                'health_active_since' => now()->subMonth()->toDateString(),
                'health_card' => UploadedFile::fake()->image('bpjs_kes.jpg'),
                'employment_status' => 'active',
                'employment_number' => '26098765432',
                'employment_programs' => ['JKK', 'JKM'],
                'employment_active_since' => now()->subMonth()->toDateString(),
                'employment_card' => UploadedFile::fake()->image('bpjs_tk.jpg'),
                'notes' => 'Ditanggung perusahaan.',
            ])
            ->assertRedirect();

        $bpjs = EmployeeBpjs::where('user_id', $this->driverA->id)->firstOrFail();
        $this->assertSame('active', $bpjs->health_status);
        $this->assertSame('active', $bpjs->employment_status);
        $this->assertSame(['JKK', 'JKM'], $bpjs->employment_programs);
        $this->assertNotNull($bpjs->health_card_path);
        $this->assertNotNull($bpjs->employment_card_path);

        // 3. Filter BPJS Lengkap vs Belum Lengkap di Manajemen Driver, Manajemen Pengguna, & Rekap BPJS
        $this->actingAs($this->admin)
            ->get(route('drivers.index', ['bpjs_filter' => 'complete']))
            ->assertOk()
            ->assertSee('Dedi Terdaftar')
            ->assertSee('Kes: Terdaftar')
            ->assertSee('TK/JKK: Terdaftar')
            ->assertDontSee('Rudi Belum');

        $this->actingAs($this->admin)
            ->get(route('users.index', ['bpjs_filter' => 'employment_unregistered']))
            ->assertOk()
            ->assertSee('Rudi Belum')
            ->assertDontSee('Dedi Terdaftar');

        $this->actingAs($this->admin)
            ->get(route('bpjs.index', ['bpjs_filter' => 'complete']))
            ->assertOk()
            ->assertSee('Dedi Terdaftar')
            ->assertSee('0001234567890')
            ->assertSee('26098765432');

        // 4. Profil & Beranda HP driver menampilkan badge 2/2, halaman khusus /bpjs-saya berfungsi, & kartu 403 untuk driver lain
        $this->actingAs($this->driverA)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('2/2');

        $this->actingAs($this->driverA)
            ->get(route('bpjs.mine'))
            ->assertOk()
            ->assertSee('2/2 Terdaftar Aktif')
            ->assertSee('0001234567890')
            ->assertSee('26098765432');

        $this->actingAs($this->driverA)
            ->get(route('profile.show'))
            ->assertOk()
            ->assertSee('Kepesertaan BPJS Saya')
            ->assertSee('2/2 Terdaftar')
            ->assertSee('0001234567890')
            ->assertSee('26098765432')
            ->assertSee('JKK, JKM');

        $this->actingAs($this->driverA)
            ->get(route('bpjs.card', [$this->driverA, 'health']))
            ->assertOk();

        $this->actingAs($this->driverB)
            ->get(route('bpjs.card', [$this->driverA, 'health']))
            ->assertForbidden();

        // 5. Export Excel (.xlsx) bekerja & Pimpinan (view only) bisa lihat/export tapi 403 saat edit
        $xlsxResponse = $this->actingAs($this->pimpinan)
            ->get(route('bpjs.export', ['bpjs_filter' => 'employment_unregistered']));

        $xlsxResponse->assertOk()
            ->assertHeader('content-type', \App\Support\ExcelExporter::XLSX_MIME);
        $sheetXml = \App\Support\ExcelExporter::extractSheetXml($xlsxResponse->getContent());
        $this->assertStringContainsString('Rudi Belum', $sheetXml);
        $this->assertStringNotContainsString('Dedi Terdaftar', $sheetXml);
        $this->assertStringNotContainsString('Admin BPJS', $sheetXml);
        $this->assertStringNotContainsString('Pimpinan BPJS', $sheetXml);

        // Akun Admin & Pimpinan tidak muncul di tabel BPJS Pegawai
        $this->actingAs($this->admin)
            ->get(route('bpjs.index'))
            ->assertOk()
            ->assertSee('Dedi Terdaftar')
            ->assertSee('Rudi Belum')
            ->assertDontSee(route('bpjs.edit', $this->admin), false)
            ->assertDontSee(route('bpjs.edit', $this->pimpinan), false)
            ->assertDontSee('Pimpinan BPJS');

        $this->actingAs($this->pimpinan)
            ->get(route('bpjs.edit', $this->driverB))
            ->assertForbidden();
    }
}
