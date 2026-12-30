<?php

namespace Tests\Feature;

use App\Models\User;
use App\Modules\Core\Models\UserCategory;
use Database\Seeders\CoreMasterSeeder;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class RecaptchaLoginTest extends TestCase
{
    use RefreshDatabase;

    private User $driver;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([RolePermissionSeeder::class, CoreMasterSeeder::class]);

        $catDriver = UserCategory::where('code', 'sopir_angkot')->firstOrFail();
        $this->driver = User::create([
            'username' => 'driver.captcha',
            'name' => 'Driver Captcha',
            'phone' => '081234561234',
            'password' => Hash::make('Password#2026'),
            'user_category_id' => $catDriver->id,
            'status' => 'active',
            'must_change_password' => false,
        ]);
        $this->driver->syncRoles(['Pengguna']);
    }

    public function test_login_dengan_recaptcha_v3_aktif_menolak_tanpa_token_dan_skor_rendah_lalu_lolos_saat_valid(): void
    {
        config([
            'services.recaptcha.enabled' => true,
            'services.recaptcha.site_key' => 'test-site-key-123',
            'services.recaptcha.secret_key' => 'test-secret-key-456',
            'services.recaptcha.min_score' => 0.5,
        ]);

        // Halaman login memuat skrip Google reCAPTCHA v3 & badge info
        $this->get(route('login'))
            ->assertOk()
            ->assertSee('https://www.google.com/recaptcha/api.js?render=test-site-key-123', false)
            ->assertSee('Dilindungi Google reCAPTCHA v3');

        // 1. Login tanpa token -> ditolak & belum terautentikasi
        $this->from(route('login'))
            ->post(route('login'), [
                'login' => 'driver.captcha',
                'password' => 'Password#2026',
            ])
            ->assertSessionHasErrors('g-recaptcha-response');
        $this->assertGuest();

        // Siapkan urutan respons Google siteverify: panggilan 1 skor rendah (0.2), panggilan 2 valid (0.9)
        Http::fakeSequence('https://www.google.com/recaptcha/api/siteverify')
            ->push(['success' => true, 'score' => 0.2, 'action' => 'login'], 200)
            ->push(['success' => true, 'score' => 0.9, 'action' => 'login'], 200);

        // 2. Token skor rendah (0.2 < 0.5) -> ditolak & tercatat di audit_logs
        $this->from(route('login'))
            ->post(route('login'), [
                'login' => 'driver.captcha',
                'password' => 'Password#2026',
                'g-recaptcha-response' => 'low-score-token',
            ])
            ->assertSessionHasErrors('g-recaptcha-response');
        $this->assertGuest();
        $this->assertDatabaseHas('audit_logs', ['event' => 'auth.recaptcha_failed']);

        // 3. Token valid (score 0.9, action login) -> login berhasil
        $this->post(route('login'), [
            'login' => 'driver.captcha',
            'password' => 'Password#2026',
            'g-recaptcha-response' => 'good-token-xyz',
        ])->assertRedirect(route('dashboard'));

        $this->assertAuthenticatedAs($this->driver);
    }

    public function test_login_normal_tetap_berjalan_saat_recaptcha_nonaktif(): void
    {
        config([
            'services.recaptcha.enabled' => false,
            'services.recaptcha.site_key' => '',
            'services.recaptcha.secret_key' => '',
        ]);

        $this->get(route('login'))
            ->assertOk()
            ->assertDontSee('google.com/recaptcha/api.js', false);

        $this->post(route('login'), [
            'login' => 'driver.captcha',
            'password' => 'Password#2026',
        ])->assertRedirect(route('dashboard'));

        $this->assertAuthenticatedAs($this->driver);
    }
}
