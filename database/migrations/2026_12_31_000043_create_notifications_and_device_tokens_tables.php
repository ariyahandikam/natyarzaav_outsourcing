<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('app_notifications')) {
            Schema::create('app_notifications', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
                $table->string('category', 30)->default('general'); // warning | announcement | training | leave | helpdesk | kasuistis | general
                $table->string('title', 160);
                $table->string('body', 500);
                $table->string('url', 500)->nullable();
                $table->string('icon', 60)->default('bi-bell-fill');
                $table->string('color', 20)->default('primary'); // primary | success | warning | danger | info
                $table->timestamp('read_at')->nullable();
                $table->timestamps();

                $table->index(['user_id', 'read_at', 'created_at']);
                $table->index('category');
            });
        }

        if (! Schema::hasTable('user_device_tokens')) {
            Schema::create('user_device_tokens', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
                $table->string('token', 255)->unique();
                $table->string('platform', 20)->default('android');
                $table->string('app_version', 30)->nullable();
                $table->timestamp('last_seen_at')->nullable();
                $table->timestamps();

                $table->index(['user_id', 'platform']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('user_device_tokens');
        Schema::dropIfExists('app_notifications');
    }
};
