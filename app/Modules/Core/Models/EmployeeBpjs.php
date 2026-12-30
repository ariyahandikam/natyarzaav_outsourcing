<?php

namespace App\Modules\Core\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EmployeeBpjs extends Model
{
    protected $table = 'employee_bpjs';

    public const STATUSES = [
        'not_registered' => 'Belum Terdaftar',
        'in_progress' => 'Dalam Proses',
        'active' => 'Terdaftar Aktif',
        'inactive' => 'Nonaktif',
    ];

    public const HEALTH_CLASSES = [
        'Kelas 1' => 'Kelas 1',
        'Kelas 2' => 'Kelas 2',
        'Kelas 3' => 'Kelas 3',
    ];

    public const EMPLOYMENT_PROGRAMS = [
        'JKK' => 'JKK — Jaminan Kecelakaan Kerja',
        'JKM' => 'JKM — Jaminan Kematian',
        'JHT' => 'JHT — Jaminan Hari Tua',
        'JP' => 'JP — Jaminan Pensiun',
        'JKP' => 'JKP — Jaminan Kehilangan Pekerjaan',
    ];

    protected $fillable = [
        'user_id',
        'health_status',
        'health_number',
        'health_class',
        'health_active_since',
        'health_card_path',
        'health_card_mime',
        'health_card_original_name',
        'health_card_is_encrypted',
        'employment_status',
        'employment_number',
        'employment_programs',
        'employment_active_since',
        'employment_card_path',
        'employment_card_mime',
        'employment_card_original_name',
        'employment_card_is_encrypted',
        'notes',
        'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'health_active_since' => 'date',
            'health_card_is_encrypted' => 'boolean',
            'employment_programs' => 'array',
            'employment_active_since' => 'date',
            'employment_card_is_encrypted' => 'boolean',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function updatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public static function statusLabel(?string $status): string
    {
        return self::STATUSES[$status ?: 'not_registered'] ?? 'Belum Terdaftar';
    }

    public static function statusShortLabel(?string $status): string
    {
        return match ($status ?: 'not_registered') {
            'active' => 'Terdaftar',
            'in_progress' => 'Proses',
            'inactive' => 'Nonaktif',
            default => 'Belum',
        };
    }

    public static function statusBadgeClass(?string $status): string
    {
        return match ($status ?: 'not_registered') {
            'active' => 'bg-success',
            'in_progress' => 'bg-warning text-dark',
            'inactive' => 'bg-secondary',
            default => 'bg-danger bg-opacity-10 text-danger border border-danger border-opacity-25',
        };
    }
}
