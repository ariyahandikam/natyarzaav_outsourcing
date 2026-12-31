<?php

namespace App\Modules\Attendance\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AttendanceGeoPreflight extends Model
{
    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = [
        'id',
        'user_id',
        'session_hash',
        'action',
        'client_source',
        'is_mock_location',
        'status',
        'retry_count',
        'latitude',
        'longitude',
        'accuracy_m',
        'gps_time',
        'nearest_location_id',
        'distance_m',
        'geo_zone',
        'reject_reason',
        'expires_at',
        'consumed_at',
    ];

    protected function casts(): array
    {
        return [
            'retry_count' => 'integer',
            'is_mock_location' => 'boolean',
            'latitude' => 'float',
            'longitude' => 'float',
            'accuracy_m' => 'float',
            'distance_m' => 'float',
            'gps_time' => 'datetime',
            'expires_at' => 'datetime',
            'consumed_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function nearestLocation(): BelongsTo
    {
        return $this->belongsTo(AttendanceLocation::class, 'nearest_location_id');
    }

    public function isExpired(): bool
    {
        return $this->expires_at->isPast();
    }
}
