<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('attendance_geo_preflights', function (Blueprint $table) {
            if (! Schema::hasColumn('attendance_geo_preflights', 'client_source')) {
                $table->string('client_source', 20)->default('web')->after('action');
            }
            if (! Schema::hasColumn('attendance_geo_preflights', 'is_mock_location')) {
                $table->boolean('is_mock_location')->default(false)->after('client_source');
            }
        });

        $now = now();
        $defaults = [
            [
                'key' => 'mobile_attendance_policy',
                'group' => 'attendance',
                'type' => 'string',
                'value' => 'allow_all',
                'label' => 'Kebijakan Absensi Aplikasi Android (Anti-Fake-GPS)',
                'description' => 'allow_all: bebas (APK tetap blokir Fake GPS); hybrid: APK langsung valid & browser masuk Review Admin; apk_only: wajib pakai APK Android resmi.',
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'key' => 'mobile_apk_download_url',
                'group' => 'attendance',
                'type' => 'string',
                'value' => '',
                'label' => 'Link Unduh Aplikasi Android Driver (APK)',
                'description' => 'Opsional. Tautan langsung file APK yang ditampilkan ke driver saat membuka absensi dari browser.',
                'created_at' => $now,
                'updated_at' => $now,
            ],
        ];

        foreach ($defaults as $row) {
            if (! DB::table('settings')->where('key', $row['key'])->exists()) {
                DB::table('settings')->insert($row);
            }
        }
    }

    public function down(): void
    {
        Schema::table('attendance_geo_preflights', function (Blueprint $table) {
            $table->dropColumn(['client_source', 'is_mock_location']);
        });

        DB::table('settings')
            ->whereIn('key', ['mobile_attendance_policy', 'mobile_apk_download_url'])
            ->delete();
    }
};
