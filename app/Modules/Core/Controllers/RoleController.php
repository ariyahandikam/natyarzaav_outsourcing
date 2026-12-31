<?php

namespace App\Modules\Core\Controllers;

use App\Http\Controllers\Controller;
use App\Support\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RoleController extends Controller
{
    public function index(Request $request): View
    {
        $roles = Role::with('permissions')
            ->withCount('users')
            ->orderByRaw("CASE name WHEN 'Admin' THEN 1 WHEN 'Pimpinan' THEN 2 WHEN 'Pengguna' THEN 3 WHEN 'Super Admin' THEN 4 ELSE 5 END")
            ->orderBy('name')
            ->get();

        $modules = self::moduleCatalog();

        $roleDescriptions = [
            'Super Admin' => 'Pemilik kendali penuh atas seluruh modul, data, dan pengaturan hak akses sistem.',
            'Admin' => 'Pengelola operasional harian: driver, pengguna, rekrutmen, kontrak, jadwal, lokasi, dan review absensi.',
            'Pimpinan' => 'Pemantau ringkasan eksekutif, kehadiran harian, laporan absensi, serta data kemitraan.',
            'Pengguna' => 'Akun operasional Mitra Driver / anggota untuk absensi harian, registrasi wajah, dan akses sertifikat.',
        ];

        $roleModuleStates = [];
        $roleActiveCounts = [];

        foreach ($roles as $role) {
            $states = [];
            $activeCount = 0;

            foreach ($modules as $key => $module) {
                $state = $role->name === 'Super Admin'
                    ? ($module['type'] === 'level' ? 'manage' : 'on')
                    : self::resolveModuleState($role, $module);

                $states[$key] = $state;

                if ($state !== 'off' && $state !== 'none') {
                    $activeCount++;
                }
            }

            $roleModuleStates[$role->id] = $states;
            $roleActiveCounts[$role->id] = $activeCount;
        }

        $requestedRole = (string) $request->query('role', '');
        $activeRole = $roles->firstWhere('name', $requestedRole) ?? $roles->first();

        return view('core.roles.index', compact(
            'roles',
            'activeRole',
            'modules',
            'roleDescriptions',
            'roleModuleStates',
            'roleActiveCounts'
        ));
    }

    public function update(Request $request, Role $role): RedirectResponse
    {
        if ($role->name === 'Super Admin') {
            return redirect()
                ->route('roles.index', ['role' => $role->name])
                ->with('warning', 'Super Admin selalu memiliki akses penuh ke seluruh modul sistem.');
        }

        $modules = self::moduleCatalog();
        $rules = ['modules' => ['nullable', 'array']];

        foreach ($modules as $key => $module) {
            if ($module['type'] === 'level') {
                $rules["modules.{$key}"] = ['nullable', 'string', 'in:none,view,manage'];
            } else {
                $rules["modules.{$key}"] = ['nullable', 'string', 'in:on,off,1,0'];
            }
        }

        $validated = $request->validate($rules);
        $submitted = $validated['modules'] ?? [];

        $existingPermissions = Permission::pluck('name')->flip();
        $resolvedPermissions = [];
        $newModuleSummary = [];

        foreach ($modules as $key => $module) {
            if ($module['type'] === 'level') {
                $level = $submitted[$key] ?? 'none';
                $newModuleSummary[$key] = $level;
                $perms = $module['levels'][$level]['permissions'] ?? [];
            } else {
                $isOn = in_array((string) ($submitted[$key] ?? 'off'), ['on', '1'], true);
                $newModuleSummary[$key] = $isOn ? 'on' : 'off';
                $perms = $isOn ? $module['permissions'] : [];
            }

            foreach ($perms as $perm) {
                if ($perm !== 'roles.manage' && $existingPermissions->has($perm)) {
                    $resolvedPermissions[] = $perm;
                }
            }
        }

        $resolvedPermissions = array_values(array_unique($resolvedPermissions));
        $oldPermissions = $role->permissions->pluck('name')->values()->all();

        $role->syncPermissions($resolvedPermissions);
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        AuditLogger::log(
            'core',
            'role.permissions_updated',
            $role,
            ['permissions' => $oldPermissions],
            ['modules' => $newModuleSummary, 'permissions' => $resolvedPermissions]
        );

        return redirect()
            ->route('roles.index', ['role' => $role->name])
            ->with('success', "Hak akses modul untuk role {$role->name} berhasil diperbarui.");
    }

    /**
     * Katalog modul operasional KOBANTER yang dipetakan ke permission teknis Spatie.
     * Akses 'roles.manage' (Hak Akses Role) dikunci khusus untuk Super Admin.
     *
     * @return array<string, array<string, mixed>>
     */
    public static function moduleCatalog(): array
    {
        return [
            'dashboard' => [
                'name' => 'Dashboard',
                'icon' => 'bi-grid-1x2',
                'group' => 'Utama',
                'desc' => 'Ringkasan halaman utama sesuai tingkat pemantauan role.',
                'type' => 'level',
                'levels' => [
                    'none' => [
                        'label' => 'Standar',
                        'permissions' => [],
                    ],
                    'view' => [
                        'label' => 'Eksekutif',
                        'permissions' => ['dashboard.executive'],
                    ],
                    'manage' => [
                        'label' => 'Operasional',
                        'permissions' => ['dashboard.admin'],
                    ],
                ],
            ],
            'drivers' => [
                'name' => 'Manajemen Driver',
                'icon' => 'bi-truck-front',
                'group' => 'Pengguna & Driver',
                'desc' => 'Tambah, ubah, dan kelola data profil mitra driver angkot.',
                'type' => 'toggle',
                'permissions' => ['drivers.manage'],
            ],
            'users' => [
                'name' => 'Manajemen Pengguna',
                'icon' => 'bi-people',
                'group' => 'Pengguna & Driver',
                'desc' => 'Kelola akun pengguna, kategori, reset password, dan antrean pendaftaran mandiri.',
                'type' => 'toggle',
                'permissions' => [
                    'users.view',
                    'users.create',
                    'users.update',
                    'users.toggle-status',
                    'users.reset-password',
                    'categories.manage',
                    'registrations.view',
                    'registrations.view-documents',
                    'registrations.approve',
                ],
            ],
            'warnings' => [
                'name' => 'Surat Peringatan (SP 1–3)',
                'icon' => 'bi-exclamation-triangle',
                'group' => 'Pengguna & Driver',
                'desc' => 'Penerbitan, pencetakan, riwayat, dan pencabutan Surat Peringatan 1, 2, dan 3 pegawai/driver.',
                'type' => 'level',
                'levels' => [
                    'none' => [
                        'label' => 'Nonaktif',
                        'permissions' => [],
                    ],
                    'view' => [
                        'label' => 'Lihat Saja',
                        'permissions' => ['warnings.view'],
                    ],
                    'manage' => [
                        'label' => 'Kelola',
                        'permissions' => ['warnings.view', 'warnings.manage'],
                    ],
                ],
            ],
            'bpjs' => [
                'name' => 'BPJS Kesehatan & Ketenagakerjaan',
                'icon' => 'bi-heart-pulse',
                'group' => 'Pengguna & Driver',
                'desc' => 'Pendataan status kepesertaan BPJS Kesehatan & BPJS Ketenagakerjaan (JKK/JKM), arsip kartu, dan export rekap.',
                'type' => 'level',
                'levels' => [
                    'none' => [
                        'label' => 'Nonaktif',
                        'permissions' => [],
                    ],
                    'view' => [
                        'label' => 'Lihat Saja',
                        'permissions' => ['bpjs.view'],
                    ],
                    'manage' => [
                        'label' => 'Kelola',
                        'permissions' => ['bpjs.view', 'bpjs.manage'],
                    ],
                ],
            ],
            'training' => [
                'name' => 'Bimtek & Pembinaan',
                'icon' => 'bi-mortarboard',
                'group' => 'Pengguna & Driver',
                'desc' => 'Jadwal pembinaan/bimtek, absensi peserta (checklist & kode/QR), cetak daftar hadir, dan rekap keaktifan.',
                'type' => 'level',
                'levels' => [
                    'none' => [
                        'label' => 'Nonaktif',
                        'permissions' => [],
                    ],
                    'view' => [
                        'label' => 'Lihat Saja',
                        'permissions' => ['training.view'],
                    ],
                    'manage' => [
                        'label' => 'Kelola',
                        'permissions' => ['training.view', 'training.manage'],
                    ],
                ],
            ],
            'equipment' => [
                'name' => 'Kelengkapan Driver',
                'icon' => 'bi-bag-check',
                'group' => 'Pengguna & Driver',
                'desc' => 'Pendataan ID Card, Seragam Kerja, KIP, item kelengkapan kustom, cetak tanda terima A4, dan export rekap.',
                'type' => 'level',
                'levels' => [
                    'none' => [
                        'label' => 'Nonaktif',
                        'permissions' => [],
                    ],
                    'view' => [
                        'label' => 'Lihat Saja',
                        'permissions' => ['equipment.view'],
                    ],
                    'manage' => [
                        'label' => 'Kelola',
                        'permissions' => ['equipment.view', 'equipment.manage'],
                    ],
                ],
            ],
            'kasuistis' => [
                'name' => 'Kasuistis (Penanganan Kecelakaan)',
                'icon' => 'bi-car-front',
                'group' => 'Pengguna & Driver',
                'desc' => 'Penanganan insiden kecelakaan, rincian biaya kerusakan, mekanisme pembiayaan/talangan, cicilan, dan Berita Acara A4.',
                'type' => 'level',
                'levels' => [
                    'none' => [
                        'label' => 'Nonaktif',
                        'permissions' => [],
                    ],
                    'view' => [
                        'label' => 'Lihat Saja',
                        'permissions' => ['kasuistis.view'],
                    ],
                    'manage' => [
                        'label' => 'Kelola',
                        'permissions' => ['kasuistis.view', 'kasuistis.manage'],
                    ],
                ],
            ],
            'helpdesk' => [
                'name' => 'Helpdesk Driver',
                'icon' => 'bi-headset',
                'group' => 'Pengguna & Driver',
                'desc' => 'Pelaporan permasalahan/kendala driver di lapangan, balasan dua arah, status penanganan, dan export rekap.',
                'type' => 'level',
                'levels' => [
                    'none' => [
                        'label' => 'Nonaktif',
                        'permissions' => [],
                    ],
                    'view' => [
                        'label' => 'Lihat Saja',
                        'permissions' => ['helpdesk.view'],
                    ],
                    'manage' => [
                        'label' => 'Kelola',
                        'permissions' => ['helpdesk.view', 'helpdesk.manage'],
                    ],
                ],
            ],
            'announcements' => [
                'name' => 'Berita & Acara',
                'icon' => 'bi-megaphone',
                'group' => 'Pengguna & Driver',
                'desc' => 'Pengumuman resmi, informasi operasional, serta agenda acara yang tampil di Beranda Driver.',
                'type' => 'level',
                'levels' => [
                    'none' => [
                        'label' => 'Nonaktif',
                        'permissions' => [],
                    ],
                    'view' => [
                        'label' => 'Lihat Saja',
                        'permissions' => ['announcements.view'],
                    ],
                    'manage' => [
                        'label' => 'Kelola',
                        'permissions' => ['announcements.view', 'announcements.manage'],
                    ],
                ],
            ],
            'leaves' => [
                'name' => 'Perizinan & Cuti',
                'icon' => 'bi-calendar2-minus',
                'group' => 'Pengguna & Driver',
                'desc' => 'Pengajuan izin, sakit, dan cuti driver, persetujuan admin, kuota bulanan, serta export Excel.',
                'type' => 'level',
                'levels' => [
                    'none' => [
                        'label' => 'Nonaktif',
                        'permissions' => [],
                    ],
                    'view' => [
                        'label' => 'Lihat Saja',
                        'permissions' => ['leaves.view'],
                    ],
                    'manage' => [
                        'label' => 'Kelola',
                        'permissions' => ['leaves.view', 'leaves.manage'],
                    ],
                ],
            ],
            'recruitment' => [
                'name' => 'Recruitment Driver',
                'icon' => 'bi-person-plus',
                'group' => 'Kemitraan Driver',
                'desc' => 'Daftar calon mitra driver, berkas KTP/SIM, revisi dokumen, dan proses seleksi.',
                'type' => 'level',
                'levels' => [
                    'none' => [
                        'label' => 'Nonaktif',
                        'permissions' => [],
                    ],
                    'view' => [
                        'label' => 'Lihat Saja',
                        'permissions' => ['recruitment.view'],
                    ],
                    'manage' => [
                        'label' => 'Kelola',
                        'permissions' => ['recruitment.view', 'recruitment.manage'],
                    ],
                ],
            ],
            'contracts_certificates' => [
                'name' => 'Kontrak & Sertifikat Mitra',
                'icon' => 'bi-file-earmark-text',
                'group' => 'Kemitraan Driver',
                'desc' => 'Perjanjian kemitraan, cetak draft kontrak, perpanjangan, dan sertifikat resmi ber-QR.',
                'type' => 'level',
                'levels' => [
                    'none' => [
                        'label' => 'Nonaktif',
                        'permissions' => [],
                    ],
                    'view' => [
                        'label' => 'Lihat Saja',
                        'permissions' => ['contracts.view', 'certificates.view'],
                    ],
                    'manage' => [
                        'label' => 'Kelola',
                        'permissions' => ['contracts.view', 'contracts.manage', 'certificates.view', 'certificates.manage'],
                    ],
                ],
            ],
            'locations' => [
                'name' => 'Lokasi Absensi',
                'icon' => 'bi-geo-alt',
                'group' => 'Lokasi & Jadwal',
                'desc' => 'Pengelolaan titik koordinat GPS, radius pangkalan, dan penugasan lokasi driver.',
                'type' => 'toggle',
                'permissions' => ['attendance.locations.manage'],
            ],
            'schedules' => [
                'name' => 'Jadwal Kerja',
                'icon' => 'bi-calendar-week',
                'group' => 'Lokasi & Jadwal',
                'desc' => 'Pengaturan master jadwal kerja harian dan penugasan jadwal ke driver.',
                'type' => 'toggle',
                'permissions' => ['attendance.schedules.manage'],
            ],
            'attendance_self' => [
                'name' => 'Absensi Mandiri Driver',
                'icon' => 'bi-fingerprint',
                'group' => 'Presensi',
                'desc' => 'Check-in/out dari HP, melihat jadwal & riwayat sendiri, koreksi, dan registrasi wajah.',
                'type' => 'toggle',
                'permissions' => [
                    'attendance.clock',
                    'attendance.correction.request',
                    'attendance.face.enroll',
                ],
            ],
            'attendance_monitoring' => [
                'name' => 'Monitoring & Laporan Absensi',
                'icon' => 'bi-activity',
                'group' => 'Presensi',
                'desc' => 'Pemantauan kehadiran harian secara langsung serta cetak dan ekspor laporan Excel.',
                'type' => 'toggle',
                'permissions' => [
                    'attendance.monitor',
                    'attendance.reports',
                ],
            ],
            'attendance_review_face' => [
                'name' => 'Review Absensi & Verifikasi Wajah',
                'icon' => 'bi-clipboard-check',
                'group' => 'Presensi',
                'desc' => 'Tinjau zona batas, proses koreksi absensi, serta setujui atau cabut data wajah driver.',
                'type' => 'toggle',
                'permissions' => [
                    'attendance.review',
                    'attendance.correction.approve',
                    'attendance.correction.manual',
                    'attendance.face.approve',
                    'attendance.face.view-biometric',
                    'attendance.face.revoke',
                ],
            ],
            'system_settings' => [
                'name' => 'Pengaturan Sistem & Audit Log',
                'icon' => 'bi-sliders',
                'group' => 'Sistem',
                'desc' => 'Konfigurasi parameter aplikasi dan pemantauan catatan aktivitas sistem (Audit Log).',
                'type' => 'toggle',
                'permissions' => [
                    'settings.manage',
                    'audit.view',
                ],
            ],
        ];
    }

    /**
     * Menentukan status modul saat ini berdasarkan permission yang dimiliki role.
     *
     * @param  array<string, mixed>  $module
     */
    private static function resolveModuleState(Role $role, array $module): string
    {
        $rolePerms = $role->permissions->pluck('name')->all();

        if ($module['type'] === 'level') {
            $managePerms = $module['levels']['manage']['permissions'] ?? [];
            $viewPerms = $module['levels']['view']['permissions'] ?? [];

            if (! empty($managePerms) && empty(array_diff($managePerms, $rolePerms))) {
                return 'manage';
            }

            if (! empty($viewPerms) && ! empty(array_intersect($viewPerms, $rolePerms))) {
                return 'view';
            }

            return 'none';
        }

        $modulePerms = $module['permissions'] ?? [];

        return ! empty(array_intersect($modulePerms, $rolePerms)) ? 'on' : 'off';
    }
}
