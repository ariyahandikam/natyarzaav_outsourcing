<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('leave_requests')) {
            Schema::create('leave_requests', function (Blueprint $table) {
                $table->id();
                $table->string('request_number', 40)->unique();
                $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
                $table->foreignId('submitted_by')->nullable()->constrained('users')->nullOnDelete();
                $table->string('submitted_via', 20)->default('driver'); // driver | admin

                $table->string('type', 20); // izin | sakit | cuti
                $table->date('start_date');
                $table->date('end_date');
                $table->unsignedSmallInteger('total_days')->default(1);
                $table->text('reason');

                $table->string('attachment_path', 255)->nullable();
                $table->string('attachment_mime', 80)->nullable();
                $table->string('attachment_name', 255)->nullable();

                $table->string('status', 25)->default('pending'); // pending | approved | rejected | cancelled
                $table->text('decision_note')->nullable();
                $table->foreignId('decided_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamp('decided_at')->nullable();
                $table->foreignId('cancelled_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamp('cancelled_at')->nullable();
                $table->timestamps();

                $table->index(['user_id', 'start_date', 'end_date']);
                $table->index('status');
                $table->index('type');
            });
        }

        // Pengaturan default kuota bulanan Izin/Sakit/Cuti (PKWT 3 bulan -> default 2x/bulan)
        if (Schema::hasTable('settings') && ! DB::table('settings')->where('key', 'leave_monthly_quota')->exists()) {
            DB::table('settings')->insert([
                'key' => 'leave_monthly_quota',
                'group' => 'attendance',
                'type' => 'integer',
                'value' => '2',
                'label' => 'Kuota Izin & Cuti Driver per Bulan',
                'description' => 'Batas maksimal pengajuan Izin / Sakit / Cuti per driver dalam 1 bulan (default 2 kali untuk masa PKWT 3 bulan). Pengajuan yang ditolak/dibatalkan tidak mengurangi kuota.',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        // Daftarkan permission modul Izin & Cuti secara otomatis saat migrasi
        if (Schema::hasTable('permissions') && Schema::hasTable('roles')) {
            app(PermissionRegistrar::class)->forgetCachedPermissions();

            $viewPerm = Permission::findOrCreate('leaves.view', 'web');
            $managePerm = Permission::findOrCreate('leaves.manage', 'web');

            if ($superAdmin = Role::where('name', 'Super Admin')->first()) {
                $superAdmin->givePermissionTo([$viewPerm, $managePerm]);
            }
            if ($admin = Role::where('name', 'Admin')->first()) {
                $admin->givePermissionTo([$viewPerm, $managePerm]);
            }
            if ($pimpinan = Role::where('name', 'Pimpinan')->first()) {
                $pimpinan->givePermissionTo([$viewPerm]);
            }

            app(PermissionRegistrar::class)->forgetCachedPermissions();
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('leave_requests');

        if (Schema::hasTable('settings')) {
            DB::table('settings')->where('key', 'leave_monthly_quota')->delete();
        }
    }
};
