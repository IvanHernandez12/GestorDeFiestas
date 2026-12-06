<?php

/**
 * @empresa Bigbitbyte
 *
 * @autor Ivan Hernandez Hinojosa
 *
 * @asistencia Claude (IA)
 *
 * @creado 02/diciembre/2026
 *
 * @modificado 05/diciembre/2026
 *
 * @descripción Representa un plan contratable por evento.
 */

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Plan extends Model
{
    use HasFactory;

    /** @var list<string> */
    protected $fillable = ['name', 'slug', 'price', 'max_guests', 'is_free', 'modules'];

    /**
     * Plan con el que inicia todo evento nuevo.
     */
    public static function free(): self
    {
        return self::fromCatalog('free');
    }

    /**
     * Obtiene un plan del catálogo configurado, creándolo si aún no existe.
     */
    public static function fromCatalog(string $slug): self
    {
        $definition = config("business.plans.{$slug}");
        unset($definition['features'], $definition['max_events']);

        return self::query()->firstOrCreate(['slug' => $slug], $definition);
    }

    /**
     * Número de eventos activos que cubre el plan.
     */
    public function maxEvents(): int
    {
        return (int) config("business.plans.{$this->slug}.max_events", 1);
    }

    /**
     * Indica si el plan incluye el módulo.
     */
    public function hasModule(string $module): bool
    {
        return in_array($module, $this->modules ?? [], true);
    }

    /** @return HasMany<Event, $this> */
    public function events(): HasMany
    {
        return $this->hasMany(Event::class);
    }

    /** @return HasMany<User, $this> */
    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'price' => 'decimal:2',
            'max_guests' => 'integer',
            'is_free' => 'boolean',
            'modules' => 'array',
        ];
    }
}
