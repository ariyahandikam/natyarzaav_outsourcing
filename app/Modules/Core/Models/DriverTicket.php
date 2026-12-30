<?php

namespace App\Modules\Core\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

class DriverTicket extends Model
{
    public const CATEGORY_LABELS = [
        'fleet' => 'Armada / Teknis',
        'route_passenger' => 'Rute / Penumpang / Lapangan',
        'admin_hr' => 'Administrasi / SDM / Dokumen',
        'app_attendance' => 'Aplikasi & Absensi',
        'other' => 'Lainnya',
    ];

    public const PRIORITY_LABELS = [
        'low' => 'Rendah',
        'medium' => 'Sedang',
        'urgent' => 'Mendesak',
    ];

    public const STATUS_LABELS = [
        'open' => 'Baru',
        'in_progress' => 'Diproses',
        'resolved' => 'Selesai',
        'rejected' => 'Ditolak / Tidak Valid',
    ];

    protected $fillable = [
        'ticket_number',
        'user_id',
        'submitted_by',
        'submitted_via',
        'category',
        'priority',
        'status',
        'subject',
        'description',
        'location',
        'vehicle_plate',
        'attachment_path',
        'attachment_mime',
        'attachment_name',
        'assigned_to',
        'resolution_note',
        'resolved_at',
    ];

    protected function casts(): array
    {
        return [
            'resolved_at' => 'datetime',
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

    public function assignee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }

    public function replies(): HasMany
    {
        return $this->hasMany(DriverTicketReply::class)->orderBy('created_at')->orderBy('id');
    }

    public static function generateTicketNumber(?Carbon $date = null): string
    {
        $dt = $date ?? now();
        $prefix = 'HDK/NAV/'.$dt->format('Y/m').'/';

        $latest = self::where('ticket_number', 'like', $prefix.'%')
            ->orderByDesc('ticket_number')
            ->value('ticket_number');

        $seq = 1;
        if ($latest && preg_match('/(\d+)$/', $latest, $m)) {
            $seq = ((int) $m[1]) + 1;
        }

        return $prefix.str_pad((string) $seq, 4, '0', STR_PAD_LEFT);
    }

    public function isOpenForReply(): bool
    {
        return in_array($this->status, ['open', 'in_progress'], true);
    }

    public function categoryLabel(): string
    {
        return self::CATEGORY_LABELS[$this->category] ?? $this->category;
    }

    public function priorityLabel(): string
    {
        return self::PRIORITY_LABELS[$this->priority] ?? $this->priority;
    }

    public function priorityBadgeClass(): string
    {
        return match ($this->priority) {
            'urgent' => 'bg-danger',
            'medium' => 'bg-warning text-dark',
            default => 'bg-light text-secondary border',
        };
    }

    public function statusLabel(): string
    {
        return self::STATUS_LABELS[$this->status] ?? $this->status;
    }

    public function statusBadgeClass(): string
    {
        return match ($this->status) {
            'open' => 'bg-danger-subtle text-danger border border-danger-subtle',
            'in_progress' => 'bg-primary-subtle text-primary border border-primary-subtle',
            'resolved' => 'bg-success-subtle text-success border border-success-subtle',
            'rejected' => 'bg-secondary-subtle text-secondary border',
            default => 'bg-light text-dark border',
        };
    }
}
