<?php

/**
 * @empresa Bigbitbyte
 *
 * @autor Carlos González Laines
 *
 * @asistencia Claude (IA)
 *
 * @creado 02/diciembre/2026
 *
 * @modificado 05/diciembre/2026
 *
 * @descripción Representa la compra de un cambio de plan para un evento.
 */

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PlanPurchase extends Model
{
    public const STATUS_PAID = 'paid';

    public const STATUS_PENDING = 'pending';

    /** Cobro recibido que ya no pudo aplicarse; requiere revisión de soporte. */
    public const STATUS_REVIEW = 'review';

    /** @var list<string> */
    protected $fillable = ['event_id', 'user_id', 'from_plan_id', 'to_plan_id', 'amount', 'status', 'reference', 'paid_at', 'mercadopago_preference_id', 'mercadopago_payment_id'];

    /** @return BelongsTo<Event, $this> */
    public function event(): BelongsTo
    {
        return $this->belongsTo(Event::class);
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'paid_at' => 'datetime',
        ];
    }
}
