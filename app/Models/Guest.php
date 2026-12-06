<?php

/**
 * @empresa Bigbitbyte
 *
 * @autor Ivan Hernandez Hinojosa
 *
 * @asistencia Claude (IA)
 *
 * @creado 20/noviembre/2026
 *
 * @modificado 05/diciembre/2026
 *
 * @descripción Representa a un invitado, su código QR, su silla y su respuesta a la invitación.
 */

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Guest extends Model
{
    public const STATUS_PENDING = 'pending';

    public const STATUS_CONFIRMED = 'confirmed';

    public const STATUS_REJECTED = 'rejected';

    /** @var list<string> */
    protected $fillable = ['event_id', 'name', 'email', 'category_id', 'guest_category_id', 'qr_token', 'invitation_status', 'table_id', 'seat_number', 'attended_at'];

    /** @var list<string> */
    protected $appends = ['category_id'];

    protected $attributes = [
        'invitation_status' => self::STATUS_PENDING,
        'status' => self::STATUS_PENDING,
    ];

    /** @return list<string> */
    public static function statuses(): array
    {
        return [self::STATUS_PENDING, self::STATUS_CONFIRMED, self::STATUS_REJECTED];
    }

    /**
     * Texto visible de un estado de invitación.
     */
    public static function statusLabel(string $status): string
    {
        return match ($status) {
            self::STATUS_CONFIRMED => 'confirmo asistencia',
            self::STATUS_REJECTED => 'rechazo invitación',
            default => 'pendiente',
        };
    }

    /** @return BelongsTo<Event, $this> */
    public function event(): BelongsTo
    {
        return $this->belongsTo(Event::class);
    }

    /** @return BelongsTo<GuestCategory, $this> */
    public function category(): BelongsTo
    {
        return $this->belongsTo(GuestCategory::class, 'guest_category_id');
    }

    /** @return BelongsTo<Table, $this> */
    public function table(): BelongsTo
    {
        return $this->belongsTo(Table::class);
    }

    /**
     * Mantiene el nombre category_id que consumen la web y la aplicación móvil.
     *
     * @return Attribute<int|null, mixed>
     */
    protected function categoryId(): Attribute
    {
        return Attribute::make(
            get: fn (): ?int => isset($this->attributes['guest_category_id']) ? (int) $this->attributes['guest_category_id'] : null,
            set: fn (mixed $value): array => ['guest_category_id' => $value],
        );
    }

    /** @return array<string, string> */
    /**
     * Respuesta del invitado. `status` e `invitation_status` guardan siempre el mismo valor.
     */
    protected function status(): Attribute
    {
        return Attribute::make(set: fn (string $value): array => ['status' => $value, 'invitation_status' => $value]);
    }

    protected function invitationStatus(): Attribute
    {
        return Attribute::make(set: fn (string $value): array => ['status' => $value, 'invitation_status' => $value]);
    }

    /**
     * Quien rechaza la invitación libera su silla.
     */
    protected static function booted(): void
    {
        static::saving(function (Guest $guest): void {
            if ($guest->invitation_status === self::STATUS_REJECTED) {
                $guest->table_id = null;
                $guest->seat_number = null;
            }
        });
    }

    protected function casts(): array
    {
        return [
            'seat_number' => 'integer',
            'attended_at' => 'datetime',
        ];
    }
}
