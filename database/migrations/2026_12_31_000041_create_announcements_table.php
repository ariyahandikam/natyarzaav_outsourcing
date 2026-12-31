<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('announcements')) {
            Schema::create('announcements', function (Blueprint $table) {
                $table->id();
                $table->string('title', 180);
                $table->string('category', 30)->default('pengumuman'); // pengumuman | acara | operasional | penting
                $table->text('body');
                $table->date('event_date')->nullable();
                $table->string('event_time', 30)->nullable();
                $table->string('event_location', 180)->nullable();
                $table->string('image_path', 255)->nullable();
                $table->string('image_mime', 80)->nullable();
                $table->string('attachment_path', 255)->nullable();
                $table->string('attachment_mime', 80)->nullable();
                $table->string('attachment_name', 255)->nullable();
                $table->string('external_url', 500)->nullable();
                $table->boolean('is_pinned')->default(false);
                $table->string('status', 20)->default('published'); // draft | published
                $table->timestamp('published_at')->nullable();
                $table->date('expires_at')->nullable();
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();

                $table->index(['status', 'is_pinned', 'published_at']);
                $table->index(['category', 'status']);
                $table->index('expires_at');
            });
        }

        // Daftarkan permission modul Berita & Acara secara otomatis saat migrasi
        if (Schema::hasTable('permissions') && Schema::hasTable('roles')) {
            app(PermissionRegistrar::class)->forgetCachedPermissions();

            $viewPerm = Permission::findOrCreate('announcements.view', 'web');
            $managePerm = Permission::findOrCreate('announcements.manage', 'web');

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
        Schema::dropIfExists('announcements');
    }
};
