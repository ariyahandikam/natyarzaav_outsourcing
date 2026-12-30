<?php

namespace App\Support;

use Illuminate\Support\Facades\Http;

class RecaptchaService
{
    public function isEnabled(): bool
    {
        return (bool) config('services.recaptcha.enabled', false)
            && $this->siteKey() !== ''
            && $this->secretKey() !== '';
    }

    public function siteKey(): string
    {
        return trim((string) config('services.recaptcha.site_key', ''));
    }

    public function secretKey(): string
    {
        return trim((string) config('services.recaptcha.secret_key', ''));
    }

    public function minScore(): float
    {
        $score = (float) config('services.recaptcha.min_score', 0.5);

        return max(0.0, min(1.0, $score));
    }

    /**
     * Verifikasi token Google reCAPTCHA v3 ke endpoint resmi siteverify.
     *
     * @return array{ok:bool,score:?float,action:?string,reason:string,message:string}
     */
    public function verify(?string $token, string $expectedAction = 'login', ?string $remoteIp = null): array
    {
        if (! $this->isEnabled()) {
            return [
                'ok' => true,
                'score' => null,
                'action' => $expectedAction,
                'reason' => 'disabled',
                'message' => 'reCAPTCHA tidak aktif.',
            ];
        }

        $cleanToken = trim((string) $token);
        if ($cleanToken === '') {
            return [
                'ok' => false,
                'score' => null,
                'action' => null,
                'reason' => 'missing_token',
                'message' => 'Verifikasi keamanan reCAPTCHA tidak ditemukan. Muat ulang halaman lalu coba masuk kembali.',
            ];
        }

        try {
            $payload = [
                'secret' => $this->secretKey(),
                'response' => $cleanToken,
            ];
            if ($remoteIp) {
                $payload['remoteip'] = $remoteIp;
            }

            $response = Http::asForm()
                ->timeout((int) config('services.recaptcha.timeout', 5))
                ->post('https://www.google.com/recaptcha/api/siteverify', $payload);

            if (! $response->successful()) {
                return [
                    'ok' => false,
                    'score' => null,
                    'action' => null,
                    'reason' => 'http_error',
                    'message' => 'Layanan verifikasi reCAPTCHA sedang bermasalah. Silakan coba beberapa saat lagi.',
                ];
            }

            $data = $response->json();
            $success = (bool) ($data['success'] ?? false);
            $score = isset($data['score']) ? (float) $data['score'] : null;
            $action = isset($data['action']) ? (string) $data['action'] : null;

            if (! $success) {
                return [
                    'ok' => false,
                    'score' => $score,
                    'action' => $action,
                    'reason' => 'verification_failed',
                    'message' => 'Verifikasi reCAPTCHA gagal atau kedaluwarsa. Silakan coba masuk kembali.',
                ];
            }

            if ($expectedAction !== '' && $action !== null && $action !== $expectedAction) {
                return [
                    'ok' => false,
                    'score' => $score,
                    'action' => $action,
                    'reason' => 'action_mismatch',
                    'message' => 'Token verifikasi reCAPTCHA tidak sesuai. Silakan muat ulang halaman.',
                ];
            }

            if ($score !== null && $score < $this->minScore()) {
                return [
                    'ok' => false,
                    'score' => $score,
                    'action' => $action,
                    'reason' => 'low_score',
                    'message' => 'Aktivitas masuk terdeteksi mencurigakan oleh reCAPTCHA. Silakan coba lagi atau gunakan perangkat/jaringan normal.',
                ];
            }

            return [
                'ok' => true,
                'score' => $score,
                'action' => $action,
                'reason' => 'ok',
                'message' => 'Verifikasi berhasil.',
            ];
        } catch (\Throwable) {
            return [
                'ok' => false,
                'score' => null,
                'action' => null,
                'reason' => 'exception',
                'message' => 'Tidak dapat terhubung ke layanan verifikasi reCAPTCHA. Periksa koneksi lalu coba lagi.',
            ];
        }
    }
}
