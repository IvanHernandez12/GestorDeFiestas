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
 * @descripción Permite a un proveedor consultar y editar su propia ficha.
 */

namespace App\Http\Controllers;

use App\Models\EventProviderBooking;
use App\Models\Provider;
use App\Models\User;
use App\Services\ProviderBookingService;
use App\Services\ProviderCatalog;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ProviderProfileController extends Controller
{
    /**
     * Muestra el perfil del proveedor autenticado y sus servicios individuales.
     */
    public function edit(Request $request): Response
    {
        $provider = $this->provider($request);

        return Inertia::render('Provider/Profile', [
            'provider' => $provider,
            'services' => $provider->services()->orderBy('name')->get(),
            'packages' => $provider->packages()
                ->whereNull('packages.event_id')
                ->orderBy('name')
                ->get(['packages.id', 'name', 'category']),
        ]);
    }

    /**
     * Muestra los próximos eventos que solicitaron al proveedor, con chat y QR de entrega.
     */
    public function bookings(Request $request, ProviderBookingService $bookings): Response
    {
        $provider = $this->provider($request);

        $items = $provider->bookings()
            ->with(['event.venue', 'event.user', 'items', 'provider.services'])
            ->whereHas('event', fn ($query) => $query->whereNull('cancelled_at'))
            ->get()
            ->sortBy(fn (EventProviderBooking $booking): string => $booking->event->event_date->toDateString().'-'.$booking->id)
            ->values()
            ->map(fn (EventProviderBooking $booking): array => $bookings->serializeBooking($booking, 'provider'));

        return Inertia::render('Provider/Bookings', [
            'provider' => $provider,
            'bookings' => $items,
        ]);
    }

    /**
     * Entrega la imagen general de marca de un proveedor.
     */
    public function image(Provider $provider): StreamedResponse
    {
        $path = $provider->image_path;
        abort_if(! is_string($path) || $path === '' || ! Storage::disk('local')->exists($path), 404);

        return Storage::disk('local')->response($path);
    }

    /**
     * Guarda los cambios del perfil del proveedor.
     */
    public function update(Request $request, ProviderCatalog $catalog): RedirectResponse
    {
        $validated = $request->validate([
            ...ProviderCatalog::rules(),
            ...ProviderCatalog::imageRules(),
        ]);
        $catalog->save($this->provider($request), $validated, $request->file('image'));

        return back();
    }

    /**
     * Sube o reemplaza únicamente la imagen general de marca del proveedor.
     */
    public function updateImage(Request $request, ProviderCatalog $catalog): RedirectResponse
    {
        $request->validate([
            'image' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ]);

        $catalog->storeBrandImage($this->provider($request), $request->file('image'));

        return back();
    }

    /**
     * Retira la imagen general de marca para volver al icono del servicio.
     */
    public function destroyImage(Request $request, ProviderCatalog $catalog): RedirectResponse
    {
        $catalog->storeBrandImage($this->provider($request), removeImage: true);

        return back();
    }

    /**
     * Obtiene el perfil vinculado a la cuenta autenticada.
     */
    private function provider(Request $request): Provider
    {
        $user = $request->user();
        abort_unless($user instanceof User, 401);

        return $user->provider()->firstOrFail();
    }
}
