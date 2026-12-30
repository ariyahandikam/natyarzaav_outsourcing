<?php

namespace App\Modules\Core\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class TrainingSession extends Model
{
    public const DYNAMIC_CODE_PERIOD_SECONDS = 60;

    public const CATEGORIES = [
        'bimtek' => 'Bimbingan Teknis (Bimtek)',
        'pembinaan' => 'Pembinaan Rutin',
        'keselamatan' => 'Keselamatan & Kesehatan (Safety/Tes Urine)',
        'sosialisasi' => 'Sosialisasi SOP & Kebijakan',
        'lainnya' => 'Kegiatan Lainnya',
    ];

    public const STATUSES = [
        'scheduled' => 'Terjadwal',
        'ongoing' => 'Berlangsung (Absensi Dibuka)',
        'completed' => 'Selesai',
        'cancelled' => 'Dibatalkan',
    ];

    protected $fillable = [
        'code',
        'title',
        'category',
        'session_date',
        'start_time',
        'end_time',
        'location',
        'instructor',
        'description',
        'status',
        'checkin_code',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'session_date' => 'date',
        ];
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function attendances(): HasMany
    {
        return $this->hasMany(TrainingAttendance::class);
    }

    public function categoryLabel(): string
    {
        return self::CATEGORIES[$this->category] ?? ucfirst($this->category);
    }

    public function statusLabel(): string
    {
        return self::STATUSES[$this->status] ?? ucfirst($this->status);
    }

    public function statusBadgeClass(): string
    {
        return match ($this->status) {
            'scheduled' => 'bg-info text-dark',
            'ongoing' => 'bg-success',
            'completed' => 'bg-dark',
            'cancelled' => 'bg-secondary',
            default => 'bg-secondary',
        };
    }

    public function isCheckinOpen(): bool
    {
        return $this->status === 'ongoing';
    }

    public function dynamicCodeForSlot(int $slot): string
    {
        $alphabet = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
        $alphabetLen = strlen($alphabet);
        $secret = (string) config('app.key');
        $hash = hash_hmac('sha256', "{$this->id}|{$this->checkin_code}|{$slot}", $secret, true);

        $code = '';
        for ($i = 0; $i < 6; $i++) {
            $code .= $alphabet[ord($hash[$i]) % $alphabetLen];
        }

        return $code;
    }

    public function currentDynamicSlot(?int $timestamp = null): int
    {
        $ts = $timestamp ?? now()->timestamp;

        return intdiv($ts, self::DYNAMIC_CODE_PERIOD_SECONDS);
    }

    public function currentDynamicCode(?int $timestamp = null): string
    {
        return $this->dynamicCodeForSlot($this->currentDynamicSlot($timestamp));
    }

    public function secondsUntilNextCode(?int $timestamp = null): int
    {
        $ts = $timestamp ?? now()->timestamp;
        $rem = self::DYNAMIC_CODE_PERIOD_SECONDS - ($ts % self::DYNAMIC_CODE_PERIOD_SECONDS);

        return $rem > 0 ? $rem : self::DYNAMIC_CODE_PERIOD_SECONDS;
    }

    /**
     * Validasi kode dinamis (slot saat ini + masa tenggang 1 slot sebelumnya).
     */
    public function matchesDynamicCode(string $inputCode, ?int $timestamp = null): bool
    {
        $normalized = strtoupper(trim($inputCode));
        if (strlen($normalized) !== 6) {
            return false;
        }

        $slot = $this->currentDynamicSlot($timestamp);

        return hash_equals($this->dynamicCodeForSlot($slot), $normalized)
            || hash_equals($this->dynamicCodeForSlot($slot - 1), $normalized);
    }

    /**
     * Cek apakah kode pernah valid dalam 10 menit terakhir namun sudah kedaluwarsa.
     */
    public function isRecentlyExpiredCode(string $inputCode, ?int $timestamp = null): bool
    {
        $normalized = strtoupper(trim($inputCode));
        if (strlen($normalized) !== 6) {
            return false;
        }

        $slot = $this->currentDynamicSlot($timestamp);
        for ($back = 2; $back <= 12; $back++) {
            if (hash_equals($this->dynamicCodeForSlot($slot - $back), $normalized)) {
                return true;
            }
        }

        return false;
    }

    public function timeRangeLabel(): string
    {
        if (! $this->start_time) {
            return '—';
        }

        $start = substr((string) $this->start_time, 0, 5);
        $end = $this->end_time ? substr((string) $this->end_time, 0, 5) : null;

        return $end ? "{$start} – {$end} WIB" : "{$start} WIB";
    }
}
