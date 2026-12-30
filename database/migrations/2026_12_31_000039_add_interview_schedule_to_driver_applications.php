<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (in_array(DB::getDriverName(), ['mysql', 'mariadb'], true)) {
            DB::statement("ALTER TABLE driver_applications MODIFY COLUMN status VARCHAR(30) NOT NULL DEFAULT 'submitted'");
        } else {
            Schema::table('driver_applications', function (Blueprint $table) {
                $table->string('status', 30)->default('submitted')->change();
            });
        }

        Schema::table('driver_applications', function (Blueprint $table) {
            if (! Schema::hasColumn('driver_applications', 'interview_scheduled_at')) {
                $table->dateTime('interview_scheduled_at')->nullable()->after('status');
            }
            if (! Schema::hasColumn('driver_applications', 'interview_location')) {
                $table->string('interview_location', 200)->nullable()->after('interview_scheduled_at');
            }
            if (! Schema::hasColumn('driver_applications', 'interview_pic')) {
                $table->string('interview_pic', 120)->nullable()->after('interview_location');
            }
            if (! Schema::hasColumn('driver_applications', 'interview_notes')) {
                $table->text('interview_notes')->nullable()->after('interview_pic');
            }
            if (! Schema::hasColumn('driver_applications', 'interview_rescheduled_count')) {
                $table->unsignedTinyInteger('interview_rescheduled_count')->default(0)->after('interview_notes');
            }
            if (! Schema::hasColumn('driver_applications', 'interview_attended_at')) {
                $table->timestamp('interview_attended_at')->nullable()->after('interview_rescheduled_count');
            }

            $table->index('interview_scheduled_at');
        });
    }

    public function down(): void
    {
        Schema::table('driver_applications', function (Blueprint $table) {
            $table->dropIndex(['interview_scheduled_at']);
            $table->dropColumn([
                'interview_scheduled_at',
                'interview_location',
                'interview_pic',
                'interview_notes',
                'interview_rescheduled_count',
                'interview_attended_at',
            ]);
        });
    }
};
