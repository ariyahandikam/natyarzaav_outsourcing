<?php

namespace Tests\Feature;

use App\Models\User;
use App\Modules\Attendance\Models\AttendanceLocation;
use App\Modules\Attendance\Models\AttendanceLocationUser;
use App\Modules\Attendance\Models\AttendanceSchedule;
use App\Modules\Attendance\Models\AttendanceUserSchedule;
use App\Modules\Attendance\Services\LocationAssignmentService;
use App\Modules\Attendance\Services\ScheduleAssignmentService;
use App\Modules\Core\Models\UserCategory;
use Database\Seeders\CoreMasterSeeder;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class LocationAndScheduleAssignmentTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([RolePermissionSeeder::class, CoreMasterSeeder::class]);
    }

    public function test_penugasan_lokasi_mencegah_overlap_dan_menjaga_riwayat(): void
    {
        $catSopir = UserCategory::where('code', 'sopir_angkot')->firstOrFail();
        $catKaryawan = UserCategory::where('code', 'karyawan_kantor')->firstOrFail();

        $admin = User::create([
            'username' => 'adm_loc',
            'name' => 'Admin Loc',
            'password' => Hash::make('Admin#2026'),
            'user_category_id' => $catKaryawan->id,
            'status' => 'active',
        ]);
        $admin->syncRoles(['Admin']);

        $driver = User::create([
            'username' => 'drv_loc',
            'name' => 'Sopir Loc',
            'password' => Hash::make('Sopir#2026'),
            'user_category_id' => $catSopir->id,
            'status' => 'active',
        ]);

        $loc = AttendanceLocation::create([
            'name' => 'Titik Uji A',
            'latitude' => -6.9175000,
            'longitude' => 107.6191000,
            'radius_meters' => 100,
            'is_active' => true,
        ]);

        $svc = app(LocationAssignmentService::class);

        $first = $svc->assign($driver, $loc, '2026-01-01', null, true, $admin->id);
        $this->assertNull($first->effective_until);

        // Tumpang tindih tanpa closeExistingOpen harus gagal
        $this->expectException(ValidationException::class);
        try {
            $svc->assign($driver, $loc, '2026-02-01', null, false, $admin->id, null, false);
        } finally {
            // Dengan akhiri otomatis, riwayat lama tetap tersimpan dengan effective_until = 2026-01-31
            $second = $svc->assign($driver, $loc, '2026-02-01', null, true, $admin->id, 'Perpanjangan', true);
            $first->refresh();
            $this->assertSame('2026-01-31', $first->effective_until->toDateString());
            $this->assertNull($second->effective_until);
            $this->assertSame(2, AttendanceLocationUser::where('user_id', $driver->id)->count());
        }
    }

    public function test_jadwal_kerja_dapat_toggle_status_dan_hapus_aman(): void
    {
        $catSopir = UserCategory::where('code', 'sopir_angkot')->firstOrFail();
        $catKaryawan = UserCategory::where('code', 'karyawan_kantor')->firstOrFail();

        $admin = User::create([
            'username' => 'adm_sched',
            'name' => 'Admin Jadwal',
            'password' => Hash::make('Admin#2026'),
            'user_category_id' => $catKaryawan->id,
            'status' => 'active',
            'must_change_password' => false,
        ]);
        $admin->syncRoles(['Admin']);

        $driver = User::create([
            'username' => 'drv_sched',
            'name' => 'Sopir Jadwal',
            'password' => Hash::make('Sopir#2026'),
            'user_category_id' => $catSopir->id,
            'status' => 'active',
        ]);

        $schedule = AttendanceSchedule::create([
            'name' => 'Shift Uji Hapus',
            'type' => 'fixed',
            'late_tolerance_minutes' => 15,
            'checkin_open_before_minutes' => 60,
            'max_sessions_per_day' => 1,
            'is_active' => true,
        ]);

        // 1. Halaman daftar jadwal menampilkan tombol Edit, Nonaktifkan, dan Hapus
        $this->actingAs($admin)
            ->get(route('attendance.schedules.index'))
            ->assertOk()
            ->assertSee('Shift Uji Hapus')
            ->assertSee('Nonaktifkan')
            ->assertSee('Hapus');

        // 2. Toggle status nonaktif & aktif kembali
        $this->actingAs($admin)
            ->patch(route('attendance.schedules.toggle-status', $schedule))
            ->assertRedirect()
            ->assertSessionHas('success');
        $this->assertFalse($schedule->fresh()->is_active);

        $this->actingAs($admin)
            ->patch(route('attendance.schedules.toggle-status', $schedule))
            ->assertRedirect()
            ->assertSessionHas('success');
        $this->assertTrue($schedule->fresh()->is_active);

        // 2. Tidak boleh dihapus selama ada penugasan aktif
        $svc = app(ScheduleAssignmentService::class);
        $assignment = $svc->assign(
            user: $driver,
            schedule: $schedule,
            effectiveFrom: now()->subDays(5)->toDateString(),
            effectiveUntil: null,
            assignedBy: $admin->id
        );

        $this->actingAs($admin)
            ->delete(route('attendance.schedules.destroy', $schedule))
            ->assertRedirect()
            ->assertSessionHas('error');
        $this->assertNotSoftDeleted('attendance_schedules', ['id' => $schedule->id]);

        // 3. Masih ditolak jika tanggal berakhir masih di masa depan
        $svc->endAssignment($assignment, now()->addDays(2)->toDateString(), $admin->id);

        $this->actingAs($admin)
            ->delete(route('attendance.schedules.destroy', $schedule))
            ->assertRedirect()
            ->assertSessionHas('error');
        $this->assertNotSoftDeleted('attendance_schedules', ['id' => $schedule->id]);

        // 4. Akhiri penugasan per hari ini (default tombol Akhiri) -> sekarang boleh dihapus (soft delete) dan riwayat tetap terbaca
        $svc->endAssignment($assignment, now()->toDateString(), $admin->id);

        $this->actingAs($admin)
            ->delete(route('attendance.schedules.destroy', $schedule))
            ->assertRedirect(route('attendance.schedules.index'))
            ->assertSessionHas('success');

        $this->assertSoftDeleted('attendance_schedules', ['id' => $schedule->id]);
        $this->assertFalse(AttendanceSchedule::withTrashed()->findOrFail($schedule->id)->is_active);

        // Riwayat penugasan tetap bisa menampilkan nama jadwal meski sudah soft-deleted
        $history = AttendanceUserSchedule::with('schedule')->findOrFail($assignment->id);
        $this->assertSame('Shift Uji Hapus', $history->schedule?->name);
        $this->assertTrue($history->schedule?->trashed());

        $this->actingAs($admin)
            ->get(route('attendance.schedule-assignments.index', ['scope' => 'all']))
            ->assertOk()
            ->assertSee('Shift Uji Hapus')
            ->assertSee('Dihapus');
    }

    public function test_penugasan_jadwal_otomatis_memotong_atau_mengganti_jadwal_hari_ini(): void
    {
        $catSopir = UserCategory::where('code', 'sopir_angkot')->firstOrFail();
        $catKaryawan = UserCategory::where('code', 'karyawan_kantor')->firstOrFail();

        $admin = User::create([
            'username' => 'adm_sched_ov',
            'name' => 'Admin Overlap',
            'password' => Hash::make('Admin#2026'),
            'user_category_id' => $catKaryawan->id,
            'status' => 'active',
            'must_change_password' => false,
        ]);
        $admin->syncRoles(['Admin']);

        $driverA = User::create([
            'username' => 'drv_trim',
            'name' => 'Sopir Trim',
            'password' => Hash::make('Sopir#2026'),
            'user_category_id' => $catSopir->id,
            'status' => 'active',
        ]);

        $driverB = User::create([
            'username' => 'drv_same_day',
            'name' => 'Sopir Hari Sama',
            'password' => Hash::make('Sopir#2026'),
            'user_category_id' => $catSopir->id,
            'status' => 'active',
        ]);

        $schedOld = AttendanceSchedule::create([
            'name' => 'Jadwal Lama',
            'type' => 'fixed',
            'late_tolerance_minutes' => 15,
            'checkin_open_before_minutes' => 60,
            'max_sessions_per_day' => 1,
            'is_active' => true,
        ]);

        $schedNew = AttendanceSchedule::create([
            'name' => 'Jadwal Baru',
            'type' => 'flexible',
            'late_tolerance_minutes' => 30,
            'checkin_open_before_minutes' => 60,
            'max_sessions_per_day' => 1,
            'is_active' => true,
        ]);

        $svc = app(ScheduleAssignmentService::class);
        $today = now()->toDateString();
        $yesterday = now()->subDay()->toDateString();

        // Driver A: jadwal lama 10 hari lalu s/d hari ini (persis kasus sudah klik Akhiri hari ini)
        $oldA = $svc->assign($driverA, $schedOld, now()->subDays(10)->toDateString(), $today, $admin->id);

        // Driver B: jadwal lama dimulai hari ini s/d hari ini (persis kasus Dom)
        $oldB = $svc->assign($driverB, $schedOld, $today, $today, $admin->id);

        // Jika close_existing_open = 0 (centang dimatikan), tetap ditolak
        $this->actingAs($admin)
            ->post(route('attendance.schedule-assignments.store'), [
                'attendance_schedule_id' => $schedNew->id,
                'user_ids' => [$driverA->id],
                'effective_from' => $today,
                'close_existing_open' => '0',
            ])
            ->assertSessionHasErrors('effective_from');

        // Dengan close_existing_open = 1, kedua driver langsung bisa pindah ke Jadwal Baru mulai hari ini
        $this->actingAs($admin)
            ->post(route('attendance.schedule-assignments.store'), [
                'attendance_schedule_id' => $schedNew->id,
                'user_ids' => [$driverA->id, $driverB->id],
                'effective_from' => $today,
                'close_existing_open' => '1',
                'notes' => 'Pindah shift hari ini',
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        // Driver A: jadwal lama mundur ke kemarin, jadwal baru dibuat mulai hari ini
        $oldA->refresh();
        $this->assertSame($yesterday, $oldA->effective_until->toDateString());
        $this->assertSame(2, AttendanceUserSchedule::where('user_id', $driverA->id)->count());
        $activeA = AttendanceUserSchedule::where('user_id', $driverA->id)->activeOn($today)->firstOrFail();
        $this->assertSame($schedNew->id, $activeA->attendance_schedule_id);
        $this->assertNull($activeA->effective_until);

        // Driver B: penugasan di tanggal yang sama diganti in-place ke jadwal baru
        $oldB->refresh();
        $this->assertSame(1, AttendanceUserSchedule::where('user_id', $driverB->id)->count());
        $this->assertSame($schedNew->id, $oldB->attendance_schedule_id);
        $this->assertNull($oldB->effective_until);

        // Jadwal masa depan (effective_from > tanggal mulai baru) tetap ditolak agar tidak tertimpa diam-diam
        $futureDriver = User::create([
            'username' => 'drv_future',
            'name' => 'Sopir Masa Depan',
            'password' => Hash::make('Sopir#2026'),
            'user_category_id' => $catSopir->id,
            'status' => 'active',
        ]);
        $svc->assign($futureDriver, $schedOld, now()->addDays(3)->toDateString(), null, $admin->id);

        $this->actingAs($admin)
            ->post(route('attendance.schedule-assignments.store'), [
                'attendance_schedule_id' => $schedNew->id,
                'user_ids' => [$futureDriver->id],
                'effective_from' => $today,
                'close_existing_open' => '1',
            ])
            ->assertSessionHasErrors('effective_from');
    }
}
