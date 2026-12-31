<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RolePermissionSeeder extends Seeder
{
    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $permissions = [
            // Dashboard
            'dashboard.admin',
            'dashboard.executive',

            // Core — Users & Categories & Registrations
            'users.view',
            'users.create',
            'users.update',
            'users.toggle-status',
            'users.reset-password',
            'drivers.manage',
            'categories.manage',
            'registrations.view',
            'registrations.view-documents',
            'registrations.approve',

            // Core — Surat Peringatan (SP 1, SP 2, SP 3)
            'warnings.view',
            'warnings.manage',

            // Core — BPJS Kesehatan & Ketenagakerjaan (JKK)
            'bpjs.view',
            'bpjs.manage',

            // Core — Bimtek & Pembinaan Pegawai
            'training.view',
            'training.manage',

            // Core — Kelengkapan Driver (ID Card, Seragam, KIP, dll.)
            'equipment.view',
            'equipment.manage',

            // Core — Kasuistis (Penanganan Kecelakaan, Biaya Kerusakan & Talangan)
            'kasuistis.view',
            'kasuistis.manage',

            // Core — Helpdesk Driver (Pelaporan Permasalahan & Kendala Driver)
            'helpdesk.view',
            'helpdesk.manage',

            // Core — Berita & Acara (Pengumuman & Agenda Driver)
            'announcements.view',
            'announcements.manage',

            // Core — Perizinan & Cuti (Izin, Sakit, Cuti)
            'leaves.view',
            'leaves.manage',

            // Core — Roles, Settings, Audit
            'roles.manage',
            'settings.manage',
            'audit.view',

            // Attendance — Master
            'attendance.locations.manage',
            'attendance.schedules.manage',

            // Attendance — Biometrics
            'attendance.face.enroll',
            'attendance.face.approve',
            'attendance.face.view-biometric',
            'attendance.face.revoke',

            // Attendance — Operational
            'attendance.clock',
            'attendance.monitor',
            'attendance.review',
            'attendance.reports',
            'attendance.correction.request',
            'attendance.correction.approve',
            'attendance.correction.manual',

            // Recruitment, Kontrak & Sertifikat Mitra Driver
            'recruitment.view',
            'recruitment.manage',
            'contracts.view',
            'contracts.manage',
            'certificates.view',
            'certificates.manage',
        ];

        foreach ($permissions as $permission) {
            Permission::findOrCreate($permission, 'web');
        }

        $superAdmin = Role::findOrCreate('Super Admin', 'web');
        $superAdmin->syncPermissions($permissions);

        $admin = Role::findOrCreate('Admin', 'web');
        $admin->syncPermissions([
            'dashboard.admin',
            'users.view',
            'users.create',
            'users.update',
            'users.toggle-status',
            'users.reset-password',
            'drivers.manage',
            'categories.manage',
            'registrations.view',
            'registrations.view-documents',
            'registrations.approve',
            'warnings.view',
            'warnings.manage',
            'bpjs.view',
            'bpjs.manage',
            'training.view',
            'training.manage',
            'equipment.view',
            'equipment.manage',
            'kasuistis.view',
            'kasuistis.manage',
            'helpdesk.view',
            'helpdesk.manage',
            'announcements.view',
            'announcements.manage',
            'leaves.view',
            'leaves.manage',
            'settings.manage',
            'audit.view',
            'attendance.locations.manage',
            'attendance.schedules.manage',
            'attendance.face.approve',
            'attendance.face.view-biometric',
            'attendance.face.revoke',
            'attendance.monitor',
            'attendance.review',
            'attendance.reports',
            'attendance.correction.approve',
            'attendance.correction.manual',
            'recruitment.view',
            'recruitment.manage',
            'contracts.view',
            'contracts.manage',
            'certificates.view',
            'certificates.manage',
        ]);

        $pimpinan = Role::findOrCreate('Pimpinan', 'web');
        $pimpinan->syncPermissions([
            'dashboard.executive',
            'attendance.monitor',
            'attendance.reports',
            'recruitment.view',
            'contracts.view',
            'certificates.view',
            'warnings.view',
            'bpjs.view',
            'training.view',
            'equipment.view',
            'kasuistis.view',
            'helpdesk.view',
            'announcements.view',
            'leaves.view',
        ]);

        $pengguna = Role::findOrCreate('Pengguna', 'web');
        $pengguna->syncPermissions([
            'attendance.face.enroll',
            'attendance.clock',
            'attendance.correction.request',
        ]);

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}
