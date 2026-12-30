<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('training_sessions', function (Blueprint $table) {
            $table->id();
            $table->string('code', 40)->unique(); // BMT-2026-001
            $table->string('title', 180);
            $table->string('category', 50)->default('bimtek'); // bimtek | pembinaan | keselamatan | sosialisasi | lainnya
            $table->date('session_date');
            $table->time('start_time')->nullable();
            $table->time('end_time')->nullable();
            $table->string('location', 180);
            $table->string('instructor', 150)->nullable();
            $table->text('description')->nullable();
            $table->string('status', 20)->default('scheduled'); // scheduled | ongoing | completed | cancelled
            $table->string('checkin_code', 12)->unique(); // 6-char uppercase code for driver self check-in
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['session_date', 'status'], 'idx_training_date_status');
            $table->index('category', 'idx_training_category');
        });

        Schema::create('training_attendances', function (Blueprint $table) {
            $table->id();
            $table->foreignId('training_session_id')->constrained('training_sessions')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('status', 20)->default('invited'); // invited | present | excused | absent
            $table->timestamp('checked_in_at')->nullable();
            $table->string('attendance_method', 30)->nullable(); // admin_manual | self_code
            $table->string('notes', 255)->nullable();
            $table->foreignId('marked_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['training_session_id', 'user_id'], 'uniq_training_session_user');
            $table->index(['user_id', 'status'], 'idx_training_att_user_status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('training_attendances');
        Schema::dropIfExists('training_sessions');
    }
};
