<?php

/**
 * @empresa Bigbitbyte
 *
 * @autor Carlos González Laines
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
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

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
     * Reglas para subir o retirar la imagen general de marca del proveedor.
     *
     * @return array<string, list<string>>
     */
    public static function imageRules(): array
    {
        return [
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'remove_image' => ['sometimes', 'boolean'],
        ];
    }

    /**
     * Guarda la ficha y traslada el precio nuevo a los paquetes de catálogo.
     * Los paquetes que un evento ya eligió conservan su precio.
     *
     * @param  array<string, mixed>  $data
     */
    public function save(Provider $provider, array $data, ?UploadedFile $image = null): Provider
    {
        return DB::transaction(function () use ($provider, $data, $image): Provider {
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

            $this->storeBrandImage($provider, $image, (bool) ($data['remove_image'] ?? false));

            if (! $provider->services()->exists()) {
                $provider->services()->create([
                    'name' => $provider->name,
                    'category' => $provider->category ?: 'Servicio general',
                    'description' => $provider->description,
                    'price' => $provider->price,
                    'is_active' => $provider->is_active,
                ]);
            }

            if ($priceChanged) {
                $this->repriceCatalogPackages($provider);
            }

            return $provider;
        });
    }

    /**
     * Actualiza o elimina la imagen general de marca de un proveedor.
     */
    public function storeBrandImage(Provider $provider, ?UploadedFile $image = null, bool $removeImage = false): Provider
    {
        $disk = Storage::disk('local');
        $previousPath = $provider->image_path;

        if ($image instanceof UploadedFile) {
            $newPath = $image->store("provider-images/{$provider->id}", 'local');
            $provider->forceFill(['image_path' => $newPath, 'updated_at' => now()])->save();

            if (is_string($previousPath) && $previousPath !== '' && $previousPath !== $newPath) {
                $disk->delete($previousPath);
            }

            return $provider->refresh();
        }

        if ($removeImage && is_string($previousPath) && $previousPath !== '') {
            $provider->forceFill(['image_path' => null, 'updated_at' => now()])->save();
            $disk->delete($previousPath);

            return $provider->refresh();
        }

        return $provider;
    }

    /**
     * Mantiene el precio base de la ficha alineado con el servicio activo más económico del proveedor.
     */
    public function syncPrimaryPrice(Provider $provider): void
    {
        $minServicePrice = $provider->services()->where('is_active', true)->min('price');

        if ($minServicePrice !== null && (float) $minServicePrice !== (float) $provider->price) {
            $provider->update(['price' => $minServicePrice]);
            $this->repriceCatalogPackages($provider);
        }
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
