<?php

namespace App\Modules\Attendance\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Attendance\Models\AttendanceCorrectionRequest;
use App\Modules\Attendance\Models\AttendanceGeoPreflight;
use App\Modules\Attendance\Services\AttendanceService;
use App\Modules\Attendance\Services\ChallengeService;
use App\Modules\Attendance\Services\FaceServiceClient;
use App\Modules\Attendance\Services\GeofenceService;
use App\Support\SettingsRepository;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;

class ClockController extends Controller
{
    public function index(
        Request $request,
        AttendanceService $attendanceService,
        FaceServiceClient $faceClient
    ): View {
        $user = $request->user()->load(['category', 'profile', 'approvedFaceProfile']);
        $today = now()->toDateString();

        $statusInfo = $attendanceService->determineStatus($user);

        $activeLocations = $user->locationAssignments()
            ->with('location')
            ->activeOn($today)
            ->whereHas('location', fn ($q) => $q->where('is_active', true))
            ->get();

        $todaySessions = $user->attendanceSessions()
            ->with(['checkInLocation', 'checkOutLocation'])
            ->whereDate('work_date', $today)
            ->orderBy('session_no')
            ->get();

        $faceHealth = $faceClient->health();
        $maxAccuracy = (int) SettingsRepository::get('max_gps_accuracy_meters', 50);
        $maxRetries = (int) SettingsRepository::get('max_boundary_retries', 2);
        $mobilePolicy = (string) SettingsRepository::get('mobile_attendance_policy', 'allow_all');
        $apkDownloadUrl = trim((string) SettingsRepository::get('mobile_apk_download_url', ''));

        return view('attendance.clock.index', compact(
            'user',
            'statusInfo',
            'activeLocations',
            'todaySessions',
            'faceHealth',
            'maxAccuracy',
            'maxRetries',
            'mobilePolicy',
            'apkDownloadUrl'
        ));
    }

