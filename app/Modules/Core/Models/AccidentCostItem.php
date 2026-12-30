<?php

namespace App\Modules\Core\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AccidentCostItem extends Model
{
    public const CATEGORY_LABELS = [
        'repair' => 'Bengkel & Sparepart',
        'third_party' => 'Ganti Rugi Pihak Ketiga',
        'medical' => 'Biaya Medis / RS',
        'towing' => 'Derek & Evakuasi',
        'admin_legal' => 'Administrasi / Kepolisian',
        'other' => 'Biaya Lainnya',
    ];

    protected $fillable = [
        'accident_case_id',
        'category',
        'description',
        'vendor_name',
        'amount',
        'cost_date',
        'receipt_path',
        'receipt_mime',
        'receipt_name',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'integer',
            'cost_date' => 'date',
        ];
    }

    public function accidentCase(): BelongsTo
    {
        return $this->belongsTo(AccidentCase::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function categoryLabel(): string
    {
        return self::CATEGORY_LABELS[$this->category] ?? $this->category;
    }
}
