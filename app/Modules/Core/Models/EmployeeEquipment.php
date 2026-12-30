<?php

namespace App\Modules\Core\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EmployeeEquipment extends Model
{
    protected $table = 'employee_equipments';

    public const STATUSES = [
        'not_issued' => 'Belum Diberikan',
        'issued' => 'Sudah Diterima',
        'damaged_lost' => 'Rusak / Hilang',
        'returned' => 'Dikembalikan',
    ];

    public const SIZES = ['S', 'M', 'L', 'XL', 'XXL', 'XXXL'];

    protected $fillable = [
        'user_id',
        'equipment_item_id',
        'status',
        'item_number',
        'size',
        'quantity',
        'issued_date',
        'expires_at',
        'returned_date',
        'notes',
        'receipt_photo_path',
        'receipt_photo_mime',
        'receipt_photo_original_name',
        'receipt_photo_is_encrypted',
        'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'quantity' => 'integer',
            'issued_date' => 'date',
            'expires_at' => 'date',
            'returned_date' => 'date',
            'receipt_photo_is_encrypted' => 'boolean',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function item(): BelongsTo
    {
        return $this->belongsTo(EquipmentItem::class, 'equipment_item_id');
    }

    public function updatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public static function statusLabel(?string $status): string
    {
        return self::STATUSES[$status ?: 'not_issued'] ?? 'Belum Diberikan';
    }

    public static function statusShortLabel(?string $status): string
    {
        return match ($status ?: 'not_issued') {
            'issued' => 'Sudah',
            'damaged_lost' => 'Rusak/Hilang',
            'returned' => 'Kembali',
            default => 'Belum',
        };
    }

    public static function statusBadgeClass(?string $status): string
    {
        return match ($status ?: 'not_issued') {
            'issued' => 'bg-success',
            'damaged_lost' => 'bg-warning text-dark',
            'returned' => 'bg-secondary',
            default => 'bg-danger bg-opacity-10 text-danger border border-danger border-opacity-25',
        };
    }
}