    /**
     * Tahap 2–5 alur absensi:
     * Validasi GPS preflight (akurasi, kesegaran, Haversine 3 zona, retry terpisah).
     * Challenge wajah HANYA diterbitkan setelah lokasi memenuhi ketentuan.
     */
    public function preflightGeo(
        Request $request,
        AttendanceService $attendanceService,
        GeofenceService $geofence,
        ChallengeService $challenges
    ): JsonResponse {
        $user = $request->user();

        if (! $user->requiresAttendance() && ! $user->hasAnyRole(['Super Admin', 'Admin'])) {
            return response()->json([
                'ok' => false,
                'message' => 'Kategori akun Anda belum diaktifkan untuk modul absensi pada MVP Tahap 1.',
            ], 403);
        }

        $validated = $request->validate([
            'latitude' => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
            'accuracy' => ['required', 'numeric', 'min:0.1', 'max:10000'],
            'gps_timestamp_ms' => ['nullable', 'integer'],
            'client_timestamp_ms' => ['nullable', 'integer'],
            'preflight_id' => ['nullable', 'uuid'],
            'native_gps' => ['nullable', 'array'],
            'native_gps.is_mock' => ['nullable', 'boolean'],
            'native_gps.platform' => ['nullable', 'string', 'max:30'],
            'native_gps.app_version' => ['nullable', 'string', 'max:30'],
            'native_gps.signature' => ['nullable', 'string', 'max:128'],
        ]);

        $lat = (float) $validated['latitude'];
        $lng = (float) $validated['longitude'];
        $acc = (float) $validated['accuracy'];
        $gpsTs = isset($validated['gps_timestamp_ms']) ? (int) $validated['gps_timestamp_ms'] : 0;

        $nativeGps = $validated['native_gps'] ?? null;
        $isMockLocation = (bool) ($nativeGps['is_mock'] ?? false);
        $clientSource = 'web';

        if (is_array($nativeGps) && ! empty($nativeGps['signature'])) {
            $secret = (string) config('kobanter.mobile_app.bridge_secret', '');
            if ($secret !== '') {
                $canonical = sprintf('%.6f|%.6f|%.2f|%d|%d', $lat, $lng, $acc, $gpsTs, $isMockLocation ? 1 : 0);
                $expected = hash_hmac('sha256', $canonical, $secret);
                if (hash_equals($expected, strtolower((string) $nativeGps['signature']))) {
                    $clientSource = 'android_apk';
                }
            }
        }

        $mobilePolicy = (string) SettingsRepository::get('mobile_attendance_policy', 'allow_all');
        $apkDownloadUrl = trim((string) SettingsRepository::get('mobile_apk_download_url', ''));

        if ($mobilePolicy === 'apk_only' && $clientSource !== 'android_apk' && ! $user->hasAnyRole(['Super Admin', 'Admin'])) {
            return response()->json([
                'ok' => false,
                'can_proceed' => false,
                'needs_retry' => false,
                'reason_code' => 'APK_REQUIRED',
                'apk_download_url' => $apkDownloadUrl !== '' ? $apkDownloadUrl : null,
                'message' => 'Absensi hanya dapat dilakukan melalui Aplikasi Android Natyarzaav Driver resmi (untuk perlindungan Anti-Fake-GPS).',
            ], 422);
        }

        $statusInfo = $attendanceService->determineStatus($user);
        if (! in_array($statusInfo['action'], ['check_in', 'check_out'], true)) {
            return response()->json([
                'ok' => false,
                'reason_code' => $statusInfo['reason_code'] ?? 'SESSION_LIMIT',
                'message' => $statusInfo['message'],
            ], 422);
        }

        $sessionHash = hash('sha256', (string) $request->session()->getId());

        $result = $geofence->evaluatePreflight(
            user: $user,
            action: $statusInfo['action'],
            latitude: $lat,
            longitude: $lng,
            accuracyMeters: $acc,
            gpsTimestampMs: $validated['gps_timestamp_ms'] ?? null,
            clientTimestampMs: $validated['client_timestamp_ms'] ?? null,
            sessionHash: $sessionHash,
            existingPreflightId: $validated['preflight_id'] ?? null,
            clientSource: $clientSource,
            isMockLocation: $isMockLocation
        );

        $payload = [
            'ok' => $result['ok'],
            'can_proceed' => $result['can_proceed'],
            'needs_retry' => $result['needs_retry'],
            'action' => $statusInfo['action'],
            'preflight_id' => $result['preflight']->id,
            'zone' => $result['zone'],
            'distance_m' => $result['distance_m'] ?? null,
            'radius_m' => $result['radius_m'] ?? null,
            'location_name' => $result['location']?->name ?? null,
            'retries_used' => $result['retries_used'] ?? $result['preflight']->retry_count,
            'retries_remaining' => $result['retries_remaining'] ?? 0,
            'reason_code' => $result['reason_code'] ?? null,
            'message' => $result['message'],
            'challenge' => null,
        ];

        // Terbitkan challenge wajah HANYA jika lokasi lolos preflight
        if ($result['can_proceed']) {
            $challenge = $challenges->issue(
                user: $user,
                sessionHash: $sessionHash,
                action: $statusInfo['action'],
                preflight: $result['preflight']
            );

            $payload['challenge'] = [
                'id' => $challenge->id,
                'steps' => $challenge->steps,
                'expires_at' => $challenge->expires_at->toIso8601String(),
            ];
        }

        return response()->json($payload, $result['can_proceed'] || $result['needs_retry'] ? 200 : 422);
    }

    /**
     * Terbitkan challenge wajah baru sekali pakai tanpa mengulang GPS selama preflight masih aktif & valid.
     */
    public function retryChallenge(
        Request $request,
        AttendanceService $attendanceService,
        ChallengeService $challenges
    ): JsonResponse {
        $validated = $request->validate([
            'preflight_id' => ['required', 'uuid'],
        ]);

        $user = $request->user();
        if (Cache::has('face_lockout_user_'.$user->id)) {
            return response()->json([
                'ok' => false,
                'message' => 'Percobaan verifikasi wajah dikunci sementara karena beberapa kali gagal berturut-turut. Coba lagi beberapa menit lagi.',
            ], 429);
        }

        $statusInfo = $attendanceService->determineStatus($user);
        if (! in_array($statusInfo['action'], ['check_in', 'check_out'], true)) {
            return response()->json([
                'ok' => false,
                'message' => $statusInfo['message'],
            ], 422);
        }

        $sessionHash = hash('sha256', (string) $request->session()->getId());

        $preflight = AttendanceGeoPreflight::query()
            ->where('id', $validated['preflight_id'])
            ->where('user_id', $user->id)
            ->where('session_hash', $sessionHash)
            ->where('action', $statusInfo['action'])
            ->whereIn('status', ['passed_inside', 'passed_boundary'])
            ->whereNull('consumed_at')
            ->first();

        if (! $preflight || $preflight->isExpired()) {
            return response()->json([
                'ok' => false,
                'reason_code' => 'GEO_EXPIRED',
                'message' => 'Validasi lokasi GPS sudah kedaluwarsa. Silakan cek lokasi GPS kembali.',
            ], 422);
        }

        [$newPreflight, $challenge] = DB::transaction(function () use ($preflight, $user, $sessionHash, $statusInfo, $challenges) {
            // Kunci & tandai preflight lama agar 1:1 unique(geo_preflight_id) & anti-replay tetap ketat,
            // lalu kloning preflight terverifikasi dengan expires_at asli (tanpa memperpanjang masa berlaku GPS)
            $origStatus = $preflight->status;
            $preflight->update(['status' => 'expired']);

            $cloned = AttendanceGeoPreflight::create([
                'id' => Str::uuid()->toString(),
                'user_id' => $preflight->user_id,
                'session_hash' => $preflight->session_hash,
                'action' => $preflight->action,
                'client_source' => $preflight->client_source ?? 'web',
                'is_mock_location' => (bool) ($preflight->is_mock_location ?? false),
                'latitude' => $preflight->latitude,
                'longitude' => $preflight->longitude,
                'accuracy_m' => $preflight->accuracy_m,
                'gps_time' => $preflight->gps_time,
                'nearest_location_id' => $preflight->nearest_location_id,
                'distance_m' => $preflight->distance_m,
                'radius_m' => $preflight->radius_m,
                'geo_zone' => $preflight->geo_zone,
                'retry_count' => $preflight->retry_count,
                'status' => $origStatus,
                'expires_at' => $preflight->expires_at,
            ]);

            $newChallenge = $challenges->issue(
                user: $user,
                sessionHash: $sessionHash,
                action: $statusInfo['action'],
                preflight: $cloned
            );

            return [$cloned, $newChallenge];
        });

        return response()->json([
            'ok' => true,
            'preflight_id' => $newPreflight->id,
            'challenge' => [
                'id' => $challenge->id,
                'steps' => $challenge->steps,
                'expires_at' => $challenge->expires_at->toIso8601String(),
            ],
        ]);
    }

