<?php

namespace App\Modules\Core\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AccidentRepayment extends Model
{
    public const METHOD_LABELS = [
        'salary_deduction' => 'Potong Gaji / Insentif',
        'cash' => 'Tunai di Kantor',
        'transfer' => 'Transfer Bank',
        'other' => 'Lainnya',
    ];

    protected $fillable = [
        'accident_case_id',
        'paid_date',
        'amount',
        'method',
        'reference_note',
        'proof_path',
        'proof_mime',
        'proof_name',
        'recorded_by',
    ];

    protected function casts(): array
    {
        return [
            'paid_date' => 'date',
            'amount' => 'integer',
        ];
    }

    public function accidentCase(): BelongsTo
    {
        return $this->belongsTo(AccidentCase::class);
    }

    public function recorder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }

    public function methodLabel(): string
    {
        return self::METHOD_LABELS[$this->method] ?? $this->method;
    }
}
