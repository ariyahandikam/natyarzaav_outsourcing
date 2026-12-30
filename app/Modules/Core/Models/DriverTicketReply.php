<?php

namespace App\Modules\Core\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DriverTicketReply extends Model
{
    protected $fillable = [
        'driver_ticket_id',
        'user_id',
        'is_staff',
        'message',
        'attachment_path',
        'attachment_mime',
        'attachment_name',
    ];

    protected function casts(): array
    {
        return [
            'is_staff' => 'boolean',
        ];
    }

    public function ticket(): BelongsTo
    {
        return $this->belongsTo(DriverTicket::class, 'driver_ticket_id');
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
