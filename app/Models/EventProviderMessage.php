<?php

/**
 * @empresa Bigbitbyte
 *
 * @autor Antigravity
 *
 * @creado 08/diciembre/2026
 *
 * @descripción Mensaje de chat entre el organizador del evento y el proveedor contratado.
 */

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EventProviderMessage extends Model
{
    /** @var list<string> */
    protected $fillable = [
        'event_provider_booking_id',
        'sender_user_id',
        'sender_role',
        'body',
        'read_at',
    ];

    /** @return BelongsTo<EventProviderBooking, $this> */
    public function booking(): BelongsTo
    {
        return $this->belongsTo(EventProviderBooking::class, 'event_provider_booking_id');
    }

    /** @return BelongsTo<User, $this> */
    public function sender(): BelongsTo
    {
        return $this->belongsTo(User::class, 'sender_user_id');
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'read_at' => 'datetime',
        ];
    }
}
