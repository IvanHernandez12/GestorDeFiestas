<?php

/**
 * @empresa Bigbitbyte
 *
 * @autor Carlos González Laines
 *
 * @asistencia Claude (IA)
 *
 * @creado 03/diciembre/2026
 *
 * @modificado 05/diciembre/2026
 *
 * @descripción Administra las fichas de proveedores y su precio dentro de los paquetes de catálogo.
 */

namespace App\Services;

use App\Models\Package;
use App\Models\Provider;
use Illuminate\Support\Facades\DB;

class ProviderCatalog
{
    /**
     * Reglas compartidas por el superadministrador y el propio proveedor.
     *
     * @return array<string, list<string>>
     */
    public static function rules(): array
    {
        return [
            'business_name' => ['required', 'string', 'max:255'],
            'category' => ['required', 'string', 'max:100'],
            'price' => ['required', 'numeric', 'min:1', 'max:10000000'],
            'capacity' => ['nullable', 'integer', 'min:1', 'max:100000'],
            'contact_info' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:2000'],
            'is_listed' => ['required', 'boolean'],
        ];
    }

    /**
     * Guarda la ficha y traslada el precio nuevo a los paquetes de catálogo.
     * Los paquetes que un evento ya eligió conservan su precio.
     *
     * @param  array<string, mixed>  $data
     */
    public function save(Provider $provider, array $data): Provider
    {
        return DB::transaction(function () use ($provider, $data): Provider {
            $provider->fill([
                'name' => $data['business_name'],
                'category' => $data['category'],
                'price' => $data['price'],
                'capacity' => $data['capacity'] ?? null,
                'contact_info' => $data['contact_info'],
                'description' => $data['description'] ?? null,
                'is_active' => (bool) $data['is_listed'],
            ]);

            $priceChanged = $provider->exists && $provider->isDirty('price');
            $provider->save();

            if ($priceChanged) {
                $this->repriceCatalogPackages($provider);
            }

            return $provider;
        });
    }

    /**
     * Actualiza el precio de los paquetes de catálogo donde participa el proveedor.
     */
    private function repriceCatalogPackages(Provider $provider): void
    {
        $provider->packages()->whereNull('packages.event_id')->get()->each(function (Package $package) use ($provider): void {
            $package->providers()->updateExistingPivot($provider->id, ['price' => $provider->price]);
            $package->update(['estimated_price' => $package->providers()->sum('package_provider.price')]);
        });
    }
}
