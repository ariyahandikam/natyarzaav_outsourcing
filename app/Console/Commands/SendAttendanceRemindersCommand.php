<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Modules\Attendance\Models\AttendanceSession;
use App\Modules\Core\Models\LeaveRequest;
use App\Modules\Core\Services\NotificationService;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;

class SendAttendanceRemindersCommand extends Command
{
    protected $signature = 'attendance:send-reminders {--minutes=15 : Kirim pengingat X menit sebelum jam masuk/pulang}';

    protected $description = 'Kirim pengingat notifikasi kepada driver ketika jam masuk atau jam pulang sudah dekat';

    public function handle(): int
    {
        $tz = config('app.timezone', 'Asia/Jakarta');
        $now = now()->timezone($tz);
        $today = $now->toDateString();
        $dayIso = $now->dayOfWeekIso;
        $leadMinutes = max(1, (int) $this->option('minutes'));

        $drivers = User::query()
            ->operationalEmployees()
            ->where('status', 'active')
            ->with([
                'scheduleAssignments' => fn ($q) => $q->activeOn($today)->with('schedule.rules'),
            ])
            ->get();

        $approvedLeaveUserIds = LeaveRequest::query()
            ->where('status', 'approved')
            ->coveringDate($today)
            ->pluck('user_id')
            ->flip();

        $todaySessionUserIds = AttendanceSession::query()
            ->whereDate('work_date', $today)
            ->pluck('user_id')
            ->flip();

        $openSessionUserIds = AttendanceSession::query()
            ->where('status', 'open')
            ->pluck('user_id')
            ->flip();

        $sentIn = 0;
        $sentOut = 0;

        foreach ($drivers as $driver) {
            if ($approvedLeaveUserIds->has($driver->id)) {
                continue;
            }

            $schedule = $driver->scheduleAssignments->first()?->schedule;
            if (! $schedule) {
                continue;
            }

            $rule = $schedule->rules->first(fn ($r) => (int) $r->day_of_week === $dayIso && (int) $r->sequence === 1);
            if (! $rule || ! $rule->is_working_day) {
                continue;
            }

            // 1. Pengingat Absen Masuk (jika belum absen masuk hari ini dan belum punya sesi terbuka)
            if ($rule->start_time && ! $todaySessionUserIds->has($driver->id) && ! $openSessionUserIds->has($driver->id)) {
                $startAt = Carbon::parse($today.' '.$rule->start_time, $tz);
                $diffMin = $now->diffInMinutes($startAt, false); // positif jika startAt di masa depan

                if ($diffMin >= 0 && $diffMin <= $leadMinutes) {
                    $cacheKey = "att_rem_in_{$driver->id}_{$today}";
                    if (Cache::add($cacheKey, 1, now()->addHours(18))) {
                        $jam = substr($rule->start_time, 0, 5);
                        $remText = $diffMin === 0 ? 'sekarang' : "dalam {$diffMin} menit";
                        NotificationService::sendToUser(
                            $driver,
                            'attendance',
                            'Pengingat Absen Masuk',
                            "Jadwal masuk pukul {$jam} WIB ({$remText}). Jangan lupa absen di lokasi tugas.",
                            route('attendance.clock.index'),
                            'bi-alarm-fill',
                            'primary'
                        );
                        $sentIn++;
                    }
                }
            }

            // 2. Pengingat Absen Pulang (jika masih memiliki sesi kerja terbuka)
            if ($rule->end_time && $openSessionUserIds->has($driver->id)) {
                $endAt = Carbon::parse($today.' '.$rule->end_time, $tz);
                if ($rule->crosses_midnight || ($rule->start_time && $rule->end_time < $rule->start_time)) {
                    $endAt->addDay();
                }

                $diffMin = $now->diffInMinutes($endAt, false);
                if ($diffMin >= 0 && $diffMin <= $leadMinutes) {
                    $cacheKey = "att_rem_out_{$driver->id}_{$today}";
                    if (Cache::add($cacheKey, 1, now()->addHours(18))) {
                        $jam = substr($rule->end_time, 0, 5);
                        $remText = $diffMin === 0 ? 'sekarang' : "dalam {$diffMin} menit";
                        NotificationService::sendToUser(
                            $driver,
                            'attendance',
                            'Pengingat Absen Pulang',
                            "Jadwal pulang pukul {$jam} WIB ({$remText}). Jangan lupa lakukan absen pulang.",
                            route('attendance.clock.index'),
                            'bi-clock-history',
                            'warning'
                        );
                        $sentOut++;
                    }
                }
            }
        }

        $this->info("Pengingat terkirim — Masuk: {$sentIn}, Pulang: {$sentOut}");

        return self::SUCCESS;
    }
}
