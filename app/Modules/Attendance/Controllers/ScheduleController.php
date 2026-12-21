<?php

namespace App\Modules\Attendance\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Attendance\Models\AttendanceSchedule;
use App\Modules\Attendance\Models\AttendanceScheduleRule;
use App\Support\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ScheduleController extends Controller
{
    public function index(): View
    {
        $today = now()->toDateString();

        $schedules = AttendanceSchedule::query()
            ->with('rules')
            ->withCount([
                'userAssignments as active_users_count' => fn ($q) => $q->activeOn($today),
                'userAssignments as ongoing_assignments_count' => fn ($q) => $q->where(function ($sub) use ($today) {
                    $sub->whereNull('effective_until')
                        ->orWhereDate('effective_until', '>', $today);
                }),
            ])
            ->orderByDesc('is_active')
            ->orderBy('name')
            ->paginate(15);

        return view('attendance.schedules.index', compact('schedules'));
    }

    public function create(): View
    {
        return view('attendance.schedules.create');
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validateSchedule($request);

        $schedule = DB::transaction(function () use ($validated) {
            $schedule = AttendanceSchedule::create([
                'name' => $validated['name'],
                'type' => $validated['type'],
                'late_tolerance_minutes' => $validated['late_tolerance_minutes'],
                'checkin_open_before_minutes' => $validated['checkin_open_before_minutes'],
                'max_sessions_per_day' => $validated['max_sessions_per_day'] ?? 1,
                'min_work_minutes' => $validated['min_work_minutes'] ?? null,
                'is_active' => true,
                'description' => $validated['description'] ?? null,
            ]);

            $this->syncRules($schedule, $validated['days'] ?? []);

            AuditLogger::log('attendance', 'schedule.created', $schedule, null, $schedule->toArray());

            return $schedule;
        });

        return redirect()
            ->route('attendance.schedules.index')
            ->with('success', "Jadwal kerja {$schedule->name} berhasil dibuat.");
    }

    public function edit(AttendanceSchedule $schedule): View
    {
        $schedule->load('rules');
        $rulesByDay = $schedule->rules->where('sequence', 1)->keyBy('day_of_week');

        return view('attendance.schedules.edit', compact('schedule', 'rulesByDay'));
    }

    public function update(Request $request, AttendanceSchedule $schedule): RedirectResponse
    {
        $validated = $this->validateSchedule($request);

        DB::transaction(function () use ($schedule, $validated) {
            $old = $schedule->only(['name', 'type', 'late_tolerance_minutes', 'max_sessions_per_day']);

            $schedule->update([
                'name' => $validated['name'],
                'type' => $validated['type'],
                'late_tolerance_minutes' => $validated['late_tolerance_minutes'],
                'checkin_open_before_minutes' => $validated['checkin_open_before_minutes'],
                'max_sessions_per_day' => $validated['max_sessions_per_day'] ?? ($schedule->max_sessions_per_day ?: 1),
                'min_work_minutes' => $validated['min_work_minutes'] ?? null,
                'is_active' => array_key_exists('is_active', $validated) ? (bool) $validated['is_active'] : $schedule->is_active,
                'description' => $validated['description'] ?? null,
            ]);

            $this->syncRules($schedule, $validated['days'] ?? []);

            AuditLogger::log('attendance', 'schedule.updated', $schedule, $old, $schedule->only(['name', 'type', 'late_tolerance_minutes', 'max_sessions_per_day']));
        });

        return redirect()
            ->route('attendance.schedules.index')
            ->with('success', "Jadwal kerja {$schedule->name} berhasil diperbarui.");
    }

    public function toggleStatus(AttendanceSchedule $schedule): RedirectResponse
    {
        $old = ['is_active' => $schedule->is_active];
        $schedule->update(['is_active' => ! $schedule->is_active]);

        AuditLogger::log('attendance', 'schedule.status_changed', $schedule, $old, ['is_active' => $schedule->is_active]);

        $label = $schedule->is_active ? 'diaktifkan kembali' : 'dinonaktifkan';

        return back()->with('success', "Jadwal kerja {$schedule->name} berhasil {$label}.");
    }

    public function destroy(AttendanceSchedule $schedule): RedirectResponse
    {
        $today = now()->toDateString();

        $ongoingCount = $schedule->userAssignments()
            ->where(function ($q) use ($today) {
                $q->whereNull('effective_until')
                    ->orWhereDate('effective_until', '>', $today);
            })
            ->count();

        if ($ongoingCount > 0) {
            return back()->with(
                'error',
                "Jadwal kerja {$schedule->name} tidak dapat dihapus karena masih memiliki {$ongoingCount} penugasan driver yang aktif atau terjadwal. Akhiri penugasan terlebih dahulu di menu Penugasan Jadwal."
            );
        }

        DB::transaction(function () use ($schedule) {
            $old = $schedule->only(['id', 'name', 'type', 'is_active']);

            if ($schedule->is_active) {
                $schedule->update(['is_active' => false]);
            }

            $schedule->delete();

            AuditLogger::log('attendance', 'schedule.deleted', $schedule, $old, null);
        });

        return redirect()
            ->route('attendance.schedules.index')
            ->with('success', "Jadwal kerja {$schedule->name} berhasil dihapus.");
    }

    private function validateSchedule(Request $request): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'type' => ['required', Rule::in(['fixed', 'flexible'])],
            'late_tolerance_minutes' => ['required', 'integer', 'min:0', 'max:240'],
            'checkin_open_before_minutes' => ['required', 'integer', 'min:0', 'max:360'],
            'max_sessions_per_day' => ['nullable', 'integer', 'min:1', 'max:5'],
            'min_work_minutes' => ['nullable', 'integer', 'min:30', 'max:1440'],
            'is_active' => ['nullable', 'boolean'],
            'description' => ['nullable', 'string', 'max:500'],
            'days' => ['required', 'array'],
            'days.*.is_working_day' => ['nullable', 'boolean'],
            'days.*.start_time' => ['nullable', 'date_format:H:i'],
            'days.*.end_time' => ['nullable', 'date_format:H:i'],
            'days.*.latest_check_in' => ['nullable', 'date_format:H:i'],
            'days.*.crosses_midnight' => ['nullable', 'boolean'],
        ]);
    }

    private function syncRules(AttendanceSchedule $schedule, array $days): void
    {
        $isFlexible = $schedule->type === 'flexible';

        foreach (range(1, 7) as $dow) {
            $row = $days[$dow] ?? [];
            $isWorking = ! empty($row['is_working_day']);
            $startTime = $isWorking && ! empty($row['start_time']) ? $row['start_time'].':00' : null;
            $endTime = $isWorking && ! empty($row['end_time']) ? $row['end_time'].':00' : null;
            $latestCheckIn = $isWorking && $isFlexible && ! empty($row['latest_check_in']) ? $row['latest_check_in'].':00' : null;
            $crossesMidnight = $isWorking && (
                array_key_exists('crosses_midnight', $row)
                    ? ! empty($row['crosses_midnight'])
                    : ($startTime !== null && $endTime !== null && $endTime < $startTime)
            );

            AttendanceScheduleRule::updateOrCreate(
                [
                    'attendance_schedule_id' => $schedule->id,
                    'day_of_week' => $dow,
                    'sequence' => 1,
                ],
                [
                    'is_working_day' => $isWorking,
                    'start_time' => $startTime,
                    'end_time' => $endTime,
                    'latest_check_in' => $latestCheckIn,
                    'crosses_midnight' => $crossesMidnight,
                ]
            );
        }
    }
}