    /**
     * Tahap 7–8 alur absensi: submit frame kamera + challenge untuk verifikasi wajah di server.
     */
    public function submit(Request $request, AttendanceService $attendanceService): JsonResponse
    {
        $validated = $request->validate([
            'challenge_id' => ['required', 'uuid'],
            'frames' => ['required', 'array', 'min:2', 'max:6'],
            'frames.*' => ['required', 'string', 'max:400000'],
            'client_timestamp_ms' => ['nullable', 'integer'],
            'camera_label' => ['nullable', 'string', 'max:200'],
            'client_metrics' => ['nullable', 'array'],
        ]);

        $sessionHash = hash('sha256', (string) $request->session()->getId());

        $result = $attendanceService->submitWithFace(
            user: $request->user(),
            sessionHash: $sessionHash,
            challengeId: $validated['challenge_id'],
            framesBase64: $validated['frames'],
            clientTimestampMs: $validated['client_timestamp_ms'] ?? null,
            cameraLabel: $validated['camera_label'] ?? null,
            clientMetrics: $validated['client_metrics'] ?? null
        );

        return response()->json([
            'ok' => $result['ok'],
            'reason_code' => $result['reason_code'] ?? null,
            'message' => $result['message'],
            'session' => $result['session'] ?? null,
        ], $result['ok'] ? 200 : 422);
    }

    public function history(Request $request): View
    {
        $user = $request->user();

        $sessions = $user->attendanceSessions()
            ->with(['checkInLocation', 'checkOutLocation', 'revisions'])
            ->latest('work_date')
            ->latest('session_no')
            ->paginate(15);

        $corrections = AttendanceCorrectionRequest::query()
            ->where('user_id', $user->id)
            ->latest()
            ->limit(10)
            ->get();

        return view('attendance.clock.history', compact('sessions', 'corrections'));
    }

    public function schedule(Request $request, AttendanceService $attendanceService): View
    {
        $user = $request->user();
        $today = now()->toDateString();

        $statusInfo = $attendanceService->determineStatus($user);

        $activeScheduleAssignment = $user->scheduleAssignments()
            ->with('schedule.rules')
            ->activeOn($today)
            ->latest('effective_from')
            ->first();

        $scheduleHistory = $user->scheduleAssignments()
            ->with('schedule')
            ->latest('effective_from')
            ->limit(10)
            ->get();

        $activeLocations = $user->locationAssignments()
            ->with('location')
            ->activeOn($today)
            ->whereHas('location', fn ($q) => $q->where('is_active', true))
            ->get();

        $countdown = $activeScheduleAssignment?->schedule?->countdownPayload(
            $statusInfo['action'] ?? 'check_in',
            $statusInfo['open_session'] ?? null
        );

        return view('attendance.clock.schedule', compact(
            'user',
            'today',
            'statusInfo',
            'activeScheduleAssignment',
            'scheduleHistory',
            'activeLocations',
            'countdown'
        ));
    }
}
