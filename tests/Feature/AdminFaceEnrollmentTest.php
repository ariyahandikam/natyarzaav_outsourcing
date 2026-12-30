<?php

namespace Tests\Feature;

use App\Models\User;
use App\Modules\Attendance\Models\AttendanceFaceProfile;
use App\Modules\Attendance\Models\BiometricConsent;
use App\Modules\Attendance\Services\FaceServiceClient;
use App\Modules\Core\Models\UserCategory;
use Database\Seeders\CoreMasterSeeder;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Mockery;
use Tests\TestCase;

class AdminFaceEnrollmentTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([RolePermissionSeeder::class, CoreMasterSeeder::class]);
        Storage::fake('local');
    }

    public function test_admin_dapat_mendaftarkan_wajah_driver_langsung_approved_dan_menahan_duplikat(): void
    {
        $catDriver = UserCategory::where('code', 'sopir_angkot')->firstOrFail();
        $catStaff = UserCategory::where('code', 'karyawan_kantor')->firstOrFail();

        $admin = User::create([
            'username' => 'admin_face_1',
            'name' => 'Admin Face',
            'password' => Hash::make('Admin#2026'),
            'user_category_id' => $catStaff->id,
            'status' => 'active',
            'must_change_password' => false,
        ]);
        $admin->syncRoles(['Admin']);

        $driver1 = User::create([
            'username' => 'drv_face_1',
            'identity_number' => 'NAV-MD-2026-0301',
            'name' => 'Driver Pertama',
            'phone' => '081200001111',
            'password' => Hash::make('Driver#2026'),
            'user_category_id' => $catDriver->id,
            'status' => 'active',
            'must_change_password' => false,
        ]);
        $driver1->syncRoles(['Pengguna']);

        $driver2 = User::create([
            'username' => 'drv_face_2',
            'identity_number' => 'NAV-MD-2026-0302',
            'name' => 'Driver Kedua',
            'phone' => '081200002222',
            'password' => Hash::make('Driver#2026'),
            'user_category_id' => $catDriver->id,
            'status' => 'active',
            'must_change_password' => false,
        ]);
        $driver2->syncRoles(['Pengguna']);

        // Fake embedding 128-dimensi yang konsisten
        $embedding = array_fill(0, 128, 0.0883883476);

        $mockClient = Mockery::mock(FaceServiceClient::class);
        $mockClient->shouldReceive('health')->andReturn(['online' => true, 'engine' => '@vladmandic/human']);
        $mockClient->shouldReceive('isPocApproved')->andReturn(true);
        $mockClient->shouldReceive('enroll')->andReturn([
            'ok' => true,
            'embedding' => $embedding,
            'engine' => '@vladmandic/human',
            'model_version' => 'human-test',
            'antispoof_score' => 0.96,
            'quality_metrics' => ['sharpness' => 0.9],
            'best_frontal_index' => 0,
        ]);
        $this->app->instance(FaceServiceClient::class, $mockClient);

        // Driver biasa dilarang membuka halaman Admin Registrasi Wajah
        $this->actingAs($driver1)->get(route('attendance.face.admin.enroll'))->assertForbidden();

        // Admin membuka halaman registrasi wajah untuk driver1 + tombol ada di Detail Driver
        $this->actingAs($admin);
        $this->startSession();
        $this->withCredentials();
        $this->withCookie(config('session.cookie'), session()->getId());

        $this->get(route('drivers.show', $driver1))->assertOk()->assertSee('Daftarkan Wajah Driver');
        $this->get(route('attendance.face.admin.enroll', ['user_id' => $driver1->id]))->assertOk()->assertSee('Driver Pertama');

        // Dummy base64 JPEG > 100 byte
        $fakeJpg = 'data:image/jpeg;base64,'.base64_encode(str_repeat('A', 250));
        $frames = [$fakeJpg, $fakeJpg, $fakeJpg, $fakeJpg];

        // 1. Tanpa centang konfirmasi persetujuan harus ditolak (422)
        $ch0 = $this->postJson(route('attendance.face.admin.challenge', $driver1))
            ->assertOk()
            ->json('challenge.id');

        $this->postJson(route('attendance.face.admin.store', $driver1), [
            'challenge_id' => $ch0,
            'frames' => $frames,
            'confirm_driver_consent' => 0,
            'auto_approve' => 1,
        ])->assertStatus(422);

        // 2. Dengan centang persetujuan & auto_approve -> consent dibuat & profil langsung APPROVED
        $ch1 = $this->postJson(route('attendance.face.admin.challenge', $driver1))
            ->assertOk()
            ->json('challenge.id');

        $res1 = $this->postJson(route('attendance.face.admin.store', $driver1), [
            'challenge_id' => $ch1,
            'frames' => $frames,
            'confirm_driver_consent' => 1,
            'auto_approve' => 1,
        ])
            ->assertOk()
            ->assertJson([
                'ok' => true,
                'status' => 'approved',
                'duplicate_review_required' => false,
            ]);

        $profile1 = AttendanceFaceProfile::findOrFail($res1->json('profile_id'));
        $this->assertSame($driver1->id, $profile1->user_id);
        $this->assertSame('approved', $profile1->status);
        $this->assertSame($admin->id, $profile1->reviewed_by);
        Storage::disk('local')->assertExists($profile1->reference_photo_path);
        $this->assertTrue(BiometricConsent::where('user_id', $driver1->id)->whereNull('withdrawn_at')->exists());

        // 3. Mendaftarkan driver2 dengan wajah IDENTIK (duplikat) -> wajib ditahan sebagai PENDING meskipun auto_approve=1
        $ch2 = $this->postJson(route('attendance.face.admin.challenge', $driver2))
            ->assertOk()
            ->json('challenge.id');

        $res2 = $this->postJson(route('attendance.face.admin.store', $driver2), [
            'challenge_id' => $ch2,
            'frames' => $frames,
            'confirm_driver_consent' => 1,
            'auto_approve' => 1,
        ])
            ->assertOk()
            ->assertJson([
                'ok' => true,
                'status' => 'pending',
                'duplicate_review_required' => true,
            ]);

        $profile2 = AttendanceFaceProfile::findOrFail($res2->json('profile_id'));
        $this->assertTrue($profile2->duplicate_suspect);
        $this->assertSame($driver1->id, $profile2->duplicate_matched_user_id);
    }
}
