<?php

namespace App\Modules\Core\Models;

use App\Models\User;
use App\Support\SettingsRepository;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

class LeaveRequest extends Model
{
    public const TYPE_LABELS = [
        'izin' => 'Izin',
        'sakit' => 'Sakit',
        'cuti' => 'Cuti',
    ];

    public const STATUS_LABELS = [
        'pending' => 'Menunggu Persetujuan',
        'approved' => 'Disetujui',
        'rejected' => 'Ditolak',
        'cancelled' => 'Dibatalkan',
    ];

    protected $fillable = [
        'request_number',
        'user_id',
        'submitted_by',
        'submitted_via',
        'type',
        'start_date',
        'end_date',
        'total_days',
        'reason',
        'attachment_path',
        'attachment_mime',
        'attachment_name',
        'status',
        'decision_note',
        'decided_by',
        'decided_at',
        'cancelled_by',
        'cancelled_at',
    ];

    protected function casts(): array
    {
        return [
            'start_date' => 'date',
            'end_date' => 'date',
            'total_days' => 'integer',
            'decided_at' => 'datetime',
            'cancelled_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function submitter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'submitted_by');
    }

    public function decider(): BelongsTo
    {
        return $this->belongsTo(User::class, 'decided_by');
    }

    public function canceller(): BelongsTo
    {
        return $this->belongsTo(User::class, 'cancelled_by');
    }

    public function typeLabel(): string
    {
        return self::TYPE_LABELS[$this->type] ?? ucfirst($this->type);
    }

    public function typeBadgeClass(): string
    {
        return match ($this->type) {
            'sakit' => 'bg-danger-subtle text-danger border border-danger-subtle',
            'cuti' => 'bg-primary-subtle text-primary border border-primary-subtle',
            default => 'bg-warning-subtle text-warning-emphasis border border-warning-subtle',
        };
    }

    public function statusLabel(): string
    {
        return self::STATUS_LABELS[$this->status] ?? $this->status;
    }

    public function statusBadgeClass(): string
    {
        return match ($this->status) {
            'approved' => 'bg-success',
            'rejected' => 'bg-danger',
            'cancelled' => 'bg-secondary',
            default => 'bg-warning text-dark',
        };
    }

    public function scopeCoveringDate(Builder $query, string $date): Builder
    {
        return $query
            ->whereDate('start_date', '<=', $date)
            ->whereDate('end_date', '>=', $date);
    }

    public static function monthlyQuota(): int
    {
        $val = (int) SettingsRepository::get('leave_monthly_quota', 2);

        return max(1, $val);
    }

    public static function usedQuotaForMonth(int $userId, int $year, int $month): int
    {
        return self::query()
            ->where('user_id', $userId)
            ->whereYear('start_date', $year)
            ->whereMonth('start_date', $month)
            ->whereIn('status', ['pending', 'approved'])
            ->count();
    }

    public static function remainingQuotaForMonth(int $userId, int $year, int $month): int
    {
        return max(0, self::monthlyQuota() - self::usedQuotaForMonth($userId, $year, $month));
    }

    public static function activeOnDateForUser(int $userId, string $date): ?self
    {
        return self::query()
            ->where('user_id', $userId)
            ->where('status', 'approved')
            ->coveringDate($date)
            ->latest('id')
            ->first();
    }

    public static function hasOverlap(int $userId, string $startDate, string $endDate, ?int $excludeId = null): bool
    {
        return self::query()
            ->where('user_id', $userId)
            ->whereIn('status', ['pending', 'approved'])
            ->when($excludeId !== null, fn (Builder $q) => $q->where('id', '!=', $excludeId))
            ->whereDate('start_date', '<=', $endDate)
            ->whereDate('end_date', '>=', $startDate)
            ->exists();
    }

    public static function generateNumber(?Carbon $date = null): string
    {
        $ref = $date ?? now();
        $prefix = 'IZN-'.$ref->format('Ym').'-';

        $last = self::query()
            ->where('request_number', 'like', $prefix.'%')
            ->orderByDesc('id')
            ->value('request_number');

        $seq = 1;
        if ($last && preg_match('/(\d+)$/', $last, $m)) {
            $seq = ((int) $m[1]) + 1;
        }

        return $prefix.str_pad((string) $seq, 4, '0', STR_PAD_LEFT);
    }

    public function formattedDateRange(): string
    {
        if (! $this->start_date) {
            return '—';
        }
        if (! $this->end_date || $this->start_date->isSameDay($this->end_date)) {
            return $this->start_date->copy()->locale('id')->translatedFormat('d M Y');
        }

        return $this->start_date->copy()->locale('id')->translatedFormat('d M Y')
            .' – '
            .$this->end_date->copy()->locale('id')->translatedFormat('d M Y');
    }
}
