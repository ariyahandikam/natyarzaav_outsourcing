<?php

namespace App\Modules\Core\Services;

use App\Models\User;
use App\Modules\Core\Models\AppNotification;
use App\Modules\Core\Models\UserDeviceToken;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class NotificationService
{
    public static function sendToUser(
        User|int $user,
        string $category,
        string $title,
        string $body,
        ?string $url = null,
        ?string $icon = null,
        string $color = 'primary'
    ): ?AppNotification {
        $userId = $user instanceof User ? (int) $user->id : (int) $user;
        if ($userId <= 0) {
            return null;
        }

        $notif = AppNotification::create([
            'user_id' => $userId,
            'category' => $category,
            'title' => mb_substr(trim($title), 0, 160),
            'body' => mb_substr(trim($body), 0, 500),
            'url' => $url,
            'icon' => $icon ?: self::defaultIcon($category),
            'color' => $color,
        ]);

        self::dispatchFcmToUsers([$userId], $notif->title, $notif->body, [
            'notification_id' => (string) $notif->id,
            'category' => $category,
            'url' => $url ?: route('notifications.index'),
        ]);

        return $notif;
    }

    /**
     * @param  array<int, int>  $userIds
     */
    public static function sendToUsers(
        array $userIds,
        string $category,
        string $title,
        string $body,
        ?string $url = null,
        ?string $icon = null,
        string $color = 'primary'
    ): int {
        $ids = array_values(array_unique(array_filter(array_map('intval', $userIds))));
        if (empty($ids)) {
            return 0;
        }

        $now = now();
        $cleanTitle = mb_substr(trim($title), 0, 160);
        $cleanBody = mb_substr(trim($body), 0, 500);
        $resolvedIcon = $icon ?: self::defaultIcon($category);

        $rows = [];
        foreach ($ids as $uid) {
            $rows[] = [
                'user_id' => $uid,
                'category' => $category,
                'title' => $cleanTitle,
                'body' => $cleanBody,
                'url' => $url,
                'icon' => $resolvedIcon,
                'color' => $color,
                'read_at' => null,
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }

        foreach (array_chunk($rows, 200) as $chunk) {
            AppNotification::insert($chunk);
        }

        self::dispatchFcmToUsers($ids, $cleanTitle, $cleanBody, [
            'category' => $category,
            'url' => $url ?: route('notifications.index'),
        ]);

        return count($ids);
    }

    public static function sendToAllActiveDrivers(
        string $category,
        string $title,
        string $body,
        ?string $url = null,
        ?string $icon = null,
        string $color = 'primary'
    ): int {
        $driverIds = User::query()
            ->operationalEmployees()
            ->where('status', 'active')
            ->pluck('id')
            ->all();

        return self::sendToUsers($driverIds, $category, $title, $body, $url, $icon, $color);
    }

    public static function isFcmConfigured(): bool
    {
        if (! (bool) config('services.firebase.enabled', false)) {
            return false;
        }
        $projectId = (string) config('services.firebase.project_id', '');
        $credPath = (string) config('services.firebase.credentials_path', '');

        return $projectId !== '' && $credPath !== '' && is_file($credPath) && is_readable($credPath);
    }

    /**
     * Kirim push notification melalui Firebase Cloud Messaging (HTTP v1 API) tanpa library tambahan.
     *
     * @param  array<int, int>  $userIds
     * @param  array<string, string>  $data
     */
    public static function dispatchFcmToUsers(array $userIds, string $title, string $body, array $data = []): void
    {
        if (! self::isFcmConfigured() || empty($userIds)) {
            return;
        }

        $tokens = UserDeviceToken::query()
            ->whereIn('user_id', $userIds)
            ->pluck('token')
            ->all();

        if (empty($tokens)) {
            return;
        }

        $accessToken = self::getFirebaseAccessToken();
        if (! $accessToken) {
            return;
        }

        $projectId = (string) config('services.firebase.project_id');
        $endpoint = "https://fcm.googleapis.com/v1/projects/{$projectId}/messages:send";
        $stringData = [];
        foreach ($data as $k => $v) {
            $stringData[(string) $k] = (string) $v;
        }

        foreach ($tokens as $token) {
            try {
                $resp = Http::withToken($accessToken)
                    ->timeout(6)
                    ->post($endpoint, [
                        'message' => [
                            'token' => $token,
                            'notification' => [
                                'title' => $title,
                                'body' => $body,
                            ],
                            'data' => $stringData,
                            'android' => [
                                'priority' => 'high',
                                'notification' => [
                                    'channel_id' => 'natyarzaav_driver_alerts',
                                    'sound' => 'default',
                                ],
                            ],
                        ],
                    ]);

                if ($resp->status() === 404 || str_contains($resp->body(), 'UNREGISTERED')) {
                    UserDeviceToken::where('token', $token)->delete();
                } elseif (! $resp->successful()) {
                    Log::warning('FCM push failed', ['status' => $resp->status(), 'body' => $resp->body()]);
                }
            } catch (\Throwable $e) {
                Log::warning('FCM push exception', ['error' => $e->getMessage()]);
            }
        }
    }

    private static function getFirebaseAccessToken(): ?string
    {
        return Cache::remember('fcm_oauth_access_token', now()->addMinutes(50), function () {
            $credPath = (string) config('services.firebase.credentials_path');
            $json = @file_get_contents($credPath);
            if (! $json) {
                return null;
            }
            $creds = json_decode($json, true);
            if (! is_array($creds) || empty($creds['client_email']) || empty($creds['private_key'])) {
                return null;
            }

            $now = time();
            $header = self::base64UrlEncode(json_encode(['alg' => 'RS256', 'typ' => 'JWT']));
            $claim = self::base64UrlEncode(json_encode([
                'iss' => $creds['client_email'],
                'scope' => 'https://www.googleapis.com/auth/firebase.messaging',
                'aud' => $creds['token_uri'] ?? 'https://oauth2.googleapis.com/token',
                'iat' => $now,
                'exp' => $now + 3600,
            ]));

            $signatureInput = "{$header}.{$claim}";
            $signature = '';
            $ok = @openssl_sign($signatureInput, $signature, $creds['private_key'], OPENSSL_ALGO_SHA256);
            if (! $ok) {
                Log::warning('FCM JWT signing failed');

                return null;
            }

            $jwt = $signatureInput.'.'.self::base64UrlEncode($signature);

            try {
                $resp = Http::asForm()->timeout(8)->post($creds['token_uri'] ?? 'https://oauth2.googleapis.com/token', [
                    'grant_type' => 'urn:ietf:params:oauth:grant-type:jwt-bearer',
                    'assertion' => $jwt,
                ]);

                if ($resp->successful()) {
                    return $resp->json('access_token');
                }
                Log::warning('FCM OAuth token exchange failed', ['status' => $resp->status(), 'body' => $resp->body()]);
            } catch (\Throwable $e) {
                Log::warning('FCM OAuth exception', ['error' => $e->getMessage()]);
            }

            return null;
        });
    }

    private static function base64UrlEncode(string $data): string
    {
        return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
    }

    private static function defaultIcon(string $category): string
    {
        return match ($category) {
            'warning' => 'bi-exclamation-triangle-fill',
            'announcement' => 'bi-megaphone-fill',
            'training' => 'bi-mortarboard-fill',
            'leave' => 'bi-calendar2-check-fill',
            'helpdesk' => 'bi-headset',
            'kasuistis' => 'bi-car-front-fill',
            'attendance' => 'bi-alarm-fill',
            default => 'bi-bell-fill',
        };
    }
}
