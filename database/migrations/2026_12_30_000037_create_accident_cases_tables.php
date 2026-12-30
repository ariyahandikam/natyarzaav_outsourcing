<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('accident_cases', function (Blueprint $table) {
            $table->id();
            $table->string('case_number', 40)->unique();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('reported_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('reported_via', 20)->default('admin'); // admin | driver

            $table->dateTime('incident_at');
            $table->string('location', 255);
            $table->string('vehicle_plate', 40)->nullable();
            $table->string('route_info', 120)->nullable();
            $table->string('severity', 20)->default('minor'); // minor | moderate | severe
            $table->string('status', 30)->default('reported'); // reported | investigating | in_repair | financing | closed
            $table->string('fault_party', 30)->default('investigating'); // investigating | driver | third_party | force_majeure | shared

            $table->string('summary', 200);
            $table->text('chronology');
            $table->text('damage_description')->nullable();
            $table->string('injury_info', 255)->nullable();
            $table->text('third_party_info')->nullable();
            $table->string('police_report_number', 80)->nullable();

            $table->boolean('bpjs_jkk_claimed')->default(false);
            $table->string('bpjs_jkk_note', 255)->nullable();

            $table->string('evidence_photo_path', 255)->nullable();
            $table->string('evidence_photo_mime', 80)->nullable();
            $table->string('evidence_photo_name', 255)->nullable();

            // Rekap biaya & mekanisme pembiayaan / talangan
            $table->unsignedBigInteger('total_cost')->default(0);
            $table->string('financing_scheme', 30)->default('undecided');
            // undecided | company_full | driver_full | company_advance | insurance_jkk | third_party | shared
            $table->unsignedBigInteger('company_share')->default(0);
            $table->unsignedBigInteger('insurance_share')->default(0);
            $table->unsignedBigInteger('third_party_share')->default(0);
            $table->unsignedBigInteger('driver_share')->default(0);
            $table->unsignedBigInteger('advance_amount')->default(0);
            $table->unsignedBigInteger('repaid_amount')->default(0);
            $table->string('advance_status', 30)->default('none');
            // none | pending_disbursement | outstanding | partial | paid_off | waived
            $table->date('advance_disbursed_at')->nullable();
            $table->string('installment_plan_note', 255)->nullable();

            $table->text('resolution_notes')->nullable();
            $table->foreignId('handled_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('closed_at')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'incident_at']);
            $table->index('status');
            $table->index('advance_status');
            $table->index('financing_scheme');
        });

        Schema::create('accident_cost_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('accident_case_id')->constrained('accident_cases')->cascadeOnDelete();
            $table->string('category', 40); // repair | third_party | medical | towing | admin_legal | other
            $table->string('description', 255);
            $table->string('vendor_name', 150)->nullable();
            $table->unsignedBigInteger('amount');
            $table->date('cost_date')->nullable();
            $table->string('receipt_path', 255)->nullable();
            $table->string('receipt_mime', 80)->nullable();
            $table->string('receipt_name', 255)->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('accident_repayments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('accident_case_id')->constrained('accident_cases')->cascadeOnDelete();
            $table->date('paid_date');
            $table->unsignedBigInteger('amount');
            $table->string('method', 30)->default('salary_deduction'); // salary_deduction | cash | transfer | other
            $table->string('reference_note', 255)->nullable();
            $table->string('proof_path', 255)->nullable();
            $table->string('proof_mime', 80)->nullable();
            $table->string('proof_name', 255)->nullable();
            $table->foreignId('recorded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('accident_repayments');
        Schema::dropIfExists('accident_cost_items');
        Schema::dropIfExists('accident_cases');
    }
};
