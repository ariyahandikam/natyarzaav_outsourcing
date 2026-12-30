<?php

namespace App\Modules\Core\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

class AccidentCase extends Model
{
    public const SEVERITY_LABELS = [
        'minor' => 'Ringan',
        'moderate' => 'Sedang',
        'severe' => 'Berat',
    ];

    public const STATUS_LABELS = [
        'reported' => 'Dilaporkan',
        'investigating' => 'Investigasi',
        'in_repair' => 'Perbaikan & Biaya',
        'financing' => 'Proses Pembiayaan',
        'closed' => 'Selesai / Ditutup',
    ];

    public const FAULT_LABELS = [
        'investigating' => 'Masih Diselidiki',
        'driver' => 'Kelalaian Driver',
        'third_party' => 'Pihak Ketiga',
        'force_majeure' => 'Force Majeure / Kondisi Jalan',
        'shared' => 'Kesalahan Bersama',
    ];

    public const FINANCING_LABELS = [
        'undecided' => 'Belum Ditetapkan',
        'company_full' => 'Ditanggung Perusahaan',
        'driver_full' => 'Ditanggung Driver Langsung',
        'company_advance' => 'Ditalangi Perusahaan (Talangan)',
        'insurance_jkk' => 'Klaim Asuransi / BPJS JKK',
        'third_party' => 'Ditanggung Pihak Ketiga',
        'shared' => 'Skema Gabungan / Patungan',
    ];

    public const ADVANCE_STATUS_LABELS = [
        'none' => 'Tidak Ada Talangan',
        'pending_disbursement' => 'Menunggu Pencairan Talangan',
        'outstanding' => 'Ditalangi (Belum Lunas)',
        'partial' => 'Dicicil Sebagian',
        'paid_off' => 'Talangan Lunas',
        'waived' => 'Dibebaskan Perusahaan',
    ];

    protected $fillable = [
        'case_number',
        'user_id',
        'reported_by',
        'reported_via',
        'incident_at',
        'location',
        'vehicle_plate',
        'route_info',
        'severity',
        'status',
        'fault_party',
        'summary',
        'chronology',
        'damage_description',
        'injury_info',
        'third_party_info',
        'police_report_number',
        'bpjs_jkk_claimed',
        'bpjs_jkk_note',
        'evidence_photo_path',
        'evidence_photo_mime',
        'evidence_photo_name',
        'total_cost',
        'financing_scheme',
        'company_share',
        'insurance_share',
        'third_party_share',
        'driver_share',
        'advance_amount',
        'repaid_amount',
        'advance_status',
        'advance_disbursed_at',
        'installment_plan_note',
        'resolution_notes',
        'handled_by',
        'closed_at',
    ];

    protected function casts(): array
    {
        return [
            'incident_at' => 'datetime',
            'bpjs_jkk_claimed' => 'boolean',
            'total_cost' => 'integer',
            'company_share' => 'integer',
            'insurance_share' => 'integer',
            'third_party_share' => 'integer',
            'driver_share' => 'integer',
            'advance_amount' => 'integer',
            'repaid_amount' => 'integer',
            'advance_disbursed_at' => 'date',
            'closed_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function reporter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reported_by');
    }

    public function handler(): BelongsTo
    {
        return $this->belongsTo(User::class, 'handled_by');
    }

    public function costItems(): HasMany
    {
        return $this->hasMany(AccidentCostItem::class)->orderBy('cost_date')->orderBy('id');
    }

    public function repayments(): HasMany
    {
        return $this->hasMany(AccidentRepayment::class)->orderByDesc('paid_date')->orderByDesc('id');
    }

    public static function generateCaseNumber(?Carbon $date = null): string
    {
        $dt = $date ?? now();
        $prefix = 'KST/NAV/'.$dt->format('Y/m').'/';

        $latest = self::where('case_number', 'like', $prefix.'%')
            ->orderByDesc('case_number')
            ->value('case_number');

        $seq = 1;
        if ($latest && preg_match('/(\d+)$/', $latest, $m)) {
            $seq = ((int) $m[1]) + 1;
        }

        return $prefix.str_pad((string) $seq, 4, '0', STR_PAD_LEFT);
    }

    public static function formatRupiah(int $amount): string
    {
        return 'Rp '.number_format($amount, 0, ',', '.');
    }

    public function remainingAdvance(): int
    {
        if (in_array($this->advance_status, ['none', 'waived'], true)) {
            return 0;
        }

        return max(0, (int) $this->advance_amount - (int) $this->repaid_amount);
    }

    public function hasActiveAdvance(): bool
    {
        return $this->advance_amount > 0
            && in_array($this->advance_status, ['pending_disbursement', 'outstanding', 'partial'], true)
            && $this->remainingAdvance() > 0;
    }

    public function recalculateFinancials(): void
    {
        $totalCost = (int) $this->costItems()->sum('amount');
        $repaid = (int) $this->repayments()->sum('amount');
        $advance = (int) $this->advance_amount;
        $advanceStatus = $this->advance_status;

        if ($advanceStatus !== 'waived') {
            if ($advance <= 0) {
                $advanceStatus = 'none';
            } elseif ($repaid >= $advance) {
                $advanceStatus = 'paid_off';
            } elseif ($repaid > 0) {
                $advanceStatus = 'partial';
            } elseif (in_array($advanceStatus, ['none', 'partial', 'paid_off'], true)) {
                $advanceStatus = 'outstanding';
            }
        }

        $this->forceFill([
            'total_cost' => $totalCost,
            'repaid_amount' => $repaid,
            'advance_status' => $advanceStatus,
        ])->save();
    }

    public function severityLabel(): string
    {
        return self::SEVERITY_LABELS[$this->severity] ?? $this->severity;
    }

    public function severityBadgeClass(): string
    {
        return match ($this->severity) {
            'severe' => 'bg-danger',
            'moderate' => 'bg-warning text-dark',
            default => 'bg-info-subtle text-info-emphasis border border-info-subtle',
        };
    }

    public function statusLabel(): string
    {
        return self::STATUS_LABELS[$this->status] ?? $this->status;
    }

    public function statusBadgeClass(): string
    {
        return match ($this->status) {
            'reported' => 'bg-danger-subtle text-danger border border-danger-subtle',
            'investigating' => 'bg-warning-subtle text-warning-emphasis border border-warning-subtle',
            'in_repair' => 'bg-primary-subtle text-primary border border-primary-subtle',
            'financing' => 'bg-info-subtle text-info-emphasis border border-info-subtle',
            'closed' => 'bg-success-subtle text-success border border-success-subtle',
            default => 'bg-secondary-subtle text-secondary',
        };
    }

    public function faultLabel(): string
    {
        return self::FAULT_LABELS[$this->fault_party] ?? $this->fault_party;
    }

    public function financingLabel(): string
    {
        return self::FINANCING_LABELS[$this->financing_scheme] ?? $this->financing_scheme;
    }

    public function advanceStatusLabel(): string
    {
        return self::ADVANCE_STATUS_LABELS[$this->advance_status] ?? $this->advance_status;
    }

    public function advanceBadgeClass(): string
    {
        return match ($this->advance_status) {
            'pending_disbursement' => 'bg-secondary-subtle text-secondary border',
            'outstanding' => 'bg-danger-subtle text-danger border border-danger-subtle',
            'partial' => 'bg-warning-subtle text-warning-emphasis border border-warning-subtle',
            'paid_off' => 'bg-success-subtle text-success border border-success-subtle',
            'waived' => 'bg-info-subtle text-info-emphasis border border-info-subtle',
            default => 'bg-light text-muted border',
        };
    }
}
