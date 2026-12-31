<?php

namespace Tests\Feature;

use App\Models\User;
use App\Modules\Attendance\Services\AttendanceService;
use App\Modules\Core\Controllers\RoleController;
use App\Modules\Core\Models\LeaveRequest;
use App\Modules\Core\Models\Setting;
use App\Modules\Core\Models\UserCategory;
use App\Support\SettingsRepository;
use Database\Seeders\CoreMasterSeeder;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class LeaveRequestTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $driver;

    private User $otherDriver;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([RolePermissionSeeder::class, CoreMasterSeeder::class]);
        SettingsRepository::clearCache();
        Storage::fake('local');

        $catKaryawan = UserCategory::where('code', 'karyawan_kantor')->firstOrFail();
        $catSopir = UserCategory::where('code', 'sopir_angkot')->firstOrFail();

        $this->admin = User::create([
            'username' => 'adm_izin',
            'name' => 'Admin Izin',
            'password' => Hash::make('Admin#2026'),
            'user_category_id' => $catKaryawan->id,
            'status' => 'active',
        ]);
        $this->admin->syncRoles(['Admin']);

        $this->driver = User::create([
            'username' => 'drv_izin_1',
            'name' => 'Driver Izin Satu',
            'phone' => '081234567811',
            'password' => Hash::make('Driver#2026'),
            'user_category_id' => $catSopir->id,
            'status' => 'active',
        ]);
        $this->driver->syncRoles(['Pengguna']);

        $this->otherDriver = User::create([
            'username' => 'drv_izin_2',
            'name' => 'Driver Izin Dua',
            'phone' => '081234567822',
            'password' => Hash::make('Driver#2026'),
            'user_category_id' => $catSopir->id,
            'status' => 'active',
        ]);
        $this->otherDriver->syncRoles(['Pengguna']);
    }

    protected function tearDown(): void
    {
        SettingsRepository::clearCache();
        parent::tearDown();
    }

    public function test_alur_lengkap_izin_sakit_cuti_kuota_bulanan_kunci_absensi_monitoring_dan_rbac(): void
    {
        // Kunci tanggal di awal bulan agar ketiga pengajuan berada pada bulan kalender yang sama
        $this->travelTo(now()->startOfMonth()->addDays(2)->setTime(9, 0));

        // 0. Pastikan modul terdaftar di RoleController::moduleCatalog()
        $this->assertArrayHasKey('leaves', RoleController::moduleCatalog());
        $this->assertSame(2, LeaveRequest::monthlyQuota());

        // 1. Driver tidak bisa akses halaman admin & bottom nav menampilkan menu Izin
        $this->actingAs($this->driver)
            ->get(route('leaves.admin.index'))
            ->assertForbidden();

        $this->actingAs($this->driver)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('<span>Izin</span>', false);

        // 2. Pengajuan tanpa bukti lampiran ditolak (wajib bukti!)
        $this->actingAs($this->driver)
            ->post(route('leaves.mine.store'), [
                'type' => 'izin',
                'start_date' => now()->toDateString(),
                'end_date' => now()->toDateString(),
                'reason' => 'Ada keperluan keluarga mendadak',
            ])
            ->assertSessionHasErrors(['attachment']);

        // 3. Pengajuan pertama (Izin hari ini) dengan bukti valid -> status pending
        $proof1 = UploadedFile::fake()->image('bukti1.jpg', 400, 300);
        $this->actingAs($this->driver)
            ->post(route('leaves.mine.store'), [
                'type' => 'izin',
                'start_date' => now()->toDateString(),
                'end_date' => now()->toDateString(),
                'reason' => 'Keperluan keluarga mendadak',
                'attachment' => $proof1,
            ])
            ->assertRedirect();

        $lv1 = LeaveRequest::where('user_id', $this->driver->id)->firstOrFail();
        $this->assertSame('pending', $lv1->status);
        $this->assertSame(1, $lv1->total_days);

        // 4. Tanggal bentrok ditolak
        $this->actingAs($this->driver)
            ->post(route('leaves.mine.store'), [
                'type' => 'sakit',
                'start_date' => now()->toDateString(),
                'end_date' => now()->addDay()->toDateString(),
                'reason' => 'Demam tinggi',
                'attachment' => UploadedFile::fake()->createWithContent('surat-dokter.pdf', "%PDF-1.4\n1 0 obj<<>>endobj\n%%EOF\n"),
            ])
            ->assertSessionHasErrors(['start_date']);

        // 5. Driver lain tidak boleh membuka detail pengajuan milik driver pertama
        $this->actingAs($this->otherDriver)
            ->get(route('leaves.mine.show', $lv1))
            ->assertForbidden();

        // 6. Pengajuan kedua (Sakit 2 hari) -> terpakai 2/2 kuota bulan ini
        $nextDate = now()->addDays(3)->toDateString();
        $nextEnd = now()->addDays(4)->toDateString();
        $this->actingAs($this->driver)
            ->post(route('leaves.mine.store'), [
                'type' => 'sakit',
                'start_date' => $nextDate,
                'end_date' => $nextEnd,
                'reason' => 'Flu dan demam berat',
                'attachment' => UploadedFile::fake()->createWithContent('surat-dokter.pdf', "%PDF-1.4\n1 0 obj<<>>endobj\n%%EOF\n"),
            ])
            ->assertRedirect();

        // 7. Pengajuan ketiga di bulan yang sama -> ditolak karena kuota 2x/bulan habis
        $thirdDate = now()->addDays(6)->toDateString();
        $this->actingAs($this->driver)
            ->post(route('leaves.mine.store'), [
                'type' => 'cuti',
                'start_date' => $thirdDate,
                'end_date' => $thirdDate,
                'reason' => 'Istirahat tambahan',
                'attachment' => UploadedFile::fake()->image('bukti3.jpg', 300, 300),
            ])
            ->assertSessionHasErrors(['start_date']);

        // 8. Admin menyetujui lv1 -> absensi driver otomatis terkunci (on_leave) & masuk grup Izin di Monitoring
        $this->actingAs($this->admin)
            ->post(route('leaves.admin.approve', $lv1), [
                'decision_note' => 'Disetujui oleh admin.',
            ])
            ->assertSessionHas('success');

        $statusInfo = app(AttendanceService::class)->determineStatus($this->driver->fresh());
        $this->assertSame('on_leave', $statusInfo['action']);

        $this->actingAs($this->admin)
            ->get(route('attendance.monitoring.index', ['date' => now()->toDateString()]))
            ->assertOk()
            ->assertSee('Izin / Sakit / Cuti Disetujui')
            ->assertSee('Driver Izin Satu');

        // Lampiran bisa diakses Admin & pemilik
        $this->actingAs($this->admin)->get(route('leaves.admin.attachment', $lv1))->assertOk();
        $this->actingAs($this->driver)->get(route('leaves.admin.attachment', $lv1))->assertOk();

        // 9. Export Excel (.xlsx) berjalan normal
        $exportResp = $this->actingAs($this->admin)
            ->get(route('leaves.admin.export', ['month' => now()->format('Y-m')]))
            ->assertOk();
        $this->assertStringContainsString('spreadsheetml.sheet', (string) $exportResp->headers->get('Content-Type'));

        // 10. Admin membatalkan (revoke) lv1 -> absensi terbuka lagi & kuota kembali (1/2)
        $this->actingAs($this->admin)
            ->post(route('leaves.admin.revoke', $lv1), [
                'decision_note' => 'Driver jadi masuk kerja.',
            ])
            ->assertSessionHas('success');

        $lv1->refresh();
        $this->assertSame('cancelled', $lv1->status);
        $this->assertSame(1, LeaveRequest::usedQuotaForMonth($this->driver->id, (int) now()->year, (int) now()->month));
        $statusAfterRevoke = app(AttendanceService::class)->determineStatus($this->driver->fresh());
        $this->assertNotSame('on_leave', $statusAfterRevoke['action']);

        // 11. Admin ubah kuota di Pengaturan Sistem ke 3x/bulan -> langsung terbaca & upload via kamera base64 berhasil
        Setting::where('key', 'leave_monthly_quota')->update(['value' => '3']);
        SettingsRepository::clearCache();
        $this->assertSame(3, LeaveRequest::monthlyQuota());

        $fakeJpegBytes = str_repeat('J', 256);
        $camDate = now()->addDays(10)->toDateString();
        $this->actingAs($this->driver)
            ->post(route('leaves.mine.store'), [
                'type' => 'izin',
                'start_date' => $camDate,
                'end_date' => $camDate,
                'reason' => 'Uji unggah foto langsung dari kamera WebView',
                'attachment_base64' => 'data:image/jpeg;base64,'.base64_encode($fakeJpegBytes),
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $camLeave = LeaveRequest::where('reason', 'Uji unggah foto langsung dari kamera WebView')->firstOrFail();
        $this->assertNotNull($camLeave->attachment_path);
        $this->actingAs($this->driver)->get(route('leaves.admin.attachment', $camLeave))->assertOk();

        // 12. Pengajuan yang dibuat bulan ini untuk tanggal izin bulan depan tetap muncul di filter bulan pengajuan
        $nextMonthStart = now()->addMonth()->startOfMonth()->toDateString();
        $crossMonth = LeaveRequest::create([
            'request_number' => LeaveRequest::generateNumber(now()->addMonth()),
            'user_id' => $this->otherDriver->id,
            'submitted_by' => $this->otherDriver->id,
            'submitted_via' => 'driver',
            'type' => 'cuti',
            'start_date' => $nextMonthStart,
            'end_date' => $nextMonthStart,
            'total_days' => 1,
            'reason' => 'Pengajuan awal untuk bulan depan',
            'status' => 'pending',
        ]);

        $this->actingAs($this->admin)
            ->get(route('leaves.admin.index', ['month' => now()->format('Y-m')]))
            ->assertOk()
            ->assertSee('Tgl Pengajuan')
            ->assertSee('Tgl Izin &amp; Durasi', false)
            ->assertSee('Pengajuan awal untuk bulan depan');

        $this->actingAs($this->admin)
            ->get(route('leaves.admin.show', $crossMonth))
            ->assertOk()
            ->assertSee('Tgl Pengajuan Dibuat');

        // 13. Di halaman driver /izin-cuti tampil badge info kuota bulan depan saat ada pengajuan untuk bulan depan
        $this->actingAs($this->otherDriver)
            ->get(route('leaves.mine'))
            ->assertOk()
            ->assertSee(now()->addMonthNoOverflow()->copy()->locale('id')->translatedFormat('F Y'))
            ->assertSee('terpakai 1');
    }
}
