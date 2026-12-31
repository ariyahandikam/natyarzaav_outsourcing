<?php

namespace Tests\Feature;

use App\Models\User;
use App\Modules\Attendance\Models\AttendanceLocation;
use App\Modules\Attendance\Models\AttendanceSchedule;
use App\Modules\Attendance\Models\AttendanceScheduleRule;
use App\Modules\Attendance\Models\AttendanceSession;
use App\Modules\Attendance\Models\AttendanceUserSchedule;
use App\Modules\Core\Models\AppNotification;
use App\Modules\Core\Models\LeaveRequest;
use App\Modules\Core\Models\UserCategory;
use App\Modules\Core\Models\UserDeviceToken;
use Database\Seeders\CoreMasterSeeder;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class NotificationsSystemTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $driver;

    private User $otherDriver;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([RolePermissionSeeder::class, CoreMasterSeeder::class]);
        Storage::fake('local');

        $catKaryawan = UserCategory::where('code', 'karyawan_kantor')->firstOrFail();
        $catSopir = UserCategory::where('code', 'sopir_angkot')->firstOrFail();

        $this->admin = User::create([
            'username' => 'adm_notif',
            'name' => 'Admin Notif',
            'password' => Hash::make('Admin#2026'),
            'user_category_id' => $catKaryawan->id,
            'status' => 'active',
        ]);
        $this->admin->syncRoles(['Admin']);

        $this->driver = User::create([
            'username' => 'drv_notif_1',
            'name' => 'Driver Notif Satu',
            'phone' => '081234567901',
            'password' => Hash::make('Driver#2026'),
            'user_category_id' => $catSopir->id,
            'status' => 'active',
        ]);
        $this->driver->syncRoles(['Pengguna']);

        $this->otherDriver = User::create([
            'username' => 'drv_notif_2',
            'name' => 'Driver Notif Dua',
            'phone' => '081234567902',
            'password' => Hash::make('Driver#2026'),
            'user_category_id' => $catSopir->id,
            'status' => 'active',
        ]);
        $this->otherDriver->syncRoles(['Pengguna']);
    }

    public function test_notifikasi_lonceng_auto_trigger_sp_berita_izin_dan_registrasi_token_fcm(): void
    {
        // 1. Registrasi token FCM dari APK
        $this->actingAs($this->driver)
            ->postJson(route('notifications.device-token.store'), [
                'token' => 'fcm_token_uji_driver_satu_1234567890abcdef',
                'platform' => 'android',
                'app_version' => '1.1.0',
            ])
            ->assertOk()
            ->assertJsonPath('ok', true);

        $this->assertSame(1, UserDeviceToken::where('user_id', $this->driver->id)->count());

        // 2. Admin menerbitkan Berita & Acara -> otomatis kirim notifikasi ke seluruh driver aktif
        $this->actingAs($this->admin)
            ->post(route('announcements.admin.store'), [
                'title' => 'Pengumuman Penting Apel Pagi',
                'category' => 'penting',
                'body' => 'Mohon hadir tepat waktu besok pukul 07:00 WIB.',
                'status' => 'published',
            ])
            ->assertRedirect();

        $this->assertTrue(AppNotification::where('user_id', $this->driver->id)->where('category', 'announcement')->exists());
        $this->assertTrue(AppNotification::where('user_id', $this->otherDriver->id)->where('category', 'announcement')->exists());

        // 3. Admin menyetujui Izin driver -> notifikasi masuk ke driver bersangkutan saja
        $leave = LeaveRequest::create([
            'request_number' => 'IZN-202612-0099',
            'user_id' => $this->driver->id,
            'submitted_by' => $this->driver->id,
            'submitted_via' => 'driver',
            'type' => 'izin',
            'start_date' => now()->toDateString(),
            'end_date' => now()->toDateString(),
            'total_days' => 1,
            'reason' => 'Keperluan keluarga',
            'status' => 'pending',
        ]);

        $this->actingAs($this->admin)
            ->post(route('leaves.admin.approve', $leave))
            ->assertSessionHas('success');

        $leaveNotif = AppNotification::where('user_id', $this->driver->id)->where('category', 'leave')->firstOrFail();
        $this->assertFalse(AppNotification::where('user_id', $this->otherDriver->id)->where('category', 'leave')->exists());

        // 4. Admin menerbitkan SP -> notifikasi masuk ke driver bersangkutan
        $this->actingAs($this->admin)
            ->post(route('warnings.store'), [
                'user_id' => $this->driver->id,
                'level' => 1,
                'issued_date' => now()->toDateString(),
                'valid_until' => now()->addMonths(6)->toDateString(),
                'category' => 'absensi',
                'subject' => 'Terlambat berturut-turut',
                'description' => 'Catatan disiplin berturut-turut',
                'evidence' => UploadedFile::fake()->image('bukti.jpg'),
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertTrue(AppNotification::where('user_id', $this->driver->id)->where('category', 'warning')->exists());

        // 5. Driver melihat badge angka di halaman Notifikasi, membuka 1 -> ditandai read
        $this->actingAs($this->driver)
            ->get(route('notifications.index'))
            ->assertOk()
            ->assertSee('Pengumuman Penting Apel Pagi')
            ->assertSee('Pengajuan Izin Disetujui')
            ->assertSee('Tandai Semua Dibaca (3)');

        $this->actingAs($this->driver)
            ->get(route('notifications.open', $leaveNotif))
            ->assertRedirect(route('leaves.mine.show', $leave));
        $this->assertNotNull($leaveNotif->fresh()->read_at);

        // Driver lain ditolak membuka notifikasi milik driver pertama
        $this->actingAs($this->otherDriver)
            ->get(route('notifications.open', $leaveNotif))
            ->assertForbidden();

        // 6. Tandai semua dibaca
        $this->actingAs($this->driver)
            ->post(route('notifications.read-all'))
            ->assertSessionHas('success');
        $this->assertSame(0, AppNotification::where('user_id', $this->driver->id)->whereNull('read_at')->count());
    }

    public function test_pengingat_jam_masuk_dan_pulang_tanpa_duplikat_dan_lewati_driver_izin(): void
    {
        $tz = config('app.timezone', 'Asia/Jakarta');
        $this->travelTo(now()->timezone($tz)->setTime(5, 50, 0));
        $today = now()->timezone($tz)->toDateString();
        $dayIso = now()->timezone($tz)->dayOfWeekIso;

        $schedule = AttendanceSchedule::create([
            'name' => 'Shift Pagi Uji',
            'type' => 'fixed',
            'is_active' => true,
        ]);

        AttendanceScheduleRule::create([
            'attendance_schedule_id' => $schedule->id,
            'day_of_week' => $dayIso,
            'sequence' => 1,
            'is_working_day' => true,
            'start_time' => '06:00:00',
            'end_time' => '15:00:00',
            'tolerance_minutes' => 15,
        ]);

        foreach ([$this->driver, $this->otherDriver] as $drv) {
            AttendanceUserSchedule::create([
                'attendance_schedule_id' => $schedule->id,
                'user_id' => $drv->id,
                'effective_from' => $today,
                'is_active' => true,
            ]);
        }

        // Driver kedua sedang Izin disetujui hari ini -> tidak boleh dikirimi pengingat
        LeaveRequest::create([
            'request_number' => 'IZN-REM-0001',
            'user_id' => $this->otherDriver->id,
            'submitted_by' => $this->otherDriver->id,
            'submitted_via' => 'driver',
            'type' => 'izin',
            'start_date' => $today,
            'end_date' => $today,
            'total_days' => 1,
            'reason' => 'Izin uji',
            'status' => 'approved',
        ]);

        // Jalankan 2x -> driver 1 dapat tepat 1 pengingat masuk, driver 2 tidak dapat
        $this->artisan('attendance:send-reminders --minutes=15')->assertSuccessful();
        $this->artisan('attendance:send-reminders --minutes=15')->assertSuccessful();

        $this->assertSame(1, AppNotification::where('user_id', $this->driver->id)->where('category', 'attendance')->where('title', 'Pengingat Absen Masuk')->count());
        $this->assertSame(0, AppNotification::where('user_id', $this->otherDriver->id)->where('category', 'attendance')->count());

        // Simulasikan driver 1 sudah absen masuk & sekarang jam 14:50 (10 menit sebelum pulang 15:00)
        $loc = AttendanceLocation::create([
            'name' => 'Pool Uji Reminder',
            'latitude' => -6.9175,
            'longitude' => 107.6191,
            'radius_meters' => 100,
            'is_active' => true,
        ]);

        AttendanceSession::create([
            'user_id' => $this->driver->id,
            'work_date' => $today,
            'session_no' => 1,
            'check_in_at' => now()->timezone($tz)->setTime(6, 0, 0),
            'check_in_location_id' => $loc->id,
            'status' => 'open',
            'validation_status' => 'valid',
        ]);

        $this->travelTo(now()->timezone($tz)->setTime(14, 50, 0));
        $this->artisan('attendance:send-reminders --minutes=15')->assertSuccessful();
        $this->artisan('attendance:send-reminders --minutes=15')->assertSuccessful();

        $this->assertSame(1, AppNotification::where('user_id', $this->driver->id)->where('category', 'attendance')->where('title', 'Pengingat Absen Pulang')->count());
    }
}
