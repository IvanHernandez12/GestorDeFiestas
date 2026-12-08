<?php

/**
 * @empresa Bigbitbyte
 *
 * @autor Antigravity
 *
 * @creado 08/diciembre/2026
 *
 * @descripción Ítem o servicio cotizado dentro de la contratación de un proveedor en un evento.
 */

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EventProviderBookingItem extends Model
{
    /** @var list<string> */
    protected $fillable = [
        'event_provider_booking_id',
        'provider_service_id',
        'name',
        'description',
        'unit_price',
        'quantity',
        'added_by',
    ];

    /** @return BelongsTo<EventProviderBooking, $this> */
    public function booking(): BelongsTo
    {
        return $this->belongsTo(EventProviderBooking::class, 'event_provider_booking_id');
    }

    /** @return BelongsTo<ProviderService, $this> */
    public function providerService(): BelongsTo
    {
        return $this->belongsTo(ProviderService::class);
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'unit_price' => 'decimal:2',
            'quantity' => 'integer',
        ];
    }
}
