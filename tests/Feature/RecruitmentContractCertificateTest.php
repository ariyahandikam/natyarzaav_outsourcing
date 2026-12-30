<?php

namespace Tests\Feature;

use App\Models\User;
use App\Modules\Attendance\Models\AttendanceLocation;
use App\Modules\Attendance\Models\AttendanceLocationUser;
use App\Modules\Core\Models\UserCategory;
use App\Modules\Recruitment\Models\DriverApplication;
use App\Modules\Recruitment\Models\DriverCertificate;
use App\Modules\Recruitment\Models\DriverContract;
use App\Modules\Recruitment\Services\DriverContractService;
use App\Support\SettingsRepository;
use Database\Seeders\CoreMasterSeeder;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class RecruitmentContractCertificateTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $existingDriver;

    private User $otherDriver;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([RolePermissionSeeder::class, CoreMasterSeeder::class]);
        SettingsRepository::clearCache();
        Storage::fake('local');

        $catKaryawan = UserCategory::where('code', 'karyawan_kantor')->firstOrFail();
        $catSopir = UserCategory::where('code', 'sopir_angkot')->firstOrFail();

        $this->admin = User::create([
            'username' => 'adm_rek',
            'name' => 'Admin Rekrutmen',
            'password' => Hash::make('Admin#2026'),
            'user_category_id' => $catKaryawan->id,
            'status' => 'active',
        ]);
        $this->admin->syncRoles(['Admin']);

        $this->existingDriver = User::create([
            'username' => 'sopir_lama',
            'identity_number' => 'KBT-LAMA-001',
            'name' => 'Sopir Eksisting Uji',
            'phone' => '08111111111',
            'password' => Hash::make('Sopir#2026'),
            'user_category_id' => $catSopir->id,
            'status' => 'active',
            'last_login_at' => now()->subDays(5),
        ]);
        $this->existingDriver->syncRoles(['Pengguna']);

        $this->otherDriver = User::create([
            'username' => 'sopir_lain',
            'name' => 'Sopir Lain Uji',
            'phone' => '08222222222',
            'password' => Hash::make('Sopir#2026'),
            'user_category_id' => $catSopir->id,
            'status' => 'active',
        ]);
        $this->otherDriver->syncRoles(['Pengguna']);
    }

    public function test_alur_penuh_rekrutmen_revisi_lulus_kontrak_aktivasi_sertifikat_dan_verifikasi_qr(): void
    {
        // 1. Calon mendaftar melalui form publik (dengan KTP & SIM)
        $ktp = UploadedFile::fake()->image('ktp.jpg', 300, 200);
        $sim = UploadedFile::fake()->image('sim.jpg', 300, 200);

        $this->post(route('recruitment.public.store'), [
            'name' => 'Calon Sopir Baru',
            'username' => 'calon_baru_01',
            'phone' => '081234567890',
            'address' => 'Jl. Rahasia Alamat Pribadi No. 99 Bandung',
            'driver_license_type' => 'SIM A Umum',
            'driver_license_number' => '32731122334455',
            'driver_license_expires_at' => now()->addYears(2)->toDateString(),
            'route_preference' => 'Cicaheum - Ciroyom',
            'experience_years' => 4,
            'ktp' => $ktp,
            'sim' => $sim,
        ])->assertRedirect();

        $app = DriverApplication::where('username', 'calon_baru_01')->firstOrFail();
        $this->assertSame('submitted', $app->status);
        $this->assertCount(2, $app->documents);

        // 2. Admin meminta revisi berkas -> calon unggah berkas perbaikan -> status kembali ke document_review
        $this->actingAs($this->admin)
            ->post(route('recruitment.applications.update-stage', $app), [
                'action' => 'revision_needed',
                'revision_notes' => 'Foto SIM sedikit buram, unggah ulang.',
            ])
            ->assertSessionHas('success');

        $app->refresh();
        $this->assertSame('revision_needed', $app->status);

        $this->post(route('recruitment.public.resubmit'), [
            'application_code' => $app->application_code,
            'phone' => $app->phone,
            'sim' => UploadedFile::fake()->image('sim_jelas.jpg', 400, 250),
        ])->assertRedirect();

        $app->refresh();
        $this->assertSame('document_review', $app->status);

        // 2b. Tidak boleh jadwalkan wawancara sebelum berkas wajib KTP & SIM diverifikasi Valid
        $this->actingAs($this->admin)
            ->post(route('recruitment.applications.update-stage', $app), [
                'action' => 'interview_scheduled',
                'interview_scheduled_at' => now()->addDays(2)->setTime(9, 30)->format('Y-m-d\TH:i'),
                'interview_location' => 'Kantor PT. Natyarza Artha Vardhana',
            ])
            ->assertSessionHasErrors(['documents']);

        // Tidak boleh lompat langsung ke Penilaian & Orientasi atau Lulus Seleksi dari Verifikasi Berkas
        $this->actingAs($this->admin)
            ->post(route('recruitment.applications.update-stage', $app), [
                'action' => 'assessment',
            ])
            ->assertSessionHasErrors(['action']);

        $this->actingAs($this->admin)
            ->post(route('recruitment.applications.update-stage', $app), [
                'action' => 'passed',
            ])
            ->assertSessionHasErrors(['action']);

        // Verifikasi berkas KTP & SIM terbaru sebagai Valid -> lalu jadwalkan wawancara
        foreach (['ktp', 'sim'] as $docType) {
            $doc = $app->documents()->where('document_type', $docType)->latest('id')->firstOrFail();
            $this->actingAs($this->admin)
                ->post(route('recruitment.applications.verify-document', $doc), [
                    'verification_status' => 'verified',
                ])
                ->assertSessionHas('success');
        }

        // Jadwal wawancara wajib mengisi tanggal/jam dan lokasi
        $this->actingAs($this->admin)
            ->post(route('recruitment.applications.update-stage', $app), [
                'action' => 'interview_scheduled',
            ])
            ->assertSessionHasErrors(['interview_scheduled_at', 'interview_location']);

        $firstInterviewAt = now()->addDays(2)->setTime(9, 30);
        $this->actingAs($this->admin)
            ->post(route('recruitment.applications.update-stage', $app), [
                'action' => 'interview_scheduled',
                'interview_scheduled_at' => $firstInterviewAt->format('Y-m-d\TH:i'),
                'interview_location' => 'Kantor PT. Natyarza Artha Vardhana Bandung',
                'interview_pic' => 'Ibu Sari (HRD)',
                'interview_notes' => 'Bawa KTP asli dan SIM asli.',
            ])
            ->assertSessionHas('success');

        $app->refresh();
        $this->assertSame('interview_scheduled', $app->status);
        $this->assertSame('Kantor PT. Natyarza Artha Vardhana Bandung', $app->interview_location);
        $this->assertSame(0, $app->interview_rescheduled_count);
        $this->assertStringStartsWith('https://wa.me/6281234567890?text=', (string) $app->whatsappInterviewUrl());

        // Cek Status publik menampilkan kartu undangan jadwal wawancara
        $this->get(route('recruitment.public.status', [
            'code' => $app->application_code,
            'phone' => $app->phone,
        ]))
            ->assertOk()
            ->assertSee('Undangan Jadwal Wawancara')
            ->assertSee('Kantor PT. Natyarza Artha Vardhana Bandung')
            ->assertSee('Ibu Sari (HRD)')
            ->assertSee('Bawa KTP asli dan SIM asli.');

        // Reschedule wawancara menaikkan counter interview_rescheduled_count
        $rescheduledAt = now()->addDays(3)->setTime(13, 0);
        $this->actingAs($this->admin)
            ->post(route('recruitment.applications.update-stage', $app), [
                'action' => 'interview_scheduled',
                'interview_scheduled_at' => $rescheduledAt->format('Y-m-d\TH:i'),
                'interview_location' => 'Kantor PT. Natyarza Artha Vardhana Ruang 2',
                'interview_pic' => 'Bapak Andi',
                'interview_notes' => 'Jadwal ulang sesuai konfirmasi WhatsApp.',
            ])
            ->assertSessionHas('success');

        $app->refresh();
        $this->assertSame('interview_scheduled', $app->status);
        $this->assertSame(1, $app->interview_rescheduled_count);
        $this->assertSame('Kantor PT. Natyarza Artha Vardhana Ruang 2', $app->interview_location);

        // Calon hadir wawancara -> lanjut ke Penilaian & Orientasi (mencatat interview_attended_at)
        $this->actingAs($this->admin)
            ->post(route('recruitment.applications.update-stage', $app), [
                'action' => 'assessment',
            ])
            ->assertSessionHas('success');

        $app->refresh();
        $this->assertSame('assessment', $app->status);
        $this->assertNotNull($app->interview_attended_at);

        // 3. Admin mencoba meluluskan tanpa checklist wajib -> ditolak validasi
        $this->actingAs($this->admin)
            ->post(route('recruitment.applications.update-stage', $app), [
                'action' => 'passed',
            ])
            ->assertSessionHasErrors(['check_physical_id_verified', 'check_orientation_completed', 'check_driving_test']);

        // 4. Admin melengkapi checklist & meluluskan
        $this->actingAs($this->admin)
            ->post(route('recruitment.applications.update-stage', $app), [
                'action' => 'passed',
                'check_physical_id_verified' => '1',
                'check_orientation_completed' => '1',
                'check_driving_test' => 'passed',
                'assessment_notes' => 'Lulus tes mengemudi & verifikasi SIM asli.',
            ])
            ->assertSessionHas('success');

        $app->refresh();
        $this->assertSame('passed', $app->status);

        // 5. Admin membuat draft kontrak -> user baru dibuat dalam status inactive menunggu TTD
        $this->actingAs($this->admin)
            ->post(route('recruitment.contracts.store-from-application', $app), [
                'contract_type' => 'Perjanjian Kemitraan Mitra Driver',
                'route_info' => 'Cicaheum - Ciroyom',
                'effective_from' => now()->toDateString(),
                'effective_until' => now()->addYear()->toDateString(),
                'terms_snapshot' => 'PASAL 1 — KETENTUAN UJI',
            ])
            ->assertRedirect();

        $contract = DriverContract::where('driver_application_id', $app->id)->firstOrFail();
        $this->assertSame('pending_signature', $contract->status);
        $this->assertSame('inactive', $contract->user->status);

        // Cetak draft kontrak A4 berjalan
        $this->actingAs($this->admin)
            ->get(route('recruitment.contracts.print-draft', $contract))
            ->assertOk()
            ->assertSee($contract->contract_number)
            ->assertSee('Calon Sopir Baru');

        // 6. Aktivasi tanpa upload scan TTD wajib gagal
        $this->actingAs($this->admin)
            ->post(route('recruitment.contracts.activate', $contract), [])
            ->assertSessionHasErrors(['signed_document']);

        // 7. Aktivasi dengan upload scan TTD -> akun aktif, password sementara terbit, sertifikat otomatis terbit
        $signedScan = UploadedFile::fake()->create('kontrak_ttd.pdf', 120, 'application/pdf');
        $this->actingAs($this->admin)
            ->post(route('recruitment.contracts.activate', $contract), [
                'signed_document' => $signedScan,
            ])
            ->assertRedirect(route('recruitment.contracts.show', $contract))
            ->assertSessionHas('temp_password_once');

        $contract->refresh();
        $newDriver = $contract->user->fresh();
        $cert = DriverCertificate::where('driver_contract_id', $contract->id)->firstOrFail();

        $this->assertSame('active', $contract->status);
        $this->assertSame('active', $newDriver->status);
        $this->assertNotNull($newDriver->identity_number);
        $this->assertSame('active', $cert->status);

        // 8. Pemilik sertifikat bisa melihat & cetak sertifikat (ada inline SVG QR), sopir lain ditolak 403
        $newDriver->update(['must_change_password' => false]);
        $this->actingAs($newDriver)
            ->get(route('recruitment.certificates.show', $cert))
            ->assertOk()
            ->assertSee($cert->certificate_number)
            ->assertSee('<svg', false);

        $this->actingAs($this->otherDriver)
            ->get(route('recruitment.certificates.show', $cert))
            ->assertForbidden();

        // 9. Verifikasi QR publik tanpa login -> VALID & AKTIF, tidak membocorkan alamat / nomor HP
        auth()->logout();
        $this->get(route('certificates.verify-public', ['token' => $cert->verification_token]))
            ->assertOk()
            ->assertSee('VALID &amp; AKTIF', false)
            ->assertSee($cert->certificate_number)
            ->assertSee('Calon Sopir Baru')
            ->assertDontSee('081234567890')
            ->assertDontSee('Jl. Rahasia Alamat Pribadi');
    }

    public function test_jalur_sopir_eksisting_perpanjangan_dan_pemutusan_kontrak_langsung_cabut_sertifikat_dan_blokir_absensi(): void
    {
        $loc = AttendanceLocation::create([
            'name' => 'Terminal Uji Kontrak',
            'latitude' => -6.9175000,
            'longitude' => 107.6191000,
            'radius_meters' => 100,
            'is_active' => true,
        ]);

        AttendanceLocationUser::create([
            'user_id' => $this->existingDriver->id,
            'attendance_location_id' => $loc->id,
            'effective_from' => now()->subDays(5)->toDateString(),
            'assigned_by' => $this->admin->id,
        ]);

        // 1. Fast-track sopir eksisting + langsung aktifkan kontrak & terbitkan sertifikat
        $this->actingAs($this->admin)
            ->post(route('recruitment.contracts.store-existing', $this->existingDriver), [
                'contract_type' => 'Perjanjian Kemitraan Mitra Driver',
                'route_info' => 'Ledeng - Margahayu',
                'effective_from' => now()->subDays(10)->toDateString(),
                'effective_until' => now()->addMonths(6)->toDateString(),
                'terms_snapshot' => 'PASAL 1 — SOPIR EKSISTING',
                'signed_document' => UploadedFile::fake()->create('ttd_lama.pdf', 100, 'application/pdf'),
                'activate_now' => '1',
            ])
            ->assertRedirect();

        $contract1 = DriverContract::where('user_id', $this->existingDriver->id)->firstOrFail();
        $this->assertSame('existing_migration', $contract1->onboarding_channel);
        $this->assertSame('active', $contract1->status);
        $this->assertNotNull($contract1->certificate);

        // 2. Perpanjangan kontrak menjaga riwayat lama
        $this->actingAs($this->admin)
            ->post(route('recruitment.contracts.renew', $contract1), [
                'effective_from' => now()->addMonths(6)->addDay()->toDateString(),
                'effective_until' => now()->addMonths(18)->toDateString(),
                'route_info' => 'Ledeng - Margahayu',
            ])
            ->assertRedirect();

        $contract2 = DriverContract::where('previous_contract_id', $contract1->id)->firstOrFail();
        $this->assertSame('renewal', $contract2->onboarding_channel);

        $this->actingAs($this->admin)
            ->post(route('recruitment.contracts.activate', $contract2), [
                'signed_document' => UploadedFile::fake()->create('ttd_renew.pdf', 100, 'application/pdf'),
            ])
            ->assertRedirect();

        $contract1->refresh();
        $contract2->refresh();
        $this->assertSame('expired', $contract1->status);
        $this->assertSame('active', $contract2->status);
        $cert2 = $contract2->certificate;
        $this->assertNotNull($cert2);

        // 3. Pemutusan kontrak -> sertifikat langsung DICABUT & absensi langsung DIBLOKIR
        $this->actingAs($this->admin)
            ->post(route('recruitment.contracts.terminate', $contract2), [
                'termination_reason' => 'Pelanggaran berat tata tertib operasional.',
            ])
            ->assertRedirect();

        $cert2->refresh();
        $this->assertSame('revoked', $cert2->status);

        $this->get(route('certificates.verify-public', ['token' => $cert2->verification_token]))
            ->assertOk()
            ->assertSee('DICABUT / TIDAK BERLAKU');

        // Sopir mencoba preflight GPS absensi -> ditolak 422 CONTRACT_TERMINATED
        $this->actingAs($this->existingDriver)
            ->postJson(route('attendance.clock.preflight-geo'), [
                'latitude' => -6.9175,
                'longitude' => 107.6191,
                'accuracy' => 10,
            ])
            ->assertStatus(422)
            ->assertJsonPath('reason_code', 'CONTRACT_TERMINATED');
    }

    public function test_grace_period_kontrak_kedaluwarsa_dan_blokir_setelah_lewat_masa_tenggang(): void
    {
        $service = app(DriverContractService::class);

        // Kontrak berakhir 3 hari lalu -> masih dalam masa tenggang default 7 hari (diizinkan + flag)
        $contract = DriverContract::create([
            'contract_number' => 'KBT/KMD/2026/9001',
            'user_id' => $this->existingDriver->id,
            'onboarding_channel' => 'existing_migration',
            'contract_type' => 'Perjanjian Kemitraan Mitra Driver',
            'effective_from' => now()->subYear()->toDateString(),
            'effective_until' => now()->subDays(3)->toDateString(),
            'status' => 'active',
        ]);

        $graceEval = $service->evaluateAttendanceEligibility($this->existingDriver);
        $this->assertTrue($graceEval['eligible']);
        $this->assertSame('grace_period', $graceEval['status']);
        $this->assertSame('contract_expired_grace_period', $graceEval['flag']);

        // Kontrak berakhir 10 hari lalu -> lewat masa tenggang 7 hari -> DIBLOKIR
        $contract->update(['effective_until' => now()->subDays(10)->toDateString()]);
        $expiredEval = $service->evaluateAttendanceEligibility($this->existingDriver);
        $this->assertFalse($expiredEval['eligible']);
        $this->assertSame('CONTRACT_EXPIRED', $expiredEval['reason_code']);

        // Jika require_contract_for_attendance = true, sopir tanpa kontrak diblokir
        SettingsRepository::set('require_contract_for_attendance', true, 'recruitment', 'boolean');
        SettingsRepository::clearCache();

        $noContractEval = $service->evaluateAttendanceEligibility($this->otherDriver);
        $this->assertFalse($noContractEval['eligible']);
        $this->assertSame('CONTRACT_REQUIRED', $noContractEval['reason_code']);
    }

    public function test_badge_notifikasi_rekrutmen_muncul_untuk_admin_dan_super_admin_dari_daftar_mandiri_maupun_input_kantor(): void
    {
        $superAdmin = User::create([
            'username' => 'superadmin_badge_test',
            'name' => 'Super Admin Badge',
            'email' => 'superadmin-badge@test.local',
            'password' => bcrypt('password123'),
            'user_category_id' => $this->admin->user_category_id,
            'status' => 'active',
            'must_change_password' => false,
        ]);
        $superAdmin->assignRole('Super Admin');

        // 0 lamaran -> badge belum muncul
        $this->actingAs($this->admin)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertDontSee('data-kb-recruitment-badge', false);

        // 1. Daftar mandiri oleh driver (public form)
        auth()->logout();
        $this->post(route('recruitment.public.store'), [
            'name' => 'Calon Mandiri Satu',
            'username' => 'calon_mandiri_1',
            'phone' => '081230001111',
            'address' => 'Bandung',
            'driver_license_type' => 'SIM A Umum',
            'driver_license_number' => '32730001112233',
            'driver_license_expires_at' => now()->addYear()->toDateString(),
            'ktp' => UploadedFile::fake()->image('ktp1.jpg'),
            'sim' => UploadedFile::fake()->image('sim1.jpg'),
        ])->assertRedirect();

        // 2. Input calon di kantor oleh Admin
        $this->actingAs($this->admin)
            ->post(route('recruitment.applications.store'), [
                'name' => 'Calon Kantor Dua',
                'username' => 'calon_kantor_2',
                'phone' => '081230002222',
                'address' => 'Bandung',
                'driver_license_type' => 'SIM B1 Umum',
                'driver_license_number' => '32730002223344',
                'driver_license_expires_at' => now()->addYear()->toDateString(),
                'ktp' => UploadedFile::fake()->image('ktp2.jpg'),
                'sim' => UploadedFile::fake()->image('sim2.jpg'),
            ])->assertRedirect();

        // Badge angka "2" harus tampil di sidebar Admin DAN Super Admin
        $this->actingAs($this->admin)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('data-kb-recruitment-badge', false)
            ->assertSee('2 pendaftaran calon driver perlu ditindaklanjuti', false);

        $this->actingAs($superAdmin)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('data-kb-recruitment-badge', false)
            ->assertSee('2 pendaftaran calon driver perlu ditindaklanjuti', false);

        // Jika satu lamaran ditolak/selesai -> angka badge otomatis turun menjadi 1
        $first = DriverApplication::where('username', 'calon_mandiri_1')->firstOrFail();
        $first->update(['status' => 'rejected']);

        $this->actingAs($superAdmin)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('1 pendaftaran calon driver perlu ditindaklanjuti', false);
    }

    public function test_username_dengan_tanda_titik_diterima_dan_pesan_error_berbahasa_indonesia(): void
    {
        app()->setLocale('id');

        // 1. Username dengan titik (seperti arief.driver) harus diterima
        $this->post(route('recruitment.public.store'), [
            'name' => 'Arief Sulaeman',
            'username' => 'arief.driver',
            'phone' => '081223468728',
            'address' => 'Bandung',
            'driver_license_type' => 'SIM A Umum',
            'driver_license_number' => '32730003334455',
            'driver_license_expires_at' => now()->addYear()->toDateString(),
            'route_preference' => 'FD1',
            'ktp' => UploadedFile::fake()->image('ktp-arief.jpg'),
            'sim' => UploadedFile::fake()->image('sim-arief.jpg'),
        ])->assertRedirect();

        $this->assertDatabaseHas('driver_applications', ['username' => 'arief.driver']);

        // 2. Username mengandung spasi -> gagal dengan pesan Bahasa Indonesia yang jelas (bukan validation.regex)
        $response = $this->from(route('recruitment.public.create'))
            ->post(route('recruitment.public.store'), [
                'name' => 'Salah Spasi',
                'username' => 'arief driver',
                'phone' => '081223468729',
                'address' => 'Bandung',
                'driver_license_type' => 'SIM A Umum',
                'driver_license_number' => '32730004445566',
                'driver_license_expires_at' => now()->addYear()->toDateString(),
                'ktp' => UploadedFile::fake()->image('ktp2.jpg'),
                'sim' => UploadedFile::fake()->image('sim2.jpg'),
            ]);

        $response->assertSessionHasErrors('username');
        $errorMessage = session('errors')->first('username');
        $this->assertStringNotContainsString('validation.', $errorMessage);
        $this->assertStringContainsString('tanpa spasi', $errorMessage);
    }

    public function test_validasi_hp_email_nik_sim_dan_dokumen_tetap_tersimpan_sementara_saat_salah_input(): void
    {
        app()->setLocale('id');

        // 1. Kirim form dengan beberapa input biodata salah (termasuk nama mengandung angka), namun berkas KTP, SIM & Surat Keterangan Sehat sudah valid
        $failedResp = $this->from(route('recruitment.public.create'))
            ->post(route('recruitment.public.store'), [
                'name' => 'Dedi 12345', // salah (mengandung angka)
                'username' => 'dedi.coba',
                'phone' => '12345', // salah (bukan 08/628 & < 10 digit)
                'email' => 'dedi@gmail', // salah (tanpa TLD)
                'nik' => '3273012345', // salah (bukan 16 digit)
                'address' => 'Bandung',
                'driver_license_type' => 'SIM A Umum',
                'driver_license_number' => 'ABC123', // salah (bukan 12-16 digit angka)
                'driver_license_expires_at' => now()->addYear()->toDateString(),
                'ktp' => UploadedFile::fake()->image('ktp-draft.jpg'),
                'sim' => UploadedFile::fake()->image('sim-draft.jpg'),
                'surat_sehat' => UploadedFile::fake()->image('sehat-draft.jpg'),
            ]);

        $failedResp->assertSessionHasErrors(['name', 'phone', 'email', 'nik', 'driver_license_number']);

        // Pastikan berkas yang sudah valid diamankan di session draft dan tampil di halaman form
        $this->get(route('recruitment.public.create'))
            ->assertOk()
            ->assertSee('ktp-draft.jpg')
            ->assertSee('sim-draft.jpg')
            ->assertSee('sehat-draft.jpg');

        // 2. User cukup membetulkan field yang salah SAJA tanpa mengunggah ulang berkas
        $this->post(route('recruitment.public.store'), [
            'name' => 'Dedi Coba',
            'username' => 'dedi.coba',
            'phone' => '081299887766',
            'email' => 'dedi.coba@gmail.com',
            'nik' => '3273012345678901',
            'address' => 'Bandung',
            'driver_license_type' => 'SIM A Umum',
            'driver_license_number' => '32731234567890',
            'driver_license_expires_at' => now()->addYear()->toDateString(),
        ])->assertRedirect();

        $app = DriverApplication::where('username', 'dedi.coba')->with('documents')->firstOrFail();
        $this->assertSame('3273012345678901', $app->nik);
        $this->assertCount(3, $app->documents);

        $sehatDoc = $app->documents->firstWhere('document_type', 'surat_sehat');
        $this->assertNotNull($sehatDoc);
        $this->assertSame('Surat Keterangan Sehat', $sehatDoc->typeLabel());
        Storage::disk('local')->assertExists($sehatDoc->path);
        $this->assertEmpty(session('recruitment_draft_docs.self_register'));
    }
}
