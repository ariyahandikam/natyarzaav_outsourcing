<?php

namespace Tests\Feature;

use App\Models\User;
use App\Modules\Core\Models\AccidentCase;
use App\Modules\Core\Models\AccidentCostItem;
use App\Modules\Core\Models\AccidentRepayment;
use App\Modules\Core\Models\UserCategory;
use Database\Seeders\CoreMasterSeeder;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class KasuistisAccidentTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([RolePermissionSeeder::class, CoreMasterSeeder::class]);
        Storage::fake('local');
    }

    public function test_alur_lengkap_kasuistis_lapor_driver_biaya_talangan_cicilan_dan_rbac(): void
    {
        $catDriver = UserCategory::where('code', 'sopir_angkot')->firstOrFail();
        $catStaff = UserCategory::where('code', 'karyawan_kantor')->firstOrFail();

        $admin = User::create([
            'username' => 'admin_kst',
            'name' => 'Admin Kasuistis',
            'password' => Hash::make('Admin#2026'),
            'user_category_id' => $catStaff->id,
            'status' => 'active',
            'must_change_password' => false,
        ]);
        $admin->syncRoles(['Admin']);

        $pimpinan = User::create([
            'username' => 'pimpinan_kst',
            'name' => 'Pimpinan Kasuistis',
            'password' => Hash::make('Pimpinan#2026'),
            'user_category_id' => $catStaff->id,
            'status' => 'active',
            'must_change_password' => false,
        ]);
        $pimpinan->syncRoles(['Pimpinan']);

        $driver = User::create([
            'username' => 'driver_kst_1',
            'identity_number' => 'NAV-MD-2026-0101',
            'name' => 'Budi Santoso',
            'phone' => '081211112222',
            'password' => Hash::make('Driver#2026'),
            'user_category_id' => $catDriver->id,
            'status' => 'active',
            'must_change_password' => false,
        ]);
        $driver->syncRoles(['Pengguna']);

        $otherDriver = User::create([
            'username' => 'driver_kst_2',
            'name' => 'Andi Wijaya',
            'phone' => '081233334444',
            'password' => Hash::make('Driver#2026'),
            'user_category_id' => $catDriver->id,
            'status' => 'active',
            'must_change_password' => false,
        ]);
        $otherDriver->syncRoles(['Pengguna']);

        // 1. Driver mengirim laporan awal kecelakaan dari HP beserta foto TKP
        $this->actingAs($driver)
            ->post(route('kasuistis.mine.store'), [
                'incident_at' => '2026-12-30 09:30',
                'location' => 'Simpang Buahbatu Bandung',
                'vehicle_plate' => 'D 1234 NAV',
                'severity' => 'moderate',
                'summary' => 'Senggolan bumper depan dengan mobil box',
                'chronology' => 'Saat melintas perempatan, mobil box mengerem mendadak sehingga bumper depan tergores.',
                'damage_description' => 'Bumper depan penyok dan lampu sein kanan pecah',
                'evidence_photo' => UploadedFile::fake()->image('tkp.jpg', 640, 480),
            ])
            ->assertRedirect();

        $case = AccidentCase::firstOrFail();
        $this->assertSame($driver->id, $case->user_id);
        $this->assertSame('driver', $case->reported_via);
        $this->assertSame('reported', $case->status);
        $this->assertStringStartsWith('KST/NAV/2026/12/', $case->case_number);
        Storage::disk('local')->assertExists($case->evidence_photo_path);

        // 2. Driver bisa melihat halaman Kasuistis Saya, detail kasusnya, cetak A4, dan akses foto TKP
        $this->actingAs($driver)->get(route('kasuistis.mine'))->assertOk()->assertSee($case->case_number);
        $this->actingAs($driver)->get(route('kasuistis.mine.show', $case))->assertOk()->assertSee('Simpang Buahbatu Bandung');
        $this->actingAs($driver)->get(route('kasuistis.print', $case))->assertOk()->assertSee('BERITA ACARA PENANGANAN KECELAKAAN');
        $this->actingAs($driver)->get(route('kasuistis.attachment', [$case, 'evidence']))->assertOk();

        // Driver lain dilarang melihat kasus milik Budi & Driver dilarang masuk halaman Admin
        $this->actingAs($otherDriver)->get(route('kasuistis.mine.show', $case))->assertForbidden();
        $this->actingAs($otherDriver)->get(route('kasuistis.print', $case))->assertForbidden();
        $this->actingAs($driver)->get(route('kasuistis.index'))->assertForbidden();

        // 3. Admin melihat daftar Kasuistis (termasuk badge notifikasi laporan baru)
        $this->actingAs($admin)
            ->get(route('kasuistis.index'))
            ->assertOk()
            ->assertSee($case->case_number)
            ->assertSee('data-kb-kasuistis-badge', false);

        // 4. Admin menambahkan 2 rincian biaya kerusakan (bengkel & pihak ketiga)
        $this->actingAs($admin)
            ->post(route('kasuistis.costs.store', $case), [
                'category' => 'repair',
                'description' => 'Perbaikan bumper & lampu sein kanan',
                'vendor_name' => 'Bengkel Jaya Abadi',
                'amount' => 1200000,
                'cost_date' => '2026-12-30',
                'receipt' => UploadedFile::fake()->image('nota-bengkel.jpg', 400, 400),
            ])
            ->assertRedirect();

        $this->actingAs($admin)
            ->post(route('kasuistis.costs.store', $case), [
                'category' => 'third_party',
                'description' => 'Ganti rugi cat pintu belakang mobil box',
                'vendor_name' => 'Pemilik Mobil Box',
                'amount' => 500000,
                'cost_date' => '2026-12-30',
            ])
            ->assertRedirect();

        $case->refresh();
        $this->assertSame(1700000, $case->total_cost);
        $costItem1 = AccidentCostItem::where('accident_case_id', $case->id)->firstOrFail();
        Storage::disk('local')->assertExists($costItem1->receipt_path);
        $this->actingAs($admin)->get(route('kasuistis.attachment', [$case, 'cost', $costItem1->id]))->assertOk();

        // Hapus item kedua, pastikan total otomatis diperbarui jadi 1.200.000
        $costItem2 = AccidentCostItem::where('accident_case_id', $case->id)->where('category', 'third_party')->firstOrFail();
        $this->actingAs($admin)
            ->delete(route('kasuistis.costs.destroy', [$case, $costItem2]))
            ->assertRedirect();
        $this->assertSame(1200000, $case->fresh()->total_cost);

        // 5. Admin menetapkan mekanisme pembiayaan: Ditalangi Perusahaan (Talangan Rp 1.200.000)
        $this->actingAs($admin)
            ->put(route('kasuistis.financing.update', $case), [
                'financing_scheme' => 'company_advance',
                'company_share' => 0,
                'insurance_share' => 0,
                'third_party_share' => 0,
                'driver_share' => 1200000,
                'advance_amount' => 1200000,
                'advance_status' => 'outstanding',
                'advance_disbursed_at' => '2026-12-30',
                'installment_plan_note' => 'Potong gaji Rp 400.000 x 3 bulan',
            ])
            ->assertRedirect();

        $case->refresh();
        $this->assertSame('company_advance', $case->financing_scheme);
        $this->assertSame('outstanding', $case->advance_status);
        $this->assertSame(1200000, $case->remainingAdvance());

        // 6. Admin mencatat cicilan potong gaji ke-1 (Rp 400.000) -> status otomatis 'partial', sisa Rp 800.000
        $this->actingAs($admin)
            ->post(route('kasuistis.repayments.store', $case), [
                'paid_date' => '2026-12-31',
                'amount' => 400000,
                'method' => 'salary_deduction',
                'reference_note' => 'Potong gaji periode Des 2026 (Cicilan 1)',
            ])
            ->assertRedirect();

        $case->refresh();
        $this->assertSame(400000, $case->repaid_amount);
        $this->assertSame(800000, $case->remainingAdvance());
        $this->assertSame('partial', $case->advance_status);

        // 7. Admin mencatat pelunasan sisa (Rp 800.000 via transfer) -> status otomatis 'paid_off', sisa Rp 0
        $this->actingAs($admin)
            ->post(route('kasuistis.repayments.store', $case), [
                'paid_date' => '2027-01-15',
                'amount' => 800000,
                'method' => 'transfer',
                'reference_note' => 'Pelunasan sisa talangan',
                'proof' => UploadedFile::fake()->image('bukti-tf.png', 300, 300),
            ])
            ->assertRedirect();

        $case->refresh();
        $this->assertSame(1200000, $case->repaid_amount);
        $this->assertSame(0, $case->remainingAdvance());
        $this->assertSame('paid_off', $case->advance_status);

        $rep2 = AccidentRepayment::where('accident_case_id', $case->id)->where('method', 'transfer')->firstOrFail();
        $this->actingAs($admin)->get(route('kasuistis.attachment', [$case, 'repayment', $rep2->id]))->assertOk();

        // 8. Admin update status penanganan ke Selesai/Ditutup & klaim JKK
        $this->actingAs($admin)
            ->put(route('kasuistis.handling.update', $case), [
                'incident_at' => '2026-12-30 09:30',
                'location' => 'Simpang Buahbatu Bandung',
                'vehicle_plate' => 'D 1234 NAV',
                'severity' => 'moderate',
                'status' => 'closed',
                'fault_party' => 'driver',
                'summary' => 'Senggolan bumper depan dengan mobil box',
                'chronology' => 'Kronologi terverifikasi oleh tim operasional.',
                'bpjs_jkk_claimed' => '1',
                'bpjs_jkk_note' => 'Dilaporkan ke BPJS TK Cabang Bandung',
                'resolution_notes' => 'Unit selesai diperbaiki dan talangan lunas.',
            ])
            ->assertRedirect();

        $case->refresh();
        $this->assertSame('closed', $case->status);
        $this->assertNotNull($case->closed_at);
        $this->assertTrue($case->bpjs_jkk_claimed);

        // 9. Pimpinan bisa melihat daftar, detail, cetak A4, export CSV, tetapi ditolak untuk aksi ubah
        $this->actingAs($pimpinan)->get(route('kasuistis.index'))->assertOk();
        $this->actingAs($pimpinan)->get(route('kasuistis.show', $case))->assertOk();
        $this->actingAs($pimpinan)->get(route('kasuistis.print', $case))->assertOk();
        $this->actingAs($pimpinan)->get(route('kasuistis.export'))->assertOk();
        $this->actingAs($pimpinan)->get(route('kasuistis.create'))->assertForbidden();

        // 10. Admin juga bisa langsung membuat kasus baru & melihat integrasi di Detail Driver + Profil Driver
        $this->actingAs($admin)
            ->post(route('kasuistis.store'), [
                'user_id' => $otherDriver->id,
                'incident_at' => '2026-12-30 14:00',
                'location' => 'Jl. Asia Afrika Bandung',
                'vehicle_plate' => 'D 5678 NAV',
                'severity' => 'minor',
                'status' => 'investigating',
                'fault_party' => 'third_party',
                'summary' => 'Spion tersenggol angkot lain',
                'chronology' => 'Kendaraan sedang berhenti di halte lalu spion kanan tersenggol.',
            ])
            ->assertRedirect();

        $this->assertDatabaseCount('accident_cases', 2);
        $this->actingAs($admin)->get(route('drivers.show', $driver))->assertOk()->assertSee($case->case_number);
        $this->actingAs($driver)->get(route('profile.show'))->assertOk()->assertSee('Kasuistis &amp; Talangan Saya', false);
    }
}
