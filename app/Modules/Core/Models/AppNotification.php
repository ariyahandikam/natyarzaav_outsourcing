<?php

namespace App\Modules\Core\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AppNotification extends Model
{
    protected $fillable = [
        'user_id',
        'category',
        'title',
        'body',
        'url',
        'icon',
        'color',
        'read_at',
    ];

    protected function casts(): array
    {
        return [
            'read_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function isUnread(): bool
    {
        return $this->read_at === null;
    }

    public function iconWrapClass(): string
    {
        return match ($this->color) {
            'danger' => 'bg-danger-subtle text-danger',
            'success' => 'bg-success-subtle text-success',
            'warning' => 'bg-warning-subtle text-warning-emphasis',
            'info' => 'bg-info-subtle text-info-emphasis',
            default => 'bg-primary-subtle text-primary',
        };
    }

    public function categoryLabel(): string
    {
        return match ($this->category) {
            'warning' => 'Surat Peringatan',
            'announcement' => 'Berita & Acara',
            'training' => 'Bimtek & Pembinaan',
            'leave' => 'Izin & Cuti',
            'helpdesk' => 'Helpdesk Driver',
            'kasuistis' => 'Kasuistis',
            'attendance' => 'Pengingat Absensi',
            default => 'Notifikasi',
        };
    }
}
