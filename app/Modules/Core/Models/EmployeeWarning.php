<?php

namespace App\Modules\Core\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

class EmployeeWarning extends Model
{
    public const CATEGORIES = [
        'absensi' => 'Kedisiplinan & Absensi',
        'sop_keselamatan' => 'Pelanggaran SOP & Keselamatan',
        'keluhan_klien' => 'Keluhan Penumpang / Klien',
        'administrasi' => 'Kelengkapan Administrasi',
        'etika_kerja' => 'Etika & Perilaku Kerja',
        'lainnya' => 'Pelanggaran Lainnya',
    ];

    protected $fillable = [
        'warning_number',
        'user_id',
        'level',
        'category',
        'subject',
        'description',
        'incident_date',
        'issued_date',
        'valid_until',
        'status',
        'evidence_path',
        'evidence_mime',
        'evidence_original_name',
        'evidence_is_encrypted',
        'signed_document_path',
        'signed_document_mime',
        'signed_document_original_name',
        'signed_document_is_encrypted',
        'issued_by',
        'revoked_by',
        'revoked_at',
        'revoke_reason',
    ];

    protected function casts(): array
    {
        return [
            'level' => 'integer',
            'incident_date' => 'date',
            'issued_date' => 'date',
            'valid_until' => 'date',
            'evidence_is_encrypted' => 'boolean',
            'signed_document_is_encrypted' => 'boolean',
            'revoked_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function issuer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'issued_by');
    }

    public function revoker(): BelongsTo
    {
        return $this->belongsTo(User::class, 'revoked_by');
    }

    public function scopeActiveOn(Builder $query, Carbon|string|null $date = null): Builder
    {
        $dateStr = $date instanceof Carbon
            ? $date->toDateString()
            : ($date ?: now()->toDateString());

        return $query
            ->where('status', 'active')
            ->whereDate('valid_until', '>=', $dateStr);
    }

    public function scopeExpiredOn(Builder $query, Carbon|string|null $date = null): Builder
    {
        $dateStr = $date instanceof Carbon
            ? $date->toDateString()
            : ($date ?: now()->toDateString());

        return $query
            ->where('status', 'active')
            ->whereDate('valid_until', '<', $dateStr);
    }

    public function isRevoked(): bool
    {
        return $this->status === 'revoked';
    }

    public function isExpired(): bool
    {
        return $this->status === 'active'
            && $this->valid_until !== null
            && $this->valid_until->lt(now()->startOfDay());
    }

    public function isCurrentlyActive(): bool
    {
        return $this->status === 'active' && ! $this->isExpired();
    }

    public function effectiveStatus(): string
    {
        if ($this->isRevoked()) {
            return 'revoked';
        }

        return $this->isExpired() ? 'expired' : 'active';
    }

    public function effectiveStatusLabel(): string
    {
        return match ($this->effectiveStatus()) {
            'active' => 'Aktif',
            'expired' => 'Kedaluwarsa',
            'revoked' => 'Dicabut',
            default => $this->status,
        };
    }

    public function effectiveStatusBadgeClass(): string
    {
        return match ($this->effectiveStatus()) {
            'active' => 'bg-success',
            'expired' => 'bg-secondary',
            'revoked' => 'bg-dark',
            default => 'bg-secondary',
        };
    }

    public function levelLabel(): string
    {
        return "SP {$this->level}";
    }

    public function levelFullLabel(): string
    {
        return match ($this->level) {
            1 => 'Surat Peringatan Pertama (SP 1)',
            2 => 'Surat Peringatan Kedua (SP 2)',
            3 => 'Surat Peringatan Ketiga / Terakhir (SP 3)',
            default => "Surat Peringatan {$this->level}",
        };
    }

    public function levelBadgeClass(): string
    {
        return match ($this->level) {
            1 => 'bg-warning text-dark',
            2 => 'kb-badge-sp2',
            3 => 'bg-danger text-white',
            default => 'bg-secondary',
        };
    }

    public function categoryLabel(): string
    {
        return self::CATEGORIES[$this->category] ?? ucfirst(str_replace('_', ' ', $this->category));
    }

    public function consequenceText(): string
    {
        return match ($this->level) {
            1 => 'Surat Peringatan Pertama (SP 1) ini diberikan sebagai teguran tertulis awal agar Saudara/i segera memperbaiki kinerja dan kedisiplinan. Apabila selama masa berlaku surat ini kembali terjadi pelanggaran, Perusahaan akan menerbitkan Surat Peringatan Kedua (SP 2) atau sanksi lebih lanjut sesuai ketentuan yang berlaku.',
            2 => 'Surat Peringatan Kedua (SP 2) ini merupakan peringatan lanjutan atas pelanggaran yang dilakukan. Apabila selama masa berlaku surat ini Saudara/i kembali melakukan pelanggaran, Perusahaan berhak menerbitkan Surat Peringatan Ketiga/Terakhir (SP 3) maupun tindakan disiplin lainnya sesuai peraturan Perusahaan.',
            3 => 'Surat Peringatan Ketiga (SP 3) ini merupakan peringatan terakhir dari Perusahaan. Apabila selama masa berlaku surat ini Saudara/i kembali melakukan pelanggaran atau tidak menunjukkan perbaikan, Perusahaan berhak mengambil tindakan Pemutusan Hubungan Kerja / Pemutusan Perjanjian Kerja (PKWT) serta pencabutan sertifikat sesuai ketentuan peraturan perundang-undangan dan perjanjian kerja.',
            default => 'Surat Peringatan ini wajib dipatuhi selama masa berlakunya.',
        };
    }
}
