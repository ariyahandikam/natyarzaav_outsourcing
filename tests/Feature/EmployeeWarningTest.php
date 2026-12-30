<?php

namespace Tests\Feature;

use App\Models\User;
use App\Modules\Core\Models\EmployeeWarning;
use App\Modules\Core\Models\UserCategory;
use Database\Seeders\CoreMasterSeeder;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class EmployeeWarningTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $pimpinan;

    private User $driver;

    private User $otherDriver;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
        $this->seed(RolePermissionSeeder::class);
        $this->seed(CoreMasterSeeder::class);

        $driverCat = UserCategory::where('code', 'sopir_angkot')->firstOrFail();
        $staffCat = UserCategory::where('code', 'karyawan_kantor')->firstOrFail();

        $this->admin = User::create([
            'username' => 'admin_sp_test',
            'name' => 'Admin SP',
            'email' => 'admin-sp@test.local',
            'password' => bcrypt('password123'),
            'user_category_id' => $staffCat->id,
            'status' => 'active',
            'must_change_password' => false,
        ]);
        $this->admin->assignRole('Admin');

        $this->pimpinan = User::create([
            'username' => 'pimpinan_sp_test',
            'name' => 'Pimpinan SP',
            'email' => 'pimpinan-sp@test.local',
            'password' => bcrypt('password123'),
            'user_category_id' => $staffCat->id,
            'status' => 'active',
            'must_change_password' => false,
        ]);
        $this->pimpinan->assignRole('Pimpinan');

        $this->driver = User::create([
            'username' => 'driver_sp_1',
            'identity_number' => 'NTZ-DRV-901',
            'name' => 'Budi Pramudi',
            'phone' => '081211112222',
            'password' => bcrypt('password123'),
            'user_category_id' => $driverCat->id,
            'status' => 'active',
            'must_change_password' => false,
        ]);
        $this->driver->assignRole('Pengguna');

        $this->otherDriver = User::create([
            'username' => 'driver_sp_2',
            'identity_number' => 'NTZ-DRV-902',
            'name' => 'Andi Pramudi',
            'phone' => '081233334444',
            'password' => bcrypt('password123'),
            'user_category_id' => $driverCat->id,
            'status' => 'active',
            'must_change_password' => false,
        ]);
        $this->otherDriver->assignRole('Pengguna');
    }

    public function test_siklus_lengkap_sp1_sp2_sp3_tampil_di_daftar_pegawai_dashboard_driver_cetak_dan_cabut(): void
    {
        // 1. Awalnya rekomendasi adalah SP 1
        $this->assertSame(1, $this->driver->recommendedNextWarningLevel());

        // 2. Admin terbitkan SP 1 dengan bukti pendukung
        $this->actingAs($this->admin)
            ->post(route('warnings.store'), [
                'user_id' => $this->driver->id,
                'level' => 1,
                'category' => 'absensi',
                'subject' => 'Tidak masuk tanpa keterangan',
                'description' => 'Tidak hadir pada shift pagi tanpa izin tertulis.',
                'incident_date' => now()->subDay()->toDateString(),
                'issued_date' => now()->toDateString(),
                'valid_until' => now()->addMonths(6)->toDateString(),
                'evidence' => UploadedFile::fake()->image('bukti.jpg'),
            ])
            ->assertRedirect();

        $sp1 = EmployeeWarning::where('user_id', $this->driver->id)->firstOrFail();
        $this->assertStringContainsString('/SP1-NAV/', $sp1->warning_number);
        $this->assertNotNull($sp1->evidence_path);
        $this->assertSame(2, $this->driver->fresh()->recommendedNextWarningLevel());

        // 3. Tampil di Manajemen Driver, Manajemen Pengguna, dan filter warning_level=1
        $this->actingAs($this->admin)
            ->get(route('drivers.index', ['warning_level' => '1']))
            ->assertOk()
            ->assertSee('Budi Pramudi')
            ->assertSee('SP 1')
            ->assertDontSee('Andi Pramudi');

        $this->actingAs($this->admin)
            ->get(route('users.index', ['warning_level' => '1']))
            ->assertOk()
            ->assertSee('Budi Pramudi')
            ->assertSee('SP 1');

        // 4. Tampil di Dashboard HP Driver & halaman Surat Peringatan Saya + bisa cetak A4
        $this->actingAs($this->driver)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Surat Peringatan Aktif')
            ->assertSee('SP 1')
            ->assertSee('Tidak masuk tanpa keterangan');

        $this->actingAs($this->driver)
            ->get(route('warnings.mine'))
            ->assertOk()
            ->assertSee($sp1->warning_number);

        $this->actingAs($this->driver)
            ->get(route('warnings.print', $sp1))
            ->assertOk()
            ->assertSee('SURAT PERINGATAN I (PERTAMA)')
            ->assertSee($sp1->warning_number);

        // Driver lain dilarang melihat cetak surat SP driver ini
        $this->actingAs($this->otherDriver)
            ->get(route('warnings.print', $sp1))
            ->assertForbidden();

        // 5. Fleksibel: Admin bisa langsung menerbitkan SP 3 untuk pelanggaran berat
        $this->actingAs($this->admin)
            ->post(route('warnings.store'), [
                'user_id' => $this->driver->id,
                'level' => 3,
                'category' => 'sop_keselamatan',
                'subject' => 'Pelanggaran keselamatan berat',
                'description' => 'Mengemudi ugal-ugalan yang membahayakan penumpang.',
                'issued_date' => now()->toDateString(),
                'valid_until' => now()->addMonths(6)->toDateString(),
            ])
            ->assertRedirect();

        $sp3 = EmployeeWarning::where('user_id', $this->driver->id)->where('level', 3)->firstOrFail();
        $this->assertStringContainsString('/SP3-NAV/', $sp3->warning_number);
        $this->assertSame(3, $this->driver->fresh()->highestActiveWarning()?->level);

        // 6. Unggah scan bertanda tangan & cabut SP 3 + SP 1 -> kembali bersih
        $this->actingAs($this->admin)
            ->post(route('warnings.upload-signed', $sp3), [
                'signed_document' => UploadedFile::fake()->create('sp3_signed.pdf', 100, 'application/pdf'),
            ])
            ->assertRedirect();

        $this->assertNotNull($sp3->fresh()->signed_document_path);

        $this->actingAs($this->admin)
            ->post(route('warnings.revoke', $sp3), ['revoke_reason' => 'Dibatalkan hasil evaluasi manajemen'])
            ->assertRedirect();
        $this->actingAs($this->admin)
            ->post(route('warnings.revoke', $sp1), ['revoke_reason' => 'Pemutihan disiplin'])
            ->assertRedirect();

        $this->assertNull($this->driver->fresh()->highestActiveWarning());

        // 7. Pimpinan bisa melihat & mencetak SP, tapi ditolak 403 saat mencoba menerbitkan
        $this->actingAs($this->pimpinan)
            ->get(route('warnings.index'))
            ->assertOk()
            ->assertSee($sp3->warning_number);

        $this->actingAs($this->pimpinan)
            ->get(route('warnings.create'))
            ->assertForbidden();
    }
}
