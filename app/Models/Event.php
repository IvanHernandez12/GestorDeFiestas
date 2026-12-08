<?php

/**
 * @empresa Bigbitbyte
 *
 * @autor Ivan Hernandez Hinojosa
 *
 * @creado 13/noviembre/2026
 *
 * @modificado 25/noviembre/2026
 *
 * @descripción Representa un evento creado por un usuario.
 */

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use LogicException;

class Event extends Model
{
    /** @var list<string> */
    protected $fillable = ['user_id', 'venue_id', 'custom_width_m', 'custom_height_m', 'stage_removed', 'name', 'category', 'event_date', 'event_time', 'guest_count', 'total_budget', 'rules', 'public_uuid', 'plan_id', 'date_confirmed_at', 'cancelled_at'];

    /**
     * Una fecha confirmada es irreversible.
     */
    protected static function booted(): void
    {
        static::updating(function (Event $event): void {
            if ($event->getOriginal('date_confirmed_at') !== null && $event->isDirty('event_date')) {
                throw new LogicException('La fecha de un evento confirmado no puede modificarse.');
            }
        });
    }

    /**
     * Plan del evento; los eventos sin plan operan como Gratuitos.
     */
    public function effectivePlan(): Plan
    {
        return $this->plan ?? Plan::free();
    }

    /** @return BelongsTo<Plan, $this> */
    public function plan(): BelongsTo
    {
        return $this->belongsTo(Plan::class);
    }

    /** @return HasMany<PlanPurchase, $this> */
    public function planPurchases(): HasMany
    {
        return $this->hasMany(PlanPurchase::class);
    }

    /** @return HasMany<EventPhoto, $this> */
    public function photos(): HasMany
    {
        return $this->hasMany(EventPhoto::class);
    }

    /** @return HasMany<EventActivity, $this> */
    public function activities(): HasMany
    {
        return $this->hasMany(EventActivity::class);
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return BelongsTo<Venue, $this> */
    public function venue(): BelongsTo
    {
        return $this->belongsTo(Venue::class);
    }

    /** @return HasMany<GuestCategory, $this> */
    public function guestCategories(): HasMany
    {
        return $this->hasMany(GuestCategory::class);
    }

    /** @return HasMany<Guest, $this> */
    public function guests(): HasMany
    {
        return $this->hasMany(Guest::class);
    }

    /** @return HasMany<EventSpace, $this> */
    public function eventSpaces(): HasMany
    {
        return $this->hasMany(EventSpace::class);
    }

    /** @return HasMany<Table, $this> */
    public function tables(): HasMany
    {
        return $this->hasMany(Table::class);
    }

    /** @return HasMany<Package, $this> */
    public function packages(): HasMany
    {
        return $this->hasMany(Package::class);
    }

    /** @return HasMany<EventProviderBooking, $this> */
    public function providerBookings(): HasMany
    {
        return $this->hasMany(EventProviderBooking::class);
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'event_date' => 'date',
            'guest_count' => 'integer',
            'custom_width_m' => 'float',
            'custom_height_m' => 'float',
            'stage_removed' => 'boolean',
            'total_budget' => 'decimal:2',
            'date_confirmed_at' => 'datetime',
            'cancelled_at' => 'datetime',
        ];
    }
}
