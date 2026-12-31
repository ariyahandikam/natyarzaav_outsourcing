<?php

namespace Tests\Feature;

use App\Models\User;
use App\Modules\Attendance\Models\AttendanceGeoPreflight;
use App\Modules\Attendance\Models\AttendanceLocation;
use App\Modules\Attendance\Models\AttendanceLocationUser;
use App\Modules\Core\Models\Setting;
use App\Modules\Core\Models\UserCategory;
use App\Support\SettingsRepository;
use Database\Seeders\CoreMasterSeeder;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class MobileApkAntiFakeGpsTest extends TestCase
{
    use RefreshDatabase;

    private User $driver;

    private AttendanceLocation $location;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([RolePermissionSeeder::class, CoreMasterSeeder::class]);
        SettingsRepository::clearCache();

        $catSopir = UserCategory::where('code', 'sopir_angkot')->firstOrFail();
        $this->driver = User::create([
            'username' => 'driver_apk_test',
            'name' => 'Driver Uji APK',
            'phone' => '081234567899',
            'password' => Hash::make('Driver#2026'),
            'user_category_id' => $catSopir->id,
            'status' => 'active',
        ]);
        $this->driver->syncRoles(['Pengguna']);

        $this->location = AttendanceLocation::create([
            'name' => 'Pool Utama Bandung',
            'latitude' => -6.9175000,
            'longitude' => 107.6191000,
            'radius_meters' => 100,
            'is_active' => true,
        ]);

        AttendanceLocationUser::create([
            'attendance_location_id' => $this->location->id,
            'user_id' => $this->driver->id,
            'effective_from' => now()->subDay()->toDateString(),
            'is_active' => true,
        ]);
    }

    protected function tearDown(): void
    {
        SettingsRepository::clearCache();
        parent::tearDown();
    }

    private function signNativeGps(float $lat, float $lng, float $acc, int $tsMs, bool $isMock): string
    {
        $canonical = sprintf('%.6f|%.6f|%.2f|%d|%d', $lat, $lng, $acc, $tsMs, $isMock ? 1 : 0);

        return hash_hmac('sha256', $canonical, (string) config('kobanter.mobile_app.bridge_secret'));
    }

    public function test_fake_gps_dari_apk_langsung_ditolak(): void
    {
        $ts = now()->getTimestampMs();
        $sig = $this->signNativeGps(-6.9175, 107.6191, 8.5, $ts, true);

        $this->actingAs($this->driver)
            ->postJson(route('attendance.clock.preflight-geo'), [
                'latitude' => -6.9175,
                'longitude' => 107.6191,
                'accuracy' => 8.5,
                'gps_timestamp_ms' => $ts,
                'client_timestamp_ms' => $ts,
                'native_gps' => [
                    'is_mock' => true,
                    'platform' => 'android',
                    'app_version' => '1.0.0',
                    'signature' => $sig,
                ],
            ])
            ->assertStatus(422)
            ->assertJsonPath('reason_code', 'FAKE_GPS_DETECTED')
            ->assertJsonPath('can_proceed', false);
    }

    public function test_mode_apk_only_menolak_browser_dan_menerima_apk_terverifikasi(): void
    {
        Setting::where('key', 'mobile_attendance_policy')->update(['value' => 'apk_only']);
        Setting::where('key', 'mobile_apk_download_url')->update(['value' => 'https://example.com/natyarzaav.apk']);
        SettingsRepository::clearCache();

        $ts = now()->getTimestampMs();

        // 1. Browser biasa (tanpa native_gps) ditolak dengan APK_REQUIRED
        $this->actingAs($this->driver)
            ->postJson(route('attendance.clock.preflight-geo'), [
                'latitude' => -6.9175,
                'longitude' => 107.6191,
                'accuracy' => 8.5,
                'gps_timestamp_ms' => $ts,
                'client_timestamp_ms' => $ts,
            ])
            ->assertStatus(422)
            ->assertJsonPath('reason_code', 'APK_REQUIRED')
            ->assertJsonPath('apk_download_url', 'https://example.com/natyarzaav.apk');

        // 2. Signature palsu juga ditolak
        $this->actingAs($this->driver)
            ->postJson(route('attendance.clock.preflight-geo'), [
                'latitude' => -6.9175,
                'longitude' => 107.6191,
                'accuracy' => 8.5,
                'gps_timestamp_ms' => $ts,
                'client_timestamp_ms' => $ts,
                'native_gps' => [
                    'is_mock' => false,
                    'platform' => 'android',
                    'app_version' => '1.0.0',
                    'signature' => 'signature-palsu',
                ],
            ])
            ->assertStatus(422)
            ->assertJsonPath('reason_code', 'APK_REQUIRED');

        // 3. APK asli bertanda-tangan HMAC valid & is_mock=false -> lolos!
        $sig = $this->signNativeGps(-6.9175, 107.6191, 8.5, $ts, false);
        $resp = $this->actingAs($this->driver)
            ->postJson(route('attendance.clock.preflight-geo'), [
                'latitude' => -6.9175,
                'longitude' => 107.6191,
                'accuracy' => 8.5,
                'gps_timestamp_ms' => $ts,
                'client_timestamp_ms' => $ts,
                'native_gps' => [
                    'is_mock' => false,
                    'platform' => 'android',
                    'app_version' => '1.0.0',
                    'signature' => $sig,
                ],
            ])
            ->assertOk()
            ->assertJsonPath('ok', true)
            ->assertJsonPath('can_proceed', true);

        $pf = AttendanceGeoPreflight::findOrFail($resp->json('preflight_id'));
        $this->assertSame('android_apk', $pf->client_source);
        $this->assertFalse($pf->is_mock_location);
    }
}
