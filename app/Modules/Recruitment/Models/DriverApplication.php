<?php

namespace App\Modules\Recruitment\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class DriverApplication extends Model
{
    protected $fillable = [
        'application_code',
        'source',
        'user_id',
        'username',
        'identity_number',
        'nik',
        'name',
        'phone',
        'email',
        'gender',
        'birth_place',
        'birth_date',
        'address',
        'driver_license_number',
        'driver_license_type',
        'driver_license_expires_at',
        'route_preference',
        'experience_years',
        'applicant_notes',
        'status',
        'interview_scheduled_at',
        'interview_location',
        'interview_pic',
        'interview_notes',
        'interview_rescheduled_count',
        'interview_attended_at',
        'check_physical_id_verified',
        'check_driving_test',
        'check_orientation_completed',
        'assessment_notes',
        'revision_notes',
        'rejection_reason',
        'reviewed_by',
        'reviewed_at',
        'passed_at',
    ];

    protected function casts(): array
    {
        return [
            'birth_date' => 'date',
            'driver_license_expires_at' => 'date',
            'check_physical_id_verified' => 'boolean',
            'check_orientation_completed' => 'boolean',
            'reviewed_at' => 'datetime',
            'passed_at' => 'datetime',
            'interview_scheduled_at' => 'datetime',
            'interview_attended_at' => 'datetime',
            'interview_rescheduled_count' => 'integer',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function documents(): HasMany
    {
        return $this->hasMany(DriverApplicationDocument::class);
    }

    public function contract(): HasOne
    {
        return $this->hasOne(DriverContract::class)->latestOfMany();
    }

    public function statusLabel(): string
    {
        return match ($this->status) {
            'submitted' => 'Diajukan',
            'document_review' => 'Verifikasi Berkas',
            'revision_needed' => 'Perlu Revisi Berkas',
            'interview_scheduled' => 'Jadwal Wawancara',
            'assessment' => 'Penilaian & Orientasi',
            'passed' => 'Lulus Seleksi',
            'contracted' => 'Sudah Dikontrak',
            'rejected' => 'Ditolak',
            default => $this->status,
        };
    }

    public function statusBadgeClass(): string
    {
        return match ($this->status) {
            'submitted' => 'bg-secondary',
            'document_review' => 'bg-info text-dark',
            'revision_needed' => 'bg-warning text-dark',
            'interview_scheduled' => 'bg-primary-subtle text-primary border border-primary',
            'assessment' => 'bg-primary',
            'passed' => 'bg-success',
            'contracted' => 'bg-dark',
            'rejected' => 'bg-danger',
            default => 'bg-secondary',
        };
    }

    public function isLicenseExpired(): bool
    {
        return $this->driver_license_expires_at !== null && $this->driver_license_expires_at->isPast();
    }

    /**
     * Daftar berkas wajib (KTP & SIM) yang belum berstatus terverifikasi (valid).
     *
     * @return array<int, string>
     */
    public function unverifiedRequiredDocuments(): array
    {
        $docs = $this->relationLoaded('documents') ? $this->documents : $this->documents()->get();
        $missing = [];

        foreach (['ktp' => 'KTP', 'sim' => 'SIM'] as $type => $label) {
            $latest = $docs->where('document_type', $type)->sortByDesc('id')->first();
            if (! $latest || $latest->verification_status !== 'verified') {
                $missing[] = $label;
            }
        }

        return $missing;
    }

    public function hasVerifiedRequiredDocuments(): bool
    {
        return count($this->unverifiedRequiredDocuments()) === 0;
    }

    /**
     * Transisi tahap seleksi yang diizinkan secara berurutan (state machine).
     *
     * @return array<int, string>
     */
    public function allowedNextStages(): array
    {
        return match ($this->status) {
            'submitted' => ['document_review', 'revision_needed', 'rejected'],
            'document_review' => ['document_review', 'revision_needed', 'interview_scheduled', 'rejected'],
            'revision_needed' => ['document_review', 'rejected'],
            'interview_scheduled' => ['interview_scheduled', 'assessment', 'rejected'],
            'assessment' => ['assessment', 'passed', 'rejected'],
            default => [],
        };
    }

    public function formattedInterviewSchedule(): ?string
    {
        if (! $this->interview_scheduled_at) {
            return null;
        }

        return $this->interview_scheduled_at
            ->copy()
            ->locale('id')
            ->translatedFormat('l, d F Y · H:i') . ' WIB';
    }

    public function whatsappInterviewUrl(): ?string
    {
        if (! $this->interview_scheduled_at || empty($this->phone)) {
            return null;
        }

        $digits = preg_replace('/\D+/', '', (string) $this->phone) ?? '';
        if ($digits === '') {
            return null;
        }
        if (str_starts_with($digits, '0')) {
            $digits = '62' . substr($digits, 1);
        } elseif (! str_starts_with($digits, '62')) {
            $digits = '62' . $digits;
        }

        $hariTanggal = $this->interview_scheduled_at->copy()->locale('id')->translatedFormat('l, d F Y');
        $jam = $this->interview_scheduled_at->format('H:i');
        $lokasi = $this->interview_location ?: 'Kantor PT. Natyarza Artha Vardhana';
        $statusUrl = route('recruitment.public.status', [
            'code' => $this->application_code,
            'phone' => $this->phone,
        ]);

        $lines = [
            "Halo Bapak/Ibu {$this->name},",
            '',
            "Selamat! Berkas pendaftaran Mitra Driver PT. Natyarza Artha Vardhana Anda (Kode: {$this->application_code}) telah dinyatakan *VALID*.",
            '',
            'Anda diundang untuk mengikuti tahap *Wawancara* pada:',
            "• Hari/Tanggal : {$hariTanggal}",
            "• Jam          : {$jam} WIB",
            "• Lokasi       : {$lokasi}",
        ];

        if (! empty($this->interview_pic)) {
            $lines[] = "• Bertemu dgn  : {$this->interview_pic}";
        }
        if (! empty($this->interview_notes)) {
            $lines[] = "• Catatan      : {$this->interview_notes}";
        }

        $lines[] = '';
        $lines[] = "Cek detail jadwal kapan saja di: {$statusUrl}";
        $lines[] = '';
        $lines[] = 'Mohon konfirmasi kehadiran Anda dengan membalas pesan ini. Terima kasih.';

        return 'https://wa.me/' . $digits . '?text=' . rawurlencode(implode("\n", $lines));
    }
}
