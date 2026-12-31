<?php

namespace Tests\Feature;

use App\Models\User;
use App\Modules\Core\Controllers\RoleController;
use App\Modules\Core\Models\Announcement;
use App\Modules\Core\Models\TrainingSession;
use App\Modules\Core\Models\UserCategory;
use Database\Seeders\CoreMasterSeeder;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AnnouncementsBeritaAcaraTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $driver;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([RolePermissionSeeder::class, CoreMasterSeeder::class]);
        Storage::fake('local');

        $catKaryawan = UserCategory::where('code', 'karyawan_kantor')->firstOrFail();
        $catSopir = UserCategory::where('code', 'sopir_angkot')->firstOrFail();

        $this->admin = User::create([
            'username' => 'adm_berita',
            'name' => 'Admin Berita',
            'password' => Hash::make('Admin#2026'),
            'user_category_id' => $catKaryawan->id,
            'status' => 'active',
        ]);
        $this->admin->syncRoles(['Admin']);

        $this->driver = User::create([
            'username' => 'drv_berita',
            'name' => 'Driver Berita',
            'phone' => '081234567800',
            'password' => Hash::make('Driver#2026'),
            'user_category_id' => $catSopir->id,
            'status' => 'active',
        ]);
        $this->driver->syncRoles(['Pengguna']);
    }

    public function test_siklus_lengkap_berita_acara_pin_bimtek_lampiran_dan_rbac(): void
    {
        // 0. Pastikan modul terdaftar di RoleController::moduleCatalog()
        $catalog = RoleController::moduleCatalog();
        $this->assertArrayHasKey('announcements', $catalog);

        // 1. Driver tidak bisa masuk halaman admin /berita-acara
        $this->actingAs($this->driver)
            ->get(route('announcements.admin.index'))
            ->assertForbidden();

        // 2. Admin membuat Berita tayang + poster + lampiran + disematkan (pinned)
        $poster = UploadedFile::fake()->image('poster.jpg', 600, 400);
        $pdf = UploadedFile::fake()->createWithContent('edaran.pdf', "%PDF-1.4\n1 0 obj<<>>endobj\ntrailer<<>>\n%%EOF\n");

        $this->actingAs($this->admin)
            ->post(route('announcements.admin.store'), [
                'title' => 'Pembagian Seragam Baru 2027',
                'category' => 'penting',
                'body' => 'Harap seluruh mitra driver hadir mengambil seragam baru di pool utama.',
                'event_date' => now()->addDays(2)->toDateString(),
                'event_time' => '09:00 WIB',
                'event_location' => 'Pool Utama Bandung',
                'external_url' => 'https://maps.google.com/?q=Bandung',
                'status' => 'published',
                'is_pinned' => '1',
                'image' => $poster,
                'attachment' => $pdf,
            ])
            ->assertRedirect(route('announcements.admin.index'))
            ->assertSessionHas('success');

        $published = Announcement::where('title', 'Pembagian Seragam Baru 2027')->firstOrFail();
        $this->assertTrue($published->is_pinned);
        $this->assertNotNull($published->image_path);
        $this->assertNotNull($published->attachment_path);

        // 3. Admin membuat Berita draft & kedaluwarsa (harus tersembunyi dari driver)
        $draft = Announcement::create([
            'title' => 'Berita Draft Rahasia',
            'category' => 'pengumuman',
            'body' => 'Belum boleh tampil ke driver.',
            'status' => 'draft',
            'created_by' => $this->admin->id,
        ]);

        $expired = Announcement::create([
            'title' => 'Berita Kedaluwarsa Lama',
            'category' => 'operasional',
            'body' => 'Sudah lewat masa tayang.',
            'status' => 'published',
            'published_at' => now()->subDays(10),
            'expires_at' => now()->subDay()->toDateString(),
            'created_by' => $this->admin->id,
        ]);

        // 4. Tambah sesi Bimtek berlangsung (harus otomatis muncul di Berita & Acara!)
        TrainingSession::create([
            'code' => 'BMT-2026-999',
            'title' => 'Bimtek Keselamatan Akhir Tahun',
            'category' => 'bimtek',
            'session_date' => now()->toDateString(),
            'start_time' => '08:00:00',
            'end_time' => '11:00:00',
            'location' => 'Aula Kantor PT Natyarzaav',
            'status' => 'ongoing',
            'checkin_code' => 'SAFE99',
            'created_by' => $this->admin->id,
        ]);

        // 5. Driver melihat Beranda: tampil berita tayang + Bimtek berlangsung, tidak tampil draft/expired
        $this->actingAs($this->driver)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Berita &amp; Acara', false)
            ->assertSee('Pembagian Seragam Baru 2027')
            ->assertSee('Bimtek Keselamatan Akhir Tahun')
            ->assertSee('Bimtek Berlangsung')
            ->assertDontSee('Berita Draft Rahasia')
            ->assertDontSee('Berita Kedaluwarsa Lama');

        // 6. Halaman Feed lengkap & filter kategori
        $this->actingAs($this->driver)
            ->get(route('announcements.feed', ['category' => 'bimtek']))
            ->assertOk()
            ->assertSee('Bimtek Keselamatan Akhir Tahun')
            ->assertDontSee('Pembagian Seragam Baru 2027');

        // 7. Driver bisa buka detail, gambar, & lampiran berita tayang; draft & expired -> 404
        $this->actingAs($this->driver)
            ->get(route('announcements.show', $published))
            ->assertOk()
            ->assertSee('Pembagian Seragam Baru 2027')
            ->assertSee('Pool Utama Bandung')
            ->assertSee('edaran.pdf');

        $this->actingAs($this->driver)->get(route('announcements.image', $published))->assertOk();
        $this->actingAs($this->driver)->get(route('announcements.attachment', $published))->assertOk();
        $this->actingAs($this->driver)->get(route('announcements.show', $draft))->assertNotFound();
        $this->actingAs($this->driver)->get(route('announcements.show', $expired))->assertNotFound();

        // Admin tetap bisa membuka draft
        $this->actingAs($this->admin)->get(route('announcements.show', $draft))->assertOk();

        // 8. Admin toggle pin & hapus berita
        $this->actingAs($this->admin)
            ->patch(route('announcements.admin.pin', $published))
            ->assertSessionHas('success');
        $this->assertFalse($published->fresh()->is_pinned);

        $this->actingAs($this->admin)
            ->delete(route('announcements.admin.destroy', $published))
            ->assertRedirect(route('announcements.admin.index'));
        $this->assertDatabaseMissing('announcements', ['id' => $published->id]);
    }
}
