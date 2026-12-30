<?php

namespace Tests\Feature;

use App\Models\User;
use App\Modules\Core\Models\RegistrationDocument;
use App\Modules\Core\Models\RegistrationRequest;
use App\Modules\Core\Models\UserCategory;
use Database\Seeders\CoreMasterSeeder;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class RegistrationAndUserManagementTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([RolePermissionSeeder::class, CoreMasterSeeder::class]);
        Storage::fake('local');
    }

    public function test_tabel_registration_requests_tidak_memiliki_kolom_password(): void
    {
        $this->assertFalse(Schema::hasColumn('registration_requests', 'password'));
    }

    public function test_pendaftaran_mandiri_dengan_dokumen_dan_approval_menerbitkan_password_sementara(): void
    {
        $catSopir = UserCategory::where('code', 'sopir_angkot')->firstOrFail();
        $catKaryawan = UserCategory::where('code', 'karyawan_kantor')->firstOrFail();

        $admin = User::create([
            'username' => 'admin_reg',
            'name' => 'Admin Reg',
            'password' => Hash::make('Admin#2026'),
            'user_category_id' => $catKaryawan->id,
            'status' => 'active',
        ]);
        $admin->syncRoles(['Admin']);

        $file = UploadedFile::fake()->create('ktp-uji.pdf', 100, 'application/pdf');

        $resp = $this->post(route('register.public.store'), [
            'username' => 'calon_sopir_01',
            'identity_number' => 'KBT-NEW-001',
            'name' => 'Calon Sopir Uji',
            'phone' => '081234560000',
            'user_category_id' => $catSopir->id,
            'document_types' => ['ktp'],
            'documents' => [$file],
        ]);
        $resp->assertRedirect(route('login'));

        $reg = RegistrationRequest::where('username', 'calon_sopir_01')->firstOrFail();
        $doc = RegistrationDocument::where('registration_request_id', $reg->id)->firstOrFail();

        $this->assertTrue($doc->is_encrypted);
        Storage::disk('local')->assertExists($doc->path);

        // Approve sebelum dokumen diverifikasi harus ditolak
        $this->actingAs($admin)
            ->post(route('registrations.approve', $reg), ['identity_check' => 'verified'])
            ->assertSessionHas('error');

        // Verifikasi dokumen menjadi valid
        $this->actingAs($admin)
            ->patch(route('registrations.documents.verify', $doc), ['verification' => 'valid'])
            ->assertSessionHas('success');

        // Approve sekarang berhasil dan menerbitkan password sementara 1x tampil
        $approveResp = $this->actingAs($admin)
            ->post(route('registrations.approve', $reg), [
                'identity_check' => 'verified',
                'identity_number' => 'KBT-NEW-001',
                'review_note' => 'Dokumen cocok',
            ]);

        $approveResp->assertSessionHas('temp_password_once');

        $created = User::where('username', 'calon_sopir_01')->firstOrFail();
        $this->assertTrue($created->must_change_password);
        $this->assertNotNull($created->temp_password_expires_at);
        $this->assertTrue($created->hasRole('Pengguna'));
    }

    public function test_driver_dapat_mengunggah_dan_mengganti_foto_profil_sendiri(): void
    {
        Storage::fake('local');

        $catSopir = UserCategory::where('code', 'sopir_angkot')->firstOrFail();
        $driver = User::create([
            'username' => 'driver_foto_test',
            'name' => 'Driver Foto',
            'phone' => '081200009999',
            'password' => bcrypt('password123'),
            'user_category_id' => $catSopir->id,
            'status' => 'active',
            'must_change_password' => false,
        ]);
        $driver->assignRole('Pengguna');

        // Upload foto pertama
        $this->actingAs($driver)
            ->post(route('profile.photo.update'), [
                'photo' => UploadedFile::fake()->image('avatar1.jpg', 400, 400),
            ])
            ->assertRedirect(route('profile.show'))
            ->assertSessionHas('success');

        $firstPath = $driver->fresh()->profile->photo_path;
        $this->assertNotNull($firstPath);
        Storage::disk('local')->assertExists($firstPath);

        // Stream foto sendiri -> 200
        $this->actingAs($driver)
            ->get(route('users.photo', $driver))
            ->assertOk();

        // Ganti dengan foto kedua -> foto lama terhapus
        $this->actingAs($driver)
            ->post(route('profile.photo.update'), [
                'photo' => UploadedFile::fake()->image('avatar2.png', 400, 400),
            ])
            ->assertRedirect(route('profile.show'));

        $secondPath = $driver->fresh()->profile->photo_path;
        $this->assertNotSame($firstPath, $secondPath);
        Storage::disk('local')->assertMissing($firstPath);
        Storage::disk('local')->assertExists($secondPath);
    }
}
