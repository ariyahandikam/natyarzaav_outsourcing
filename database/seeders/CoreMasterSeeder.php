<?php

namespace Database\Seeders;

use App\Modules\Core\Models\Setting;
use App\Modules\Core\Models\UserCategory;
use Illuminate\Database\Seeder;

class CoreMasterSeeder extends Seeder
{
    public function run(): void
    {
        $categories = [
            [
                'code' => 'karyawan_kantor',
                'name' => 'Karyawan Kantor',
                'description' => 'Pegawai operasional kantor PT Natyarzaav (absensi belum diaktifkan pada tahap ini)',
                'requires_attendance' => false,
                'allow_self_registration' => false,
                'required_document_types' => ['ktp', 'kartu_kobanter'],
                'is_active' => true,
            ],
            [
                'code' => 'pengurus_koperasi',
                'name' => 'Manajemen / Pimpinan',
                'description' => 'Manajemen dan pimpinan PT Natyarzaav',
                'requires_attendance' => false,
                'allow_self_registration' => false,
                'required_document_types' => ['ktp'],
                'is_active' => true,
            ],
            [
                'code' => 'anggota_koperasi',
                'name' => 'Mitra / Personel',
                'description' => 'Mitra terdaftar PT Natyarzaav',
                'requires_attendance' => false,
                'allow_self_registration' => true,
                'required_document_types' => ['ktp', 'kartu_kobanter'],
                'is_active' => true,
            ],
            [
                'code' => 'sopir_angkot',
                'name' => 'Driver',
                'description' => 'Driver operasional PT Natyarzaav — kategori aktif untuk modul absensi',
                'requires_attendance' => true,
                'allow_self_registration' => true,
                'required_document_types' => ['ktp', 'sim', 'kartu_kobanter'],
                'is_active' => true,
            ],
        ];

        foreach ($categories as $category) {
            UserCategory::updateOrCreate(
                ['code' => $category['code']],
                $category
            );
        }

        $settings = [
            ['group' => 'general', 'key' => 'organization_name', 'value' => 'PT. Natyarza Artha Vardhana', 'type' => 'string', 'label' => 'Nama Perusahaan / Organisasi', 'description' => 'Nama resmi yang ditampilkan pada laporan, kontrak, sertifikat, dan antarmuka'],
            ['group' => 'general', 'key' => 'organization_address', 'value' => 'Jl. Santosa Asih III No. 39', 'type' => 'string', 'label' => 'Alamat Perusahaan', 'description' => 'Alamat resmi perusahaan yang dicetak pada kop surat & kontrak PKWT'],
            ['group' => 'general', 'key' => 'organization_city', 'value' => 'Bandung', 'type' => 'string', 'label' => 'Kota Perusahaan', 'description' => 'Nama kota yang dicetak pada bagian tanggal & tanda tangan kontrak'],
            ['group' => 'attendance', 'key' => 'default_radius_meters', 'value' => '100', 'type' => 'integer', 'label' => 'Radius Default Absensi (meter)', 'description' => 'Nilai awal radius saat menambahkan lokasi baru'],
            ['group' => 'attendance', 'key' => 'max_gps_accuracy_meters', 'value' => '50', 'type' => 'integer', 'label' => 'Batas Maksimum Akurasi GPS (meter)', 'description' => 'Bacaan GPS di atas nilai ini ditolak'],
            ['group' => 'attendance', 'key' => 'max_gps_age_seconds', 'value' => '60', 'type' => 'integer', 'label' => 'Usia Maksimum Data GPS (detik)', 'description' => 'Data GPS lebih tua dari nilai ini dianggap basi'],
            ['group' => 'attendance', 'key' => 'max_boundary_retries', 'value' => '2', 'type' => 'integer', 'label' => 'Maksimal Retry GPS Zona Batas', 'description' => 'Jumlah pengambilan ulang lokasi saat di batas radius'],
            ['group' => 'attendance', 'key' => 'boundary_policy', 'value' => 'pending_review', 'type' => 'string', 'label' => 'Kebijakan Zona Batas Setelah Retry', 'description' => 'pending_review atau reject'],
            ['group' => 'attendance', 'key' => 'late_calculation_mode', 'value' => 'after_tolerance', 'type' => 'string', 'label' => 'Mode Hitung Keterlambatan', 'description' => 'from_start (dari jam masuk) atau after_tolerance (setelah lewat toleransi)'],
            ['group' => 'attendance', 'key' => 'enforce_schedule_time_window', 'value' => '1', 'type' => 'boolean', 'label' => 'Batasi Waktu Masuk & Pulang Sesuai Jadwal', 'description' => 'Jika Ya: Absen Masuk baru dibuka sesuai menit buka jadwal (misal 60 mnt sebelum masuk) & Absen Pulang mengikuti kebijakan pulang awal'],
            ['group' => 'attendance', 'key' => 'early_checkout_policy', 'value' => 'block', 'type' => 'string', 'label' => 'Kebijakan Absen Pulang Sebelum Jam Pulang', 'description' => 'block = kunci Absen Pulang sampai jam pulang; pending_review = izinkan pulang awal dengan status Review Admin'],
            ['group' => 'attendance', 'key' => 'temp_password_ttl_hours', 'value' => '48', 'type' => 'integer', 'label' => 'Masa Berlaku Password Sementara (jam)', 'description' => 'Batas waktu login pertama setelah password sementara diterbitkan'],
            ['group' => 'general', 'key' => 'temp_password_mode', 'value' => 'fixed', 'type' => 'string', 'label' => 'Mode Password Sementara Awal', 'description' => 'fixed = gunakan password awal seragam (tetap wajib ganti saat login pertama); random = kode acak 12 karakter'],
            ['group' => 'general', 'key' => 'temp_password_default_value', 'value' => 'Kobanter2026', 'type' => 'string', 'label' => 'Password Awal Seragam (Mode Fixed)', 'description' => 'Digunakan jika Mode Password Sementara = fixed (minimal 8 karakter, otomatis hangus setelah dipakai atau melewati TTL)'],
            ['group' => 'biometric', 'key' => 'face_similarity_threshold', 'value' => '0.65', 'type' => 'float', 'label' => 'Ambang Kemiripan Wajah 1:1 (0-1)', 'description' => 'Dikalibrasi ulang saat PoC'],
            ['group' => 'biometric', 'key' => 'face_liveness_mode', 'value' => 'passive', 'type' => 'string', 'label' => 'Mode Liveness Absensi Harian', 'description' => 'passive = cukup hadap lurus ke kamera (mudah & cepat, tetap pakai anti-spoof pasif + 1:1); active = wajib gerakan kepala terpandu'],
            ['group' => 'biometric', 'key' => 'face_duplicate_warning_threshold', 'value' => '0.62', 'type' => 'float', 'label' => 'Ambang Peringatan Duplikat Wajah 1:N (0-1)', 'description' => 'Registrasi yang melampaui ambang ini ditandai DUPLICATE_SUSPECT untuk review Admin (tetap mendukung override kembar)'],
            ['group' => 'biometric', 'key' => 'face_antispoof_threshold', 'value' => '0.50', 'type' => 'float', 'label' => 'Ambang Anti-Spoofing (0-1)', 'description' => 'Skor minimum anti-spoof pasif'],
            ['group' => 'biometric', 'key' => 'consent_notice_version', 'value' => 'v1.0-2026', 'type' => 'string', 'label' => 'Versi Pemberitahuan Biometrik', 'description' => 'Ubah versi jika teks pemberitahuan UU PDP diperbarui'],
            ['group' => 'biometric', 'key' => 'retention_evidence_days', 'value' => '0', 'type' => 'integer', 'label' => 'Retensi Foto Bukti (hari, 0 = menunggu kebijakan PT Natyarzaav)', 'description' => 'Belum ditetapkan final oleh PT Natyarzaav'],
            ['group' => 'recruitment', 'key' => 'require_contract_for_attendance', 'value' => '0', 'type' => 'boolean', 'label' => 'Wajibkan Kontrak Aktif untuk Absensi Driver', 'description' => 'Aktifkan (Ya) setelah seluruh driver eksisting selesai migrasi kontrak agar driver tanpa kontrak tidak bisa absen'],
            ['group' => 'recruitment', 'key' => 'contract_grace_period_days', 'value' => '7', 'type' => 'integer', 'label' => 'Masa Tenggang Kontrak Kedaluwarsa (hari)', 'description' => '0 = langsung blokir absensi saat kontrak habis; >0 = masuk flag review selama masa tenggang lalu diblokir'],
            ['group' => 'recruitment', 'key' => 'contract_expiry_warning_days', 'value' => '30', 'type' => 'integer', 'label' => 'Peringatan Kontrak Akan Berakhir (hari)', 'description' => 'Menampilkan notifikasi pengingat perpanjangan kontrak H-N sebelum habis'],
            ['group' => 'recruitment', 'key' => 'contract_default_duration_months', 'value' => '3', 'type' => 'integer', 'label' => 'Durasi Default Kontrak PKWT (bulan)', 'description' => 'Durasi bawaan saat membuat kontrak PKWT baru atau perpanjangan (contoh: 3 bulan)'],
            ['group' => 'recruitment', 'key' => 'contract_default_salary', 'value' => '3500000', 'type' => 'integer', 'label' => 'Gaji Bulanan Default PKWT (Rp)', 'description' => 'Nominal gaji bawaan saat membuat draft PKWT (dapat diubah per kontrak)'],
            ['group' => 'recruitment', 'key' => 'contract_default_pay_day', 'value' => '16', 'type' => 'integer', 'label' => 'Tanggal Pembayaran Gaji Default', 'description' => 'Tanggal gajian bulanan bawaan pada Pasal 3 PKWT (1–31)'],
            ['group' => 'recruitment', 'key' => 'certificate_signatory_name', 'value' => 'Zata Amani', 'type' => 'string', 'label' => 'Nama Penanggung Jawab / Penandatangan', 'description' => 'Nama resmi yang dicetak pada bagian PIHAK PERTAMA kontrak PKWT & Sertifikat'],
            ['group' => 'recruitment', 'key' => 'certificate_signatory_title', 'value' => 'Direktur Utama', 'type' => 'string', 'label' => 'Jabatan Penandatangan', 'description' => 'Jabatan resmi penandatangan pada Kontrak PKWT & Sertifikat'],
            ['group' => 'recruitment', 'key' => 'contract_template_clauses', 'value' => "PASAL 1\nJANGKA WAKTU PERJANJIAN\n1. Perjanjian kerja ini berlaku sejak tanggal {effective_from}.\n2. Jangka waktu perjanjian kerja adalah maksimal {duration_months} bulan, yaitu sampai dengan tanggal {effective_until}.\n3. Perjanjian kerja berakhir sesuai tanggal yang telah disepakati, kecuali terdapat kesepakatan lain secara tertulis antara kedua belah pihak.\n4. Perpanjangan perjanjian kerja hanya dapat dilakukan berdasarkan kesepakatan tertulis kedua belah pihak dan sesuai ketentuan peraturan perundang-undangan.\n\nPASAL 2\nJABATAN DAN TUGAS PEKERJAAN\n1. PIHAK KEDUA bekerja pada PIHAK PERTAMA sebagai {position_title}.\n2. PIHAK KEDUA wajib melaksanakan pekerjaan sesuai tugas, tanggung jawab, dan arahan yang diberikan oleh PIHAK PERTAMA.\n3. PIHAK KEDUA wajib menjaga nama baik serta kepentingan perusahaan selama masa kerja.\n\nPASAL 3\nGAJI DAN PEMBAYARAN\n1. PIHAK PERTAMA memberikan gaji kepada PIHAK KEDUA sebesar {salary_formatted} per bulan.\n2. Pembayaran gaji dilakukan setiap tanggal {salary_pay_day} setiap bulannya melalui transfer.\n3. Pembayaran gaji dilakukan sesuai dengan masa kerja dan ketentuan pengupahan yang berlaku.\n4. Hak-hak pekerja lainnya diberikan sesuai ketentuan peraturan perundang-undangan yang berlaku.\n\nPASAL 4\nWAKTU DAN HARI KERJA\n1. Hari dan jam kerja mengikuti ketentuan yang ditetapkan perusahaan sesuai peraturan ketenagakerjaan.\n2. PIHAK KEDUA wajib mematuhi jadwal kerja yang telah ditentukan.\n3. Apabila terdapat pekerjaan lembur, pelaksanaannya mengikuti ketentuan peraturan perundang-undangan yang berlaku.\n\nPASAL 5\nHAK DAN KEWAJIBAN\n1. PIHAK PERTAMA berkewajiban memberikan gaji dan hak-hak pekerja sesuai perjanjian serta peraturan yang berlaku.\n2. PIHAK PERTAMA berhak memberikan arahan dan melakukan evaluasi terhadap hasil pekerjaan.\n3. PIHAK KEDUA berhak menerima gaji dan hak-hak ketenagakerjaan sesuai ketentuan yang berlaku.\n4. PIHAK KEDUA berkewajiban menjalankan pekerjaan dengan penuh tanggung jawab, disiplin, dan profesional.\n\nPASAL 6\nPENGAKHIRAN HUBUNGAN KERJA\n1. Hubungan kerja berakhir setelah jangka waktu perjanjian selesai.\n2. Pengakhiran hubungan kerja sebelum masa perjanjian berakhir harus mengikuti ketentuan peraturan perundang-undangan yang berlaku.\n3. Apabila terjadi pengakhiran hubungan kerja, hak dan kewajiban masing-masing pihak diselesaikan sesuai ketentuan hukum yang berlaku.\n\nPASAL 7\nPENYELESAIAN PERSELISIHAN\nApabila terjadi perselisihan dalam pelaksanaan perjanjian ini, kedua belah pihak sepakat untuk menyelesaikannya terlebih dahulu melalui musyawarah dan mufakat. Apabila tidak tercapai kesepakatan, penyelesaian dilakukan sesuai ketentuan hukum yang berlaku di Indonesia.\n\nPASAL 8\nPENUTUP\n1. Perjanjian ini dibuat atas dasar kesepakatan bersama tanpa adanya paksaan dari pihak mana pun.\n2. Hal-hal yang belum diatur dalam perjanjian ini akan disepakati kemudian secara tertulis oleh kedua belah pihak.\n3. Perjanjian ini dibuat dalam 2 (dua) rangkap, masing-masing memiliki kekuatan hukum yang sama, dan ditandatangani oleh kedua belah pihak.", 'type' => 'text', 'label' => 'Template Pasal Kontrak PKWT', 'description' => 'Teks pasal standar PKWT (mendukung placeholder {effective_from}, {effective_until}, {duration_months}, {position_title}, {salary_formatted}, {salary_pay_day})'],
        ];

        foreach ($settings as $setting) {
            Setting::updateOrCreate(['key' => $setting['key']], $setting);
        }
    }
}
