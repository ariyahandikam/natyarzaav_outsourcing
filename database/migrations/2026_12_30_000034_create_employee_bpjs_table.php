<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('employee_bpjs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained('users')->cascadeOnDelete();

            // BPJS Kesehatan (JKN-KIS)
            $table->string('health_status', 20)->default('not_registered'); // not_registered | in_progress | active | inactive
            $table->string('health_number', 40)->nullable();
            $table->string('health_class', 20)->nullable(); // Kelas 1 | Kelas 2 | Kelas 3
            $table->date('health_active_since')->nullable();
            $table->string('health_card_path', 255)->nullable();
            $table->string('health_card_mime', 100)->nullable();
            $table->string('health_card_original_name', 255)->nullable();
            $table->boolean('health_card_is_encrypted')->default(true);

            // BPJS Ketenagakerjaan (JKK, JKM, JHT, JP, JKP)
            $table->string('employment_status', 20)->default('not_registered'); // not_registered | in_progress | active | inactive
            $table->string('employment_number', 40)->nullable();
            $table->json('employment_programs')->nullable();
            $table->date('employment_active_since')->nullable();
            $table->string('employment_card_path', 255)->nullable();
            $table->string('employment_card_mime', 100)->nullable();
            $table->string('employment_card_original_name', 255)->nullable();
            $table->boolean('employment_card_is_encrypted')->default(true);

            $table->text('notes')->nullable();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index('health_status', 'idx_bpjs_health_status');
            $table->index('employment_status', 'idx_bpjs_employment_status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('employee_bpjs');
    }
};
