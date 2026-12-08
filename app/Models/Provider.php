<?php

/**
 * @empresa Bigbitbyte
 *
 * @autor Ivan Hernandez Hinojosa
 *
 * @creado 13/noviembre/2026
 *
 * @modificado 03/diciembre/2026
 *
 * @descripción Representa un proveedor elegible para paquetes de eventos.
 */

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Provider extends Model
{
    /** @var list<string> */
    protected $fillable = ['user_id', 'name', 'category', 'price', 'capacity', 'contact_info', 'description', 'image_path', 'is_active'];

    /** @var list<string> */
    protected $hidden = ['image_path'];

    /** @var list<string> */
    protected $appends = ['image_url'];

    /** @var array<string, mixed> */
    protected $attributes = ['is_active' => true];

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Proveedores publicados cuya cuenta, si tienen, sigue activa.
     *
     * @param  Builder<Provider>  $query
     */
    #[Scope]
    protected function available(Builder $query): void
    {
        $query->where('providers.is_active', true)
            ->where(fn (Builder $inner) => $inner->whereNull('providers.user_id')->orWhereRelation('user', 'is_active', true));
    }

    /** @return BelongsToMany<Package, $this> */
    public function packages(): BelongsToMany
    {
        return $this->belongsToMany(Package::class)->withTimestamps();
    }

    /** @return HasMany<ProviderService, $this> */
    public function services(): HasMany
    {
        return $this->hasMany(ProviderService::class);
    }

    /** @return HasMany<EventProviderBooking, $this> */
    public function bookings(): HasMany
    {
        return $this->hasMany(EventProviderBooking::class);
    }

    /**
     * URL pública de la imagen de marca si el proveedor cargó una.
     *
     * @return Attribute<string|null, never>
     */
    protected function imageUrl(): Attribute
    {
        return Attribute::make(
            get: fn (): ?string => is_string($this->image_path) && $this->image_path !== '' && $this->id !== null
                ? route('providers.image', ['provider' => $this->id, 'v' => $this->updated_at?->timestamp ?? 1], false)
                : null,
        );
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['price' => 'decimal:2', 'capacity' => 'integer', 'is_active' => 'boolean'];
    }
}
