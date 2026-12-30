<?php

namespace Tests\Feature;

use App\Models\User;
use App\Modules\Core\Models\DriverTicket;
use App\Modules\Core\Models\DriverTicketReply;
use App\Modules\Core\Models\UserCategory;
use Database\Seeders\CoreMasterSeeder;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class HelpdeskDriverTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([RolePermissionSeeder::class, CoreMasterSeeder::class]);
        Storage::fake('local');
    }

    public function test_alur_lengkap_helpdesk_driver_lapor_balasan_dua_arah_status_export_dan_rbac(): void
    {
        $catDriver = UserCategory::where('code', 'sopir_angkot')->firstOrFail();
        $catStaff = UserCategory::where('code', 'karyawan_kantor')->firstOrFail();

        $admin = User::create([
            'username' => 'admin_hdk',
            'name' => 'Admin Helpdesk',
            'password' => Hash::make('Admin#2026'),
            'user_category_id' => $catStaff->id,
            'status' => 'active',
            'must_change_password' => false,
        ]);
        $admin->syncRoles(['Admin']);

        $pimpinan = User::create([
            'username' => 'pimpinan_hdk',
            'name' => 'Pimpinan Helpdesk',
            'password' => Hash::make('Pimpinan#2026'),
            'user_category_id' => $catStaff->id,
            'status' => 'active',
            'must_change_password' => false,
        ]);
        $pimpinan->syncRoles(['Pimpinan']);

        $driver = User::create([
            'username' => 'driver_hdk_1',
            'identity_number' => 'NAV-MD-2026-0201',
            'name' => 'Dedi Kurniawan',
            'phone' => '081255556666',
            'password' => Hash::make('Driver#2026'),
            'user_category_id' => $catDriver->id,
            'status' => 'active',
            'must_change_password' => false,
        ]);
        $driver->syncRoles(['Pengguna']);

        $otherDriver = User::create([
            'username' => 'driver_hdk_2',
            'name' => 'Rudi Hartono',
            'phone' => '081277778888',
            'password' => Hash::make('Driver#2026'),
            'user_category_id' => $catDriver->id,
            'status' => 'active',
            'must_change_password' => false,
        ]);
        $otherDriver->syncRoles(['Pengguna']);

        // 1. Driver mengirim laporan kendala armada dari HP beserta foto bukti
        $this->actingAs($driver)
            ->post(route('helpdesk.mine.store'), [
                'category' => 'fleet',
                'priority' => 'urgent',
                'subject' => 'Ban belakang kanan bocor di Terminal Cicaheum',
                'description' => 'Saat bersiap berangkat shift pagi, ban belakang kanan kempes dan perlu penggantian segera.',
                'location' => 'Terminal Cicaheum Bandung',
                'vehicle_plate' => 'D 8899 NAV',
                'attachment' => UploadedFile::fake()->image('ban-bocor.jpg', 600, 400),
            ])
            ->assertRedirect();

        $ticket = DriverTicket::firstOrFail();
        $this->assertSame($driver->id, $ticket->user_id);
        $this->assertSame('driver', $ticket->submitted_via);
        $this->assertSame('open', $ticket->status);
        $this->assertSame('urgent', $ticket->priority);
        $this->assertStringStartsWith('HDK/NAV/2026/12/', $ticket->ticket_number);
        Storage::disk('local')->assertExists($ticket->attachment_path);

        // 2. Driver bisa melihat halaman Helpdesk Saya, detail tiketnya, dan akses lampirannya
        $this->actingAs($driver)->get(route('helpdesk.mine'))->assertOk()->assertSee($ticket->ticket_number);
        $this->actingAs($driver)->get(route('helpdesk.mine.show', $ticket))->assertOk()->assertSee('Terminal Cicaheum Bandung');
        $this->actingAs($driver)->get(route('helpdesk.attachment', [$ticket, 'ticket']))->assertOk();

        // Driver lain dilarang melihat tiket milik Dedi; Driver dilarang masuk halaman Admin
        $this->actingAs($otherDriver)->get(route('helpdesk.mine.show', $ticket))->assertForbidden();
        $this->actingAs($otherDriver)->get(route('helpdesk.attachment', [$ticket, 'ticket']))->assertForbidden();
        $this->actingAs($driver)->get(route('helpdesk.index'))->assertForbidden();

        // 3. Admin melihat daftar Helpdesk Driver beserta badge notifikasi laporan baru
        $this->actingAs($admin)
            ->get(route('helpdesk.index'))
            ->assertOk()
            ->assertSee($ticket->ticket_number)
            ->assertSee('data-kb-helpdesk-badge', false);

        // 4. Admin mengirim tanggapan resmi dengan lampiran -> status otomatis menjadi 'in_progress'
        $this->actingAs($admin)
            ->post(route('helpdesk.reply', $ticket), [
                'message' => 'Tim teknisi sedang meluncur membawa ban cadangan, estimasi 20 menit.',
                'attachment' => UploadedFile::fake()->image('surat-jalan-teknisi.png', 400, 300),
            ])
            ->assertRedirect();

        $ticket->refresh();
        $this->assertSame('in_progress', $ticket->status);
        $this->assertSame($admin->id, $ticket->assigned_to);
        $staffReply = DriverTicketReply::where('driver_ticket_id', $ticket->id)->where('is_staff', true)->firstOrFail();
        Storage::disk('local')->assertExists($staffReply->attachment_path);
        $this->actingAs($driver)->get(route('helpdesk.attachment', [$ticket, 'reply', $staffReply->id]))->assertOk();

        // 5. Driver mengirim balasan tambahan saat tiket masih diproses
        $this->actingAs($driver)
            ->post(route('helpdesk.mine.reply', $ticket), [
                'message' => 'Siap Pak, saya tunggu di jalur 3 dekat pos dishub.',
            ])
            ->assertRedirect();
        $this->assertDatabaseCount('driver_ticket_replies', 2);

        // 6. Admin menyelesaikan tiket (status -> resolved)
        $this->actingAs($admin)
            ->put(route('helpdesk.status.update', $ticket), [
                'category' => 'fleet',
                'priority' => 'urgent',
                'status' => 'resolved',
                'resolution_note' => 'Ban belakang kanan sudah diganti ban baru dan armada kembali beroperasi normal.',
            ])
            ->assertRedirect();

        $ticket->refresh();
        $this->assertSame('resolved', $ticket->status);
        $this->assertNotNull($ticket->resolved_at);

        // Setelah selesai, balasan driver baru harus ditolak dengan flash error
        $this->actingAs($driver)
            ->post(route('helpdesk.mine.reply', $ticket), [
                'message' => 'Coba balas setelah ditutup',
            ])
            ->assertSessionHas('error');
        $this->assertDatabaseCount('driver_ticket_replies', 2);

        // 7. Admin juga bisa mencatat laporan atas nama driver & export CSV
        $this->actingAs($admin)
            ->post(route('helpdesk.store'), [
                'user_id' => $otherDriver->id,
                'category' => 'app_attendance',
                'priority' => 'low',
                'status' => 'open',
                'subject' => 'GPS lokasi sering meleset saat hujan',
                'description' => 'Driver melapor via telepon bahwa sinyal GPS di HP meleset 50 meter.',
            ])
            ->assertRedirect();

        $this->assertDatabaseCount('driver_tickets', 2);
        $this->actingAs($admin)->get(route('helpdesk.export'))->assertOk();

        // 8. Pimpinan bisa melihat daftar, detail, export CSV, namun ditolak untuk aksi ubah
        $this->actingAs($pimpinan)->get(route('helpdesk.index'))->assertOk();
        $this->actingAs($pimpinan)->get(route('helpdesk.show', $ticket))->assertOk();
        $this->actingAs($pimpinan)->get(route('helpdesk.export'))->assertOk();
        $this->actingAs($pimpinan)->get(route('helpdesk.create'))->assertForbidden();

        // 9. Integrasi pada halaman Detail Driver dan Profil Saya
        $this->actingAs($admin)->get(route('drivers.show', $driver))->assertOk()->assertSee($ticket->ticket_number);
        $this->actingAs($driver)->get(route('profile.show'))->assertOk()->assertSee('Helpdesk Driver Saya');
    }
}
