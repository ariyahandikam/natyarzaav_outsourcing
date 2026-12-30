<?php

namespace App\Modules\Core\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class EquipmentItem extends Model
{
    protected $fillable = [
        'code',
        'name',
        'has_size',
        'has_number',
        'has_expiry',
        'is_required',
        'is_active',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'has_size' => 'boolean',
            'has_number' => 'boolean',
            'has_expiry' => 'boolean',
            'is_required' => 'boolean',
            'is_active' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    public function employeeEquipments(): HasMany
    {
        return $this->hasMany(EmployeeEquipment::class);
    }

    public function shortName(): string
    {
        return match ($this->code) {
            'id_card' => 'ID Card',
            'seragam' => 'Seragam',
            'kip' => 'KIP',
            default => $this->name,
        };
    }
}
