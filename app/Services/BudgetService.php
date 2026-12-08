<?php

/**
 * @empresa Bigbitbyte
 *
 * @autor Ivan Hernandez Hinojosa
 *
 * @creado 02/diciembre/2026
 *
 * @modificado 05/diciembre/2026
 *
 * @descripción Calcula el presupuesto disponible y sugiere paquetes del catálogo.
 */

namespace App\Services;

use App\Models\Event;
use App\Models\Package;
use App\Models\Provider;
use App\Models\ProviderService;
use Illuminate\Database\Eloquent\Collection;

class BudgetService
{
    /**
     * Resta el precio mínimo del salón al presupuesto y limita el resultado a cero.
     */
    public function calculateAvailableBudget(Event $event): float
    {
        $event->loadMissing('venue');
        $totalBudgetInCents = (int) round((float) $event->total_budget * 100);
        $venueMinimumInCents = (int) round((float) ($event->venue?->min_price ?? 0) * 100);
        $paidPackagesInCents = (int) round(
            (float) $event->packages()->where('is_paid', true)->sum('estimated_price') * 100
        );

        return max(0, $totalBudgetInCents - $venueMinimumInCents - $paidPackagesInCents) / 100;
    }

    /**
     * Lista los proveedores disponibles, con el descuento del plan ya aplicado.
     *
     * @return Collection<int, Provider>
     */
    public function availableProviders(Event $event): Collection
    {
        $factor = (100 - $this->discountPercent($event)) / 100;

        return Provider::query()
            ->available()
            ->whereNotNull('price')
            ->with(['services' => fn ($query) => $query->where('is_active', true)->orderBy('price')])
            ->orderBy('category')
            ->orderBy('price')
            ->get(['id', 'name', 'category', 'price', 'capacity', 'contact_info', 'description', 'image_path', 'updated_at'])
            ->each(function (Provider $provider) use ($factor): void {
                $provider->price = round((float) $provider->price * $factor, 2);
                $provider->services->each(function (ProviderService $service) use ($factor): void {
                    $service->price = round((float) $service->price * $factor, 2);
                });
            });
    }

    /**
     * Porcentaje de descuento que otorga el plan del evento.
     */
    private function discountPercent(Event $event): int
    {
        return $event->effectivePlan()->hasModule('discounts') ? (int) config('business.provider_discount_percent') : 0;
    }

    /**
     * Busca paquetes de catálogo de la misma categoría que quepan en el presupuesto,
     * con el descuento del plan ya aplicado.
     *
     * @return Collection<int, Package>
     */
    public function suggestPackage(Event $event): Collection
    {
        $availableBudget = $this->calculateAvailableBudget($event);
        $discount = $this->discountPercent($event);
        $factor = (100 - $discount) / 100;

        $packages = Package::query()
            ->with(['providers' => fn ($query) => $query->available()])
            ->whereNull('event_id')
            ->where(fn ($query) => $query
                ->whereDoesntHave('providers')
                ->orWhereHas('providers', fn ($providers) => $providers->available()))
            ->where('category', $event->category)
            ->where('estimated_price', '<=', round($availableBudget / $factor, 2))
            ->orderBy('estimated_price')
            ->orderBy('id')
            ->get();

        if ($discount > 0) {
            $packages->each(function (Package $package) use ($factor): void {
                $package->estimated_price = round((float) $package->estimated_price * $factor, 2);
                $package->providers->each(function (Provider $provider) use ($factor): void {
                    $provider->pivot->price = round((float) $provider->pivot->price * $factor, 2);
                });
            });
        }

        return $packages;
    }
}
