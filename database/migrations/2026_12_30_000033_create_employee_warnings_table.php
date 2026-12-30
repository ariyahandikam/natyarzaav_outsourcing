<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('employee_warnings', function (Blueprint $table) {
            $table->id();
            $table->string('warning_number', 60)->unique();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->unsignedTinyInteger('level'); // 1 = SP 1, 2 = SP 2, 3 = SP 3
            $table->string('category', 60)->default('absensi');
            $table->string('subject', 180);
            $table->text('description');
            $table->date('incident_date')->nullable();
            $table->date('issued_date');
            $table->date('valid_until');
            $table->string('status', 20)->default('active'); // active | revoked
            $table->string('evidence_path', 255)->nullable();
            $table->string('evidence_mime', 100)->nullable();
            $table->string('evidence_original_name', 255)->nullable();
            $table->boolean('evidence_is_encrypted')->default(true);
            $table->string('signed_document_path', 255)->nullable();
            $table->string('signed_document_mime', 100)->nullable();
            $table->string('signed_document_original_name', 255)->nullable();
            $table->boolean('signed_document_is_encrypted')->default(true);
            $table->foreignId('issued_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('revoked_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('revoked_at')->nullable();
            $table->string('revoke_reason', 500)->nullable();
            $table->timestamps();

            $table->index(['user_id', 'status', 'valid_until'], 'idx_warnings_user_active');
            $table->index(['level', 'status'], 'idx_warnings_level_status');
            $table->index('issued_date', 'idx_warnings_issued_date');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('employee_warnings');
    }
};
