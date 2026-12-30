<?php

namespace Tests\Feature;

use App\Models\User;
use App\Modules\Core\Models\TrainingSession;
use App\Modules\Core\Models\UserCategory;
use Database\Seeders\CoreMasterSeeder;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TrainingBimtekTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $pimpinan;

    private User $driverRajin;

    private User $driverBolos;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolePermissionSeeder::class);
        $this->seed(CoreMasterSeeder::class);

        $driverCat = UserCategory::where('code', 'sopir_angkot')->firstOrFail();
        $staffCat = UserCategory::where('code', 'karyawan_kantor')->firstOrFail();

        $this->admin = User::create([
            'username' => 'admin_bimtek_test',
            'name' => 'Admin Bimtek',
            'email' => 'admin-bimtek@test.local',
            'password' => bcrypt('password123'),
            'user_category_id' => $staffCat->id,
            'status' => 'active',
            'must_change_password' => false,
        ]);
        $this->admin->assignRole('Admin');

        $this->pimpinan = User::create([
            'username' => 'pimpinan_bimtek_test',
            'name' => 'Pimpinan Bimtek',
            'email' => 'pimpinan-bimtek@test.local',
            'password' => bcrypt('password123'),
            'user_category_id' => $staffCat->id,
            'status' => 'active',
            'must_change_password' => false,
        ]);
        $this->pimpinan->assignRole('Pimpinan');

        $this->driverRajin = User::create([
            'username' => 'driver_rajin',
            'identity_number' => 'NTZ-DRV-701',
            'name' => 'Asep Rajin',
            'phone' => '081277770001',
            'password' => bcrypt('password123'),
            'user_category_id' => $driverCat->id,
            'status' => 'active',
            'must_change_password' => false,
        ]);
        $this->driverRajin->assignRole('Pengguna');

        $this->driverBolos = User::create([
            'username' => 'driver_bolos',
            'identity_number' => 'NTZ-DRV-702',
            'name' => 'Ujang Jarang',
            'phone' => '081277770002',
            'password' => bcrypt('password123'),
            'user_category_id' => $driverCat->id,
            'status' => 'active',
            'must_change_password' => false,
        ]);
        $this->driverBolos->assignRole('Pengguna');
    }

    public function test_siklus_bimtek_absen_mandiri_kode_checklist_admin_cetak_dan_rekap_siapa_selalu_ikut(): void
    {
        // 1. Admin buat kegiatan 1 (langsung dibuka absensi) untuk semua driver aktif
        $this->actingAs($this->admin)
            ->post(route('trainings.store'), [
                'title' => 'Bimtek Keselamatan Berkendara',
                'category' => 'bimtek',
                'session_date' => now()->toDateString(),
                'start_time' => '09:00',
                'end_time' => '11:00',
                'location' => 'Aula Kantor PT Natyarzaav',
                'instructor' => 'Tim Operasional',
                'target_scope' => 'all_drivers',
                'open_now' => '1',
            ])
            ->assertRedirect();

        $s1 = TrainingSession::firstOrFail();
        $this->assertSame('ongoing', $s1->status);
        $this->assertSame(2, $s1->attendances()->count()); // Hanya 2 driver, bukan Admin/Pimpinan

        // 1b. Endpoint JSON kode dinamis mengembalikan QR + kode aktif saat ini
        $dynamicCode = $s1->currentDynamicCode();
        $this->actingAs($this->admin)
            ->getJson(route('trainings.dynamic-code', $s1))
            ->assertOk()
            ->assertJsonPath('open', true)
            ->assertJsonPath('code', $dynamicCode)
            ->assertJsonPath('period_seconds', 60);

        // 1c. Kode lama dari 3 slot sebelumnya (~3 menit lalu) ditolak karena kedaluwarsa
        $expiredCode = $s1->dynamicCodeForSlot($s1->currentDynamicSlot() - 3);
        $this->actingAs($this->driverRajin)
            ->post(route('trainings.self-checkin'), [
                'checkin_code' => $expiredCode,
            ])
            ->assertSessionHasErrors('checkin_code');

        // 1d. Kode dari 1 slot sebelumnya (grace window) masih diterima dengan aman
        $prevSlotCode = $s1->dynamicCodeForSlot($s1->currentDynamicSlot() - 1);
        $this->assertTrue($s1->matchesDynamicCode($prevSlotCode));

        // 2. Driver Rajin absen mandiri lewat HP pakai kode dinamis 6 digit saat ini
        $this->actingAs($this->driverRajin)
            ->post(route('trainings.self-checkin'), [
                'checkin_code' => $dynamicCode,
            ])
            ->assertRedirect(route('trainings.mine'));

        $this->assertDatabaseHas('training_attendances', [
            'training_session_id' => $s1->id,
            'user_id' => $this->driverRajin->id,
            'status' => 'present',
            'attendance_method' => 'self_code',
        ]);

        // 3. Admin selesaikan kegiatan 1 -> Driver Bolos otomatis tercatat Tidak Hadir
        $this->actingAs($this->admin)
            ->patch(route('trainings.update-status', $s1), [
                'status' => 'completed',
                'mark_unmarked_absent' => '1',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('training_attendances', [
            'training_session_id' => $s1->id,
            'user_id' => $this->driverBolos->id,
            'status' => 'absent',
        ]);

        // 4. Admin buat kegiatan 2 & klik Tandai Semua Hadir
        $this->actingAs($this->admin)
            ->post(route('trainings.store'), [
                'title' => 'Deteksi Dini & Pembinaan Pramudi',
                'category' => 'keselamatan',
                'session_date' => now()->toDateString(),
                'location' => 'Terminal Bandung',
                'target_scope' => 'all_drivers',
            ])
            ->assertRedirect();

        $s2 = TrainingSession::orderByDesc('id')->firstOrFail();
        $this->actingAs($this->admin)
            ->post(route('trainings.mark-all-present', $s2))
            ->assertRedirect();

        // 5. Rekap "Selalu Ikut (100%)" hanya menampilkan Asep Rajin (2/2 = 100%)
        $this->actingAs($this->admin)
            ->get(route('trainings.recap', ['predicate' => 'always']))
            ->assertOk()
            ->assertSee('Asep Rajin')
            ->assertSee('Selalu Ikut (100%)')
            ->assertDontSee('Ujang Jarang');

        // Rekap "Perlu Pembinaan (<75%)" menampilkan Ujang Jarang (1/2 = 50%)
        $this->actingAs($this->admin)
            ->get(route('trainings.recap', ['predicate' => 'needs_attention']))
            ->assertOk()
            ->assertSee('Ujang Jarang')
            ->assertSee('50%')
            ->assertDontSee('Asep Rajin');

        // 6. Cetak Daftar Hadir A4 berhasil
        $this->actingAs($this->admin)
            ->get(route('trainings.print', $s1))
            ->assertOk()
            ->assertSee('DAFTAR HADIR')
            ->assertSee('Bimtek Keselamatan Berkendara')
            ->assertSee('Asep Rajin');

        // 7. Pimpinan bisa melihat & export Excel (.xlsx) rekap, tapi 403 saat mencoba buat kegiatan
        $xlsx = $this->actingAs($this->pimpinan)
            ->get(route('trainings.recap.export', ['predicate' => 'always']));

        $xlsx->assertOk()
            ->assertHeader('content-type', \App\Support\ExcelExporter::XLSX_MIME);
        $content = \App\Support\ExcelExporter::extractSheetXml($xlsx->getContent());
        $this->assertStringContainsString('Asep Rajin', $content);
        $this->assertStringContainsString('Selalu Ikut (100%)', $content);
        $this->assertStringNotContainsString('Ujang Jarang', $content);

        $this->actingAs($this->pimpinan)
            ->get(route('trainings.create'))
            ->assertForbidden();
    }
}
