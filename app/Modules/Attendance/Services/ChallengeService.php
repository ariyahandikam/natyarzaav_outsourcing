<?php

namespace App\Modules\Attendance\Services;

use App\Models\User;
use App\Modules\Attendance\Models\AttendanceChallenge;
use App\Modules\Attendance\Models\AttendanceGeoPreflight;
use App\Support\SettingsRepository;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class ChallengeService
{
    private const STEP_LOOK_STRAIGHT = [
        'code' => 'look_straight',
        'label' => 'Hadap lurus ke kamera dengan ekspresi netral',
    ];

    private const ENROLL_MULTI_POSE_STEPS = [
        ['code' => 'look_straight', 'label' => 'Hadap lurus ke kamera dengan ekspresi netral'],
        ['code' => 'turn_left', 'label' => 'Toleh kepala sedikit ke kiri'],
        ['code' => 'turn_right', 'label' => 'Toleh kepala sedikit ke kanan'],
        ['code' => 'nod', 'label' => 'Angkat atau anggukkan kepala sedikit (atas-bawah)'],
    ];

    private const ACTIVE_MOVEMENT_POOL = [
        ['code' => 'turn_left', 'label' => 'Toleh kepala sedikit ke kiri'],
        ['code' => 'turn_right', 'label' => 'Toleh kepala sedikit ke kanan'],
        ['code' => 'nod', 'label' => 'Anggukkan kepala sedikit ke bawah lalu lurus kembali'],
    ];

    public function issue(
        User $user,
        string $sessionHash,
        string $action,
        ?AttendanceGeoPreflight $preflight = null
    ): AttendanceChallenge {
        $ttl = (int) config('kobanter.attendance.face_challenge_ttl_seconds', 120);
        $livenessMode = (string) SettingsRepository::get('face_liveness_mode', 'passive');

        if ($action === 'enroll') {
            // Registrasi wajah (sekali di awal): panduan 4 arah untuk liveness kuat & template multi-sudut
            $steps = self::ENROLL_MULTI_POSE_STEPS;
        } elseif ($livenessMode !== 'active') {
            // Absensi harian mode passive (default): cukup hadap lurus agar cepat & tidak ribet bagi driver
            $steps = [self::STEP_LOOK_STRAIGHT];
        } else {
            // Absensi harian mode active (opsional): hadap lurus + 1 gerakan kepala acak
            $picked = self::ACTIVE_MOVEMENT_POOL[random_int(0, count(self::ACTIVE_MOVEMENT_POOL) - 1)];
            $steps = [self::STEP_LOOK_STRAIGHT, $picked];
        }

        return AttendanceChallenge::create([
            'id' => Str::uuid()->toString(),
            'user_id' => $user->id,
            'session_hash' => $sessionHash,
            'action' => $action,
            'geo_preflight_id' => $preflight?->id,
            'steps' => $steps,
            'expires_at' => now()->addSeconds($ttl),
        ]);
    }

    /**
     * Konsumsi challenge secara atomik (anti-replay & anti-race condition).
     */
    public function consumeAtomically(
        string $challengeId,
        User $user,
        string $sessionHash,
        string $expectedAction
    ): AttendanceChallenge {
        $affected = AttendanceChallenge::query()
            ->where('id', $challengeId)
            ->where('user_id', $user->id)
            ->where('session_hash', $sessionHash)
            ->where('action', $expectedAction)
            ->whereNull('consumed_at')
            ->where('expires_at', '>', now())
            ->update(['consumed_at' => now()]);

        if ($affected !== 1) {
            throw ValidationException::withMessages([
                'challenge_id' => ['Challenge wajah tidak valid, sudah digunakan, atau telah kedaluwarsa. Mulai ulang proses absensi.'],
            ]);
        }

        return AttendanceChallenge::with('geoPreflight')->findOrFail($challengeId);
    }
}
