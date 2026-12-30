<?php

namespace App\Modules\Core\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TrainingAttendance extends Model
{
    public const STATUSES = [
        'invited' => 'Belum Absen',
        'present' => 'Hadir',
        'excused' => 'Izin',
        'absent' => 'Tidak Hadir',
    ];

    protected $fillable = [
        'training_session_id',
        'user_id',
        'status',
        'checked_in_at',
        'attendance_method',
        'notes',
        'marked_by',
    ];

    protected function casts(): array
    {
        return [
            'checked_in_at' => 'datetime',
        ];
    }

    public function session(): BelongsTo
    {
        return $this->belongsTo(TrainingSession::class, 'training_session_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function marker(): BelongsTo
    {
        return $this->belongsTo(User::class, 'marked_by');
    }

    public function statusLabel(): string
    {
        return self::STATUSES[$this->status] ?? ucfirst($this->status);
    }

    public function statusBadgeClass(): string
    {
        return match ($this->status) {
            'present' => 'bg-success',
            'excused' => 'bg-warning text-dark',
            'absent' => 'bg-danger',
            default => 'bg-light text-muted border',
        };
    }

    public function methodLabel(): string
    {
        return match ($this->attendance_method) {
            'self_code' => 'Mandiri (Kode/QR)',
            'admin_manual' => 'Checklist Admin',
            default => '—',
        };
    }
}
