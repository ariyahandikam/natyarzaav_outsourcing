<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('user_profiles', function (Blueprint $table) {
            if (! Schema::hasColumn('user_profiles', 'nik')) {
                $table->string('nik', 30)->nullable()->after('user_id');
            }
            if (! Schema::hasColumn('user_profiles', 'birth_place')) {
                $table->string('birth_place', 100)->nullable()->after('gender');
            }
        });

        Schema::table('driver_applications', function (Blueprint $table) {
            if (! Schema::hasColumn('driver_applications', 'nik')) {
                $table->string('nik', 30)->nullable()->after('identity_number');
            }
            if (! Schema::hasColumn('driver_applications', 'birth_place')) {
                $table->string('birth_place', 100)->nullable()->after('gender');
            }
        });

        Schema::table('driver_contracts', function (Blueprint $table) {
            if (! Schema::hasColumn('driver_contracts', 'position_title')) {
                $table->string('position_title', 100)->nullable()->after('contract_type');
            }
            if (! Schema::hasColumn('driver_contracts', 'salary_amount')) {
                $table->unsignedBigInteger('salary_amount')->nullable()->after('route_info');
            }
            if (! Schema::hasColumn('driver_contracts', 'salary_pay_day')) {
                $table->unsignedTinyInteger('salary_pay_day')->nullable()->after('salary_amount');
            }
        });
    }

    public function down(): void
    {
        Schema::table('driver_contracts', function (Blueprint $table) {
            $table->dropColumn(['position_title', 'salary_amount', 'salary_pay_day']);
        });
        Schema::table('driver_applications', function (Blueprint $table) {
            $table->dropColumn(['nik', 'birth_place']);
        });
        Schema::table('user_profiles', function (Blueprint $table) {
            $table->dropColumn(['nik', 'birth_place']);
        });
    }
};
