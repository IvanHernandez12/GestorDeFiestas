<?php

/**
 * @empresa Bigbitbyte
 *
 * @autor Antigravity
 *
 * @creado 08/diciembre/2026
 *
 * @descripción Representa la contratación de un proveedor para un evento, con acuerdo de entrega, pago y QR.
 */

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class EventProviderBooking extends Model
{
    public const STATUS_REQUESTED = 'requested';

    public const STATUS_CONFIRMED = 'confirmed';

    public const STATUS_PAID = 'paid';

    public const STATUS_DELIVERED = 'delivered';

    public const STATUS_CANCELLED = 'cancelled';

    /** @var list<string> */
    protected $fillable = [
        'event_id',
        'provider_id',
        'package_id',
        'status',
        'delivery_date',
        'delivery_time',
        'delivery_notes',
        'confirmed_at',
        'paid_at',
        'delivered_at',
        'qr_token',
        'scanned_by_user_id',
    ];

    /** @return BelongsTo<Event, $this> */
    public function event(): BelongsTo
    {
        return $this->belongsTo(Event::class);
    }

    /** @return BelongsTo<Provider, $this> */
    public function provider(): BelongsTo
    {
        return $this->belongsTo(Provider::class);
    }

    /** @return BelongsTo<Package, $this> */
    public function package(): BelongsTo
    {
        return $this->belongsTo(Package::class);
    }

    /** @return BelongsTo<User, $this> */
    public function scannedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'scanned_by_user_id');
    }

    /** @return HasMany<EventProviderBookingItem, $this> */
    public function items(): HasMany
    {
        return $this->hasMany(EventProviderBookingItem::class);
    }

    /** @return HasMany<EventProviderMessage, $this> */
    public function messages(): HasMany
    {
        return $this->hasMany(EventProviderMessage::class);
    }

    /**
     * Total acumulado de los paquetes/servicios incluidos en la contratación.
     */
    public function totalAmount(): float
    {
        $items = $this->relationLoaded('items') ? $this->items : $this->items()->get();

        $cents = $items->sum(
            fn (EventProviderBookingItem $item): int => (int) round((float) $item->unit_price * 100) * max(1, (int) $item->quantity),
        );

        return round($cents / 100, 2);
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'delivery_date' => 'date',
            'confirmed_at' => 'datetime',
            'paid_at' => 'datetime',
            'delivered_at' => 'datetime',
        ];
    }
}
