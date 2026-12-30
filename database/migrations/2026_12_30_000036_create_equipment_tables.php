<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('equipment_items', function (Blueprint $table) {
            $table->id();
            $table->string('code', 40)->unique();
            $table->string('name', 120);
            $table->boolean('has_size')->default(false);
            $table->boolean('has_number')->default(false);
            $table->boolean('has_expiry')->default(false);
            $table->boolean('is_required')->default(true);
            $table->boolean('is_active')->default(true);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('employee_equipments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('equipment_item_id')->constrained('equipment_items')->cascadeOnDelete();
            $table->string('status', 20)->default('not_issued'); // not_issued | issued | damaged_lost | returned
            $table->string('item_number', 80)->nullable();
            $table->string('size', 20)->nullable();
            $table->unsignedSmallInteger('quantity')->default(1);
            $table->date('issued_date')->nullable();
            $table->date('expires_at')->nullable();
            $table->date('returned_date')->nullable();
            $table->string('notes', 255)->nullable();
            $table->string('receipt_photo_path', 255)->nullable();
            $table->string('receipt_photo_mime', 100)->nullable();
            $table->string('receipt_photo_original_name', 255)->nullable();
            $table->boolean('receipt_photo_is_encrypted')->default(true);
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['user_id', 'equipment_item_id'], 'uniq_emp_equipment_item');
            $table->index(['equipment_item_id', 'status'], 'idx_emp_equipment_status');
        });

        // Isi 3 item kelengkapan bawaan (ID Card, Seragam Kerja, KIP) secara otomatis
        $now = now();
        DB::table('equipment_items')->insert([
            [
                'code' => 'id_card',
                'name' => 'ID Card',
                'has_size' => false,
                'has_number' => true,
                'has_expiry' => false,
                'is_required' => true,
                'is_active' => true,
                'sort_order' => 1,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'code' => 'seragam',
                'name' => 'Seragam Kerja',
                'has_size' => true,
                'has_number' => false,
                'has_expiry' => false,
                'is_required' => true,
                'is_active' => true,
                'sort_order' => 2,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'code' => 'kip',
                'name' => 'KIP (Kartu Identitas Pengemudi)',
                'has_size' => false,
                'has_number' => true,
                'has_expiry' => true,
                'is_required' => true,
                'is_active' => true,
                'sort_order' => 3,
                'created_at' => $now,
                'updated_at' => $now,
            ],
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('employee_equipments');
        Schema::dropIfExists('equipment_items');
    }
};
