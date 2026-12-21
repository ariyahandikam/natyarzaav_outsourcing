<?php

namespace App\Modules\Attendance\Services;

use App\Models\User;
use App\Modules\Attendance\Models\AttendanceSchedule;
use App\Modules\Attendance\Models\AttendanceUserSchedule;
use App\Support\AuditLogger;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ScheduleAssignmentService
{
    public function assign(
        User $user,
        AttendanceSchedule $schedule,
        string $effectiveFrom,
        ?string $effectiveUntil,
        int $assignedBy,
        ?string $notes = null,
        bool $closeExistingOpen = true
    ): AttendanceUserSchedule {
        $from = Carbon::parse($effectiveFrom)->startOfDay();
        $until = $effectiveUntil ? Carbon::parse($effectiveUntil)->startOfDay() : null;

        if ($until && $until->lt($from)) {
            throw ValidationException::withMessages([
                'effective_until' => ['Tanggal selesai tidak boleh lebih awal dari tanggal mulai.'],
            ]);
        }

        return DB::transaction(function () use ($user, $schedule, $from, $until, $assignedBy, $notes, $closeExistingOpen) {
            User::whereKey($user->id)->lockForUpdate()->first();

            $overlapping = AttendanceUserSchedule::query()
                ->where('user_id', $user->id)
                ->where(function ($q) use ($from, $until) {
                    if ($until) {
                        $q->whereDate('effective_from', '<=', $until->toDateString());
                    }
                    $q->where(function ($q2) use ($from) {
                        $q2->whereNull('effective_until')
                            ->orWhereDate('effective_until', '>=', $from->toDateString());
                    });
                })
                ->orderBy('effective_from')
                ->get();

            $sameDayExisting = null;
            $toTrim = [];

            foreach ($overlapping as $existing) {
                if ($closeExistingOpen && $existing->effective_from->lt($from)) {
                    $toTrim[] = $existing;
                } elseif ($closeExistingOpen && $existing->effective_from->isSameDay($from)) {
                    $sameDayExisting = $existing;
                } else {
                    throw ValidationException::withMessages([
                        'effective_from' => [
                            "Periode jadwal untuk {$user->name} bertumpang tindih dengan jadwal {$existing->effective_from->format('d/m/Y')} s/d ".($existing->effective_until?->format('d/m/Y') ?? 'Seterusnya').'.',
                        ],
                    ]);
                }
            }

            foreach ($toTrim as $existing) {
                $oldUntil = $existing->effective_until?->toDateString();
                $newUntil = $from->copy()->subDay()->toDateString();

                $existing->update([
                    'effective_until' => $newUntil,
                ]);

                AuditLogger::log('attendance', 'schedule_assignment.ended', $existing, [
                    'effective_until' => $oldUntil,
                ], [
                    'effective_until' => $newUntil,
                    'reason' => 'auto_trimmed_for_new_schedule',
                ], $assignedBy);
            }

            if ($sameDayExisting !== null) {
                $old = [
                    'user_id' => $sameDayExisting->user_id,
                    'schedule_id' => $sameDayExisting->attendance_schedule_id,
                    'effective_from' => $sameDayExisting->effective_from->toDateString(),
                    'effective_until' => $sameDayExisting->effective_until?->toDateString(),
                    'notes' => $sameDayExisting->notes,
                ];

                $sameDayExisting->update([
                    'attendance_schedule_id' => $schedule->id,
                    'effective_until' => $until?->toDateString(),
                    'assigned_by' => $assignedBy,
                    'notes' => $notes,
                ]);

                AuditLogger::log('attendance', 'schedule_assignment.replaced', $sameDayExisting, $old, [
                    'user_id' => $user->id,
                    'schedule_id' => $schedule->id,
                    'effective_from' => $sameDayExisting->effective_from->toDateString(),
                    'effective_until' => $sameDayExisting->effective_until?->toDateString(),
                    'notes' => $sameDayExisting->notes,
                ], $assignedBy);

                return $sameDayExisting->fresh();
            }

            $assignment = AttendanceUserSchedule::create([
                'user_id' => $user->id,
                'attendance_schedule_id' => $schedule->id,
                'effective_from' => $from->toDateString(),
                'effective_until' => $until?->toDateString(),
                'assigned_by' => $assignedBy,
                'notes' => $notes,
            ]);

            AuditLogger::log('attendance', 'schedule_assignment.created', $assignment, null, [
                'user_id' => $user->id,
                'schedule_id' => $schedule->id,
                'effective_from' => $assignment->effective_from->toDateString(),
                'effective_until' => $assignment->effective_until?->toDateString(),
            ], $assignedBy);

            return $assignment;
        });
    }

    public function endAssignment(AttendanceUserSchedule $assignment, string $endDate, int $actorId): AttendanceUserSchedule
    {
        $end = Carbon::parse($endDate)->startOfDay();
        if ($end->lt($assignment->effective_from)) {
            throw ValidationException::withMessages([
                'effective_until' => ['Tanggal berakhir tidak boleh lebih awal dari tanggal mulai.'],
            ]);
        }

        $old = ['effective_until' => $assignment->effective_until?->toDateString()];
        $assignment->update(['effective_until' => $end->toDateString()]);

        AuditLogger::log('attendance', 'schedule_assignment.ended', $assignment, $old, [
            'effective_until' => $end->toDateString(),
        ], $actorId);

        return $assignment;
    }
}
