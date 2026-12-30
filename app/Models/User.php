<?php

namespace App\Models;

use App\Modules\Attendance\Models\AttendanceCorrectionRequest;
use App\Modules\Attendance\Models\AttendanceEvent;
use App\Modules\Attendance\Models\AttendanceFaceProfile;
use App\Modules\Attendance\Models\AttendanceLocationUser;
use App\Modules\Attendance\Models\AttendanceSession;
use App\Modules\Attendance\Models\AttendanceUserSchedule;
use App\Modules\Attendance\Models\BiometricConsent;
use App\Modules\Core\Models\AccidentCase;
use App\Modules\Core\Models\DriverTicket;
use App\Modules\Core\Models\EmployeeBpjs;
use App\Modules\Core\Models\EmployeeEquipment;
use App\Modules\Core\Models\EmployeeWarning;
use App\Modules\Core\Models\TrainingAttendance;
use App\Modules\Core\Models\UserCategory;
use App\Modules\Core\Models\UserProfile;
use App\Modules\Recruitment\Models\DriverApplication;
use App\Modules\Recruitment\Models\DriverCertificate;
use App\Modules\Recruitment\Models\DriverContract;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable
{
    use HasFactory;
    use HasRoles;
    use Notifiable;

    public const MANAGEMENT_ROLES = ['Super Admin', 'Admin', 'Pimpinan'];

    protected $fillable = [
        'username',
        'identity_number',
        'name',
        'email',
        'phone',
        'password',
        'user_category_id',
        'status',
        'must_change_password',
        'temp_password_expires_at',
        'last_login_at',
        'deactivated_at',
        'deactivated_by',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'must_change_password' => 'boolean',
            'temp_password_expires_at' => 'datetime',
            'last_login_at' => 'datetime',
            'deactivated_at' => 'datetime',
        ];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(UserCategory::class, 'user_category_id');
    }

    public function profile(): HasOne
    {
        return $this->hasOne(UserProfile::class);
    }

    public function deactivatedByUser(): BelongsTo
    {
        return $this->belongsTo(self::class, 'deactivated_by');
    }

    public function locationAssignments(): HasMany
    {
        return $this->hasMany(AttendanceLocationUser::class);
    }

    public function scheduleAssignments(): HasMany
    {
        return $this->hasMany(AttendanceUserSchedule::class);
    }

    public function biometricConsents(): HasMany
    {
        return $this->hasMany(BiometricConsent::class);
    }

    public function faceProfiles(): HasMany
    {
        return $this->hasMany(AttendanceFaceProfile::class);
    }

    public function approvedFaceProfile(): HasOne
    {
        return $this->hasOne(AttendanceFaceProfile::class)->where('status', 'approved');
    }

    public function attendanceEvents(): HasMany
    {
        return $this->hasMany(AttendanceEvent::class);
    }

    public function attendanceSessions(): HasMany
    {
        return $this->hasMany(AttendanceSession::class);
    }

    public function openAttendanceSession(): HasOne
    {
        return $this->hasOne(AttendanceSession::class)->where('status', 'open');
    }

    public function correctionRequests(): HasMany
    {
        return $this->hasMany(AttendanceCorrectionRequest::class);
    }

    public function driverApplications(): HasMany
    {
        return $this->hasMany(DriverApplication::class);
    }

    public function driverContracts(): HasMany
    {
        return $this->hasMany(DriverContract::class);
    }

    public function latestDriverContract(): HasOne
    {
        return $this->hasOne(DriverContract::class)->latestOfMany();
    }

    public function driverCertificates(): HasMany
    {
        return $this->hasMany(DriverCertificate::class);
    }

    public function latestDriverCertificate(): HasOne
    {
        return $this->hasOne(DriverCertificate::class)->latestOfMany();
    }

    public function warnings(): HasMany
    {
        return $this->hasMany(EmployeeWarning::class)
            ->orderByDesc('issued_date')
            ->orderByDesc('id');
    }

    public function activeWarnings(): HasMany
    {
        return $this->hasMany(EmployeeWarning::class)
            ->where('status', 'active')
            ->whereDate('valid_until', '>=', now()->toDateString())
            ->orderByDesc('level')
            ->orderByDesc('issued_date')
            ->orderByDesc('id');
    }

    public function highestActiveWarning(): ?EmployeeWarning
    {
        if ($this->relationLoaded('activeWarnings')) {
            return $this->activeWarnings->first();
        }

        return $this->activeWarnings()->first();
    }

    public function recommendedNextWarningLevel(): int
    {
        $highest = $this->highestActiveWarning();
        if (! $highest) {
            return 1;
        }

        return min(3, $highest->level + 1);
    }

    public function bpjs(): HasOne
    {
        return $this->hasOne(EmployeeBpjs::class);
    }

    public function bpjsHealthStatus(): string
    {
        return $this->bpjs?->health_status ?? 'not_registered';
    }

    public function bpjsEmploymentStatus(): string
    {
        return $this->bpjs?->employment_status ?? 'not_registered';
    }

    public function trainingAttendances(): HasMany
    {
        return $this->hasMany(TrainingAttendance::class);
    }

    public function equipments(): HasMany
    {
        return $this->hasMany(EmployeeEquipment::class);
    }

    public function accidentCases(): HasMany
    {
        return $this->hasMany(AccidentCase::class)
            ->orderByDesc('incident_at')
            ->orderByDesc('id');
    }

    public function activeAccidentAdvanceTotal(): int
    {
        $cases = $this->relationLoaded('accidentCases')
            ? $this->accidentCases
            : $this->accidentCases()->get();

        return (int) $cases->sum(fn (AccidentCase $c) => $c->remainingAdvance());
    }

    public function helpdeskTickets(): HasMany
    {
        return $this->hasMany(DriverTicket::class)
            ->orderByDesc('created_at')
            ->orderByDesc('id');
    }

    public function scopeOperationalEmployees(Builder $query): Builder
    {
        return $query->whereDoesntHave('roles', fn (Builder $q) => $q->whereIn('name', self::MANAGEMENT_ROLES));
    }

    public function isManagementAccount(): bool
    {
        return $this->hasAnyRole(self::MANAGEMENT_ROLES);
    }

    public function isActive(): bool
    {
        return $this->status === 'active';
    }

    public function isDriver(): bool
    {
        return $this->category?->code === 'sopir_angkot';
    }

    public function requiresAttendance(): bool
    {
        return (bool) $this->category?->requires_attendance;
    }

    public function hasExpiredTempPassword(): bool
    {
        return $this->must_change_password
            && $this->temp_password_expires_at !== null
            && $this->temp_password_expires_at->isPast();
    }
}
