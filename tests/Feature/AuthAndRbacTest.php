<?php

namespace Tests\Feature;

use App\Models\User;
use App\Modules\Core\Models\UserCategory;
use Database\Seeders\CoreMasterSeeder;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AuthAndRbacTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([RolePermissionSeeder::class, CoreMasterSeeder::class]);
    }

    private function makeUser(array $overrides = [], string $role = 'Pengguna', string $categoryCode = 'sopir_angkot'): User
    {
        $cat = UserCategory::where('code', $categoryCode)->firstOrFail();

        $user = User::create(array_merge([
            'username' => 'user_'.uniqid(),
            'identity_number' => 'ID-'.uniqid(),
            'name' => 'Pengguna Uji',
            'phone' => '081234567890',
            'password' => Hash::make('Rahasia#2026'),
            'user_category_id' => $cat->id,
            'status' => 'active',
            'must_change_password' => false,
        ], $overrides));

        $user->syncRoles([$role]);

        return $user;
    }

    public function test_login_dengan_username_dan_nomor_identitas_berhasil(): void
    {
        $user = $this->makeUser([
            'username' => 'sopir_uji',
            'identity_number' => 'KBT-2026-009',
        ]);

        // Login pakai username
        $resp = $this->post('/login', [
            'login' => 'sopir_uji',
            'password' => 'Rahasia#2026',
        ]);
        $resp->assertRedirect('/dashboard');
        $this->assertAuthenticatedAs($user);

        $this->post('/logout');
        $this->assertGuest();

        // Login pakai nomor identitas
        $resp2 = $this->post('/login', [
            'login' => 'KBT-2026-009',
            'password' => 'Rahasia#2026',
        ]);
        $resp2->assertRedirect('/dashboard');
        $this->assertAuthenticatedAs($user);
    }

    public function test_akun_nonaktif_tidak_dapat_login(): void
    {
        $this->makeUser([
            'username' => 'sopir_nonaktif',
            'status' => 'inactive',
        ]);

        $resp = $this->post('/login', [
            'login' => 'sopir_nonaktif',
            'password' => 'Rahasia#2026',
        ]);

        $resp->assertSessionHasErrors('login');
        $this->assertGuest();
    }

    public function test_akun_password_sementara_wajib_ganti_password_dan_expired_ditolak(): void
    {
        $tempUser = $this->makeUser([
            'username' => 'sopir_temp',
            'must_change_password' => true,
            'temp_password_expires_at' => now()->addHours(12),
        ]);

        $this->actingAs($tempUser)
            ->get('/dashboard')
            ->assertRedirect(route('password.change'));

        // Pengguna boleh memilih tetap memakai password sementara saat login pertama
        $this->actingAs($tempUser)
            ->post(route('password.change.keep'))
            ->assertRedirect(route('dashboard'));

        $tempUser->refresh();
        $this->assertFalse($tempUser->must_change_password);
        $this->assertNull($tempUser->temp_password_expires_at);
        $this->actingAs($tempUser)->get('/dashboard')->assertOk();

        $expiredUser = $this->makeUser([
            'username' => 'sopir_expired',
            'must_change_password' => true,
            'temp_password_expires_at' => now()->subMinute(),
        ]);

        $this->post('/logout');
        $resp = $this->post('/login', [
            'login' => $expiredUser->username,
            'password' => 'Rahasia#2026',
        ]);
        $resp->assertSessionHasErrors('login');
        $this->assertGuest();
    }

    public function test_hak_akses_role_pimpinan_dan_pengguna_diperiksa_di_backend(): void
    {
        $pimpinan = $this->makeUser(['username' => 'pimpinan_uji'], 'Pimpinan', 'pengurus_koperasi');
        $pengguna = $this->makeUser(['username' => 'pengguna_uji'], 'Pengguna', 'sopir_angkot');

        // Pimpinan boleh baca monitoring & laporan, tidak boleh kelola user/lokasi/role
        $this->actingAs($pimpinan)->get(route('attendance.monitoring.index'))->assertOk();
        $this->actingAs($pimpinan)->get(route('attendance.reports.index'))->assertOk();
        $this->actingAs($pimpinan)->get(route('users.index'))->assertForbidden();
        $this->actingAs($pimpinan)->get(route('attendance.locations.index'))->assertForbidden();
        $this->actingAs($pimpinan)->get(route('roles.index'))->assertForbidden();

        // Pengguna tidak boleh masuk halaman admin
        $this->actingAs($pengguna)->get(route('users.index'))->assertForbidden();
        $this->actingAs($pengguna)->get(route('drivers.index'))->assertForbidden();
        $this->actingAs($pengguna)->get(route('roles.index'))->assertForbidden();
        $this->actingAs($pengguna)->get(route('audit-logs.index'))->assertForbidden();
        $this->actingAs($pengguna)->get(route('attendance.clock.index'))->assertOk();
    }

    public function test_super_admin_dapat_mengatur_hak_akses_role_per_modul(): void
    {
        $superAdmin = $this->makeUser(['username' => 'sa_uji'], 'Super Admin', 'karyawan_kantor');
        $pimpinan = $this->makeUser(['username' => 'pimpinan_mod'], 'Pimpinan', 'pengurus_koperasi');
        $pimpinanRole = \Spatie\Permission\Models\Role::findByName('Pimpinan', 'web');
        $superAdminRole = \Spatie\Permission\Models\Role::findByName('Super Admin', 'web');

        $this->actingAs($superAdmin)
            ->get(route('roles.index', ['role' => 'Pimpinan']))
            ->assertOk()
            ->assertSee('Hak Akses Role')
            ->assertSee('Manajemen Driver')
            ->assertSee('Recruitment Driver');

        // Aktifkan modul Manajemen Driver & ubah Recruitment ke mode Kelola, matikan Monitoring & Laporan
        $this->actingAs($superAdmin)
            ->put(route('roles.update', $pimpinanRole), [
                'modules' => [
                    'dashboard' => 'view',
                    'drivers' => 'on',
                    'users' => 'off',
                    'recruitment' => 'manage',
                    'contracts_certificates' => 'view',
                    'locations' => 'off',
                    'schedules' => 'off',
                    'attendance_self' => 'off',
                    'attendance_monitoring' => 'off',
                    'attendance_review_face' => 'off',
                    'system_settings' => 'off',
                ],
            ])
            ->assertRedirect(route('roles.index', ['role' => 'Pimpinan']));

        $pimpinanRole->refresh();
        $this->assertTrue($pimpinanRole->hasPermissionTo('drivers.manage'));
        $this->assertTrue($pimpinanRole->hasPermissionTo('recruitment.manage'));
        $this->assertTrue($pimpinanRole->hasPermissionTo('contracts.view'));
        $this->assertFalse($pimpinanRole->hasPermissionTo('contracts.manage'));
        $this->assertFalse($pimpinanRole->hasPermissionTo('attendance.monitor'));
        $this->assertFalse($pimpinanRole->hasPermissionTo('roles.manage'));

        // Efek langsung pada akses route Pimpinan
        $this->actingAs($pimpinan->fresh())->get(route('drivers.index'))->assertOk();
        $this->actingAs($pimpinan->fresh())->get(route('attendance.monitoring.index'))->assertForbidden();

        // Super Admin role tidak dapat diubah
        $this->actingAs($superAdmin)
            ->put(route('roles.update', $superAdminRole), ['modules' => []])
            ->assertRedirect(route('roles.index', ['role' => 'Super Admin']))
            ->assertSessionHas('warning');
    }
}
