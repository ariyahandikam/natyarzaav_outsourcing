<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('driver_tickets', function (Blueprint $table) {
            $table->id();
            $table->string('ticket_number', 40)->unique();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('submitted_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('submitted_via', 20)->default('driver'); // driver | admin

            $table->string('category', 40); // fleet | route_passenger | admin_hr | app_attendance | other
            $table->string('priority', 20)->default('medium'); // low | medium | urgent
            $table->string('status', 25)->default('open'); // open | in_progress | resolved | rejected

            $table->string('subject', 200);
            $table->text('description');
            $table->string('location', 255)->nullable();
            $table->string('vehicle_plate', 40)->nullable();

            $table->string('attachment_path', 255)->nullable();
            $table->string('attachment_mime', 80)->nullable();
            $table->string('attachment_name', 255)->nullable();

            $table->foreignId('assigned_to')->nullable()->constrained('users')->nullOnDelete();
            $table->text('resolution_note')->nullable();
            $table->timestamp('resolved_at')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'created_at']);
            $table->index('status');
            $table->index('category');
            $table->index('priority');
        });

        Schema::create('driver_ticket_replies', function (Blueprint $table) {
            $table->id();
            $table->foreignId('driver_ticket_id')->constrained('driver_tickets')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->boolean('is_staff')->default(false);
            $table->text('message');
            $table->string('attachment_path', 255)->nullable();
            $table->string('attachment_mime', 80)->nullable();
            $table->string('attachment_name', 255)->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('driver_ticket_replies');
        Schema::dropIfExists('driver_tickets');
    }
};
