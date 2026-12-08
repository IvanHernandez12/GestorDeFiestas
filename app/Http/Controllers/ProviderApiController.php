<?php

/**
 * @empresa Bigbitbyte
 *
 * @autor Antigravity
 *
 * @creado 08/diciembre/2026
 *
 * @descripción API REST y acciones del apartado de Proveedor (próximos eventos, chat, entrega/QR y catálogo de servicios).
 */

namespace App\Http\Controllers;

use App\Models\EventProviderBooking;
use App\Models\EventProviderBookingItem;
use App\Models\EventProviderMessage;
use App\Models\Provider;
use App\Models\User;
use App\Services\ProviderBookingService;
use App\Services\ProviderCatalog;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ProviderApiController extends Controller
{
    /**
     * Devuelve la ficha del proveedor autenticado y sus servicios registrados.
     */
    public function profile(Request $request): JsonResponse
    {
        $provider = $this->provider($request)->load('services');

        return response()->json([
            'provider' => $provider,
            'services' => $provider->services()->orderBy('name')->get(),
        ]);
    }

    /**
     * Actualiza la ficha general del proveedor autenticado.
     */
    public function updateProfile(Request $request, ProviderCatalog $catalog): JsonResponse
    {
        $validated = $request->validate([
            ...ProviderCatalog::rules(),
            ...ProviderCatalog::imageRules(),
        ]);

        $provider = $catalog->save(
            $this->provider($request),
            $validated,
            $request->file('image'),
        );

        return response()->json([
            'message' => 'Ficha actualizada.',
            'provider' => $provider->fresh('services'),
        ]);
    }

    /**
     * Sube o reemplaza la imagen general de marca del proveedor autenticado.
     */
    public function updateImage(Request $request, ProviderCatalog $catalog): JsonResponse
    {
        $request->validate([
            'image' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ]);

        $provider = $catalog->storeBrandImage($this->provider($request), $request->file('image'));

        return response()->json([
            'message' => 'Imagen de marca actualizada.',
            'provider' => $provider->fresh('services'),
        ]);
    }

    /**
     * Elimina la imagen general de marca del proveedor autenticado.
     */
    public function destroyImage(Request $request, ProviderCatalog $catalog): JsonResponse
    {
        $provider = $catalog->storeBrandImage($this->provider($request), removeImage: true);

        return response()->json([
            'message' => 'Imagen de marca eliminada.',
            'provider' => $provider->fresh('services'),
        ]);
    }

    /**
     * Lista todos los servicios y precios del proveedor (Opción 2 del menú móvil).
     */
    public function services(Request $request): JsonResponse
    {
        $provider = $this->provider($request);

        return response()->json([
            'services' => $provider->services()->orderBy('name')->get(),
        ]);
    }

    /**
     * Registra un nuevo servicio o paquete con su precio.
     */
    public function storeService(Request $request, ProviderCatalog $catalog): JsonResponse
    {
        $provider = $this->provider($request);
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'category' => ['nullable', 'string', 'max:100'],
            'description' => ['nullable', 'string', 'max:2000'],
            'price' => ['required', 'numeric', 'min:1', 'max:10000000'],
            'is_active' => ['sometimes', 'boolean'],
        ]);

        $service = $provider->services()->create([
            'name' => $validated['name'],
            'category' => $validated['category'] ?? ($provider->category ?: 'Servicio'),
            'description' => $validated['description'] ?? null,
            'price' => $validated['price'],
            'is_active' => $validated['is_active'] ?? true,
        ]);

        $catalog->syncPrimaryPrice($provider);

        return response()->json([
            'message' => 'Servicio agregado.',
            'service' => $service,
        ], 201);
    }

    /**
     * Edita un servicio o precio del proveedor.
     */
    public function updateService(Request $request, int $serviceId, ProviderCatalog $catalog): JsonResponse
    {
        $provider = $this->provider($request);
        $service = $provider->services()->findOrFail($serviceId);

        $validated = $request->validate([
            'name' => ['sometimes', 'required', 'string', 'max:255'],
            'category' => ['sometimes', 'required', 'string', 'max:100'],
            'description' => ['nullable', 'string', 'max:2000'],
            'price' => ['sometimes', 'required', 'numeric', 'min:1', 'max:10000000'],
            'is_active' => ['sometimes', 'boolean'],
        ]);

        $service->update($validated);
        $catalog->syncPrimaryPrice($provider);

        return response()->json([
            'message' => 'Servicio actualizado.',
            'service' => $service->fresh(),
        ]);
    }

    /**
     * Elimina un servicio del catálogo del proveedor (conservando al menos uno).
     */
    public function destroyService(Request $request, int $serviceId, ProviderCatalog $catalog): JsonResponse
    {
        $provider = $this->provider($request);
        $service = $provider->services()->findOrFail($serviceId);

        if ($provider->services()->count() <= 1) {
            return response()->json([
                'message' => 'Debes conservar al menos un servicio registrado en tu catálogo.',
            ], 422);
        }

        $service->delete();
        $catalog->syncPrimaryPrice($provider);

        return response()->json([
            'message' => 'Servicio eliminado.',
        ]);
    }

    /**
     * Lista en tarjetas los próximos eventos donde un organizador solicitó al proveedor (Opción 1 del menú móvil).
     */
    public function bookings(Request $request, ProviderBookingService $bookings): JsonResponse
    {
        $provider = $this->provider($request);

        $items = $provider->bookings()
            ->with(['event.venue', 'event.user', 'items', 'provider.services'])
            ->whereHas('event', fn ($query) => $query->whereNull('cancelled_at'))
            ->get()
            ->sortBy(fn (EventProviderBooking $booking): string => $booking->event->event_date->toDateString().'-'.$booking->id)
            ->values()
            ->map(fn (EventProviderBooking $booking): array => $bookings->serializeBooking($booking, 'provider'));

        return response()->json([
            'bookings' => $items,
        ]);
    }

    /**
     * Muestra el detalle completo de un evento contratado, sus mensajes de chat y estado del QR.
     */
    public function showBooking(Request $request, int $bookingId, ProviderBookingService $bookings): JsonResponse
    {
        $provider = $this->provider($request);
        $booking = $provider->bookings()
            ->with(['event.venue', 'event.user', 'items', 'provider.services', 'messages.sender'])
            ->findOrFail($bookingId);

        $bookings->markMessagesRead($booking, 'provider');

        return response()->json([
            'booking' => $bookings->serializeBooking($booking->fresh(['event.venue', 'event.user', 'items', 'provider.services']), 'provider'),
            'messages' => $this->formatMessages($booking),
        ]);
    }

    /**
     * Agrega más paquetes o conceptos cotizados por el proveedor a la solicitud del evento.
     */
    public function addBookingItem(Request $request, int $bookingId, ProviderBookingService $bookings): JsonResponse
    {
        $provider = $this->provider($request);
        $booking = $provider->bookings()->with('event')->findOrFail($bookingId);

        $validated = $request->validate([
            'provider_service_id' => ['nullable', 'integer'],
            'name' => ['required_without:provider_service_id', 'nullable', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:1000'],
            'unit_price' => ['required_without:provider_service_id', 'nullable', 'numeric', 'min:1', 'max:10000000'],
            'quantity' => ['sometimes', 'integer', 'min:1', 'max:100'],
        ]);

        $bookings->addItem($booking, $validated, 'provider');

        return response()->json([
            'message' => 'Concepto agregado a la solicitud.',
            'booking' => $bookings->serializeBooking($booking->fresh(['event.venue', 'event.user', 'items', 'provider.services']), 'provider'),
        ], 201);
    }

    /**
     * Quita un paquete o concepto cotizado mientras aún no se haya pagado.
     */
    public function removeBookingItem(Request $request, int $bookingId, int $itemId, ProviderBookingService $bookings): JsonResponse
    {
        $provider = $this->provider($request);
        $booking = $provider->bookings()->findOrFail($bookingId);
        $item = EventProviderBookingItem::query()
            ->where('event_provider_booking_id', $booking->id)
            ->findOrFail($itemId);

        $bookings->removeItem($booking, $item);

        return response()->json([
            'message' => 'Concepto eliminado.',
            'booking' => $bookings->serializeBooking($booking->fresh(['event.venue', 'event.user', 'items', 'provider.services']), 'provider'),
        ]);
    }

    /**
     * Confirma el paquete y define cuándo entregará el servicio (entre 1 semana antes y el día del evento).
     */
    public function confirmBooking(Request $request, int $bookingId, ProviderBookingService $bookings): JsonResponse
    {
        $provider = $this->provider($request);
        $booking = $provider->bookings()->findOrFail($bookingId);

        $validated = $request->validate([
            'delivery_date' => ['required', 'date_format:Y-m-d'],
            'delivery_time' => ['required', 'date_format:H:i'],
            'delivery_notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $updated = $bookings->confirmScheduleAndPackage(
            $booking,
            $validated['delivery_date'],
            $validated['delivery_time'],
            $validated['delivery_notes'] ?? null,
        );

        return response()->json([
            'message' => 'Entrega confirmada. El organizador ya puede realizar el pago.',
            'booking' => $bookings->serializeBooking($updated, 'provider'),
        ]);
    }

    /**
     * Devuelve el historial de mensajes del chat con el organizador.
     */
    public function messages(Request $request, int $bookingId, ProviderBookingService $bookings): JsonResponse
    {
        $provider = $this->provider($request);
        $booking = $provider->bookings()->with('messages.sender')->findOrFail($bookingId);
        $bookings->markMessagesRead($booking, 'provider');

        return response()->json([
            'messages' => $this->formatMessages($booking),
        ]);
    }

    /**
     * Envía un mensaje en el chat del evento como proveedor.
     */
    public function sendMessage(Request $request, int $bookingId, ProviderBookingService $bookings): JsonResponse
    {
        $user = $request->user();
        abort_unless($user instanceof User, 401);

        $provider = $this->provider($request);
        $booking = $provider->bookings()->findOrFail($bookingId);
        $validated = $request->validate([
            'body' => ['required', 'string', 'max:2000'],
        ]);

        $message = $bookings->sendMessage($booking, $user, 'provider', $validated['body']);

        return response()->json([
            'message' => $this->formatSingleMessage($message),
        ], 201);
    }

    private function provider(Request $request): Provider
    {
        $user = $request->user();
        abort_unless($user instanceof User, 401);

        return $user->provider()->firstOrFail();
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function formatMessages(EventProviderBooking $booking): array
    {
        return $booking->messages()
            ->with('sender')
            ->orderBy('id')
            ->get()
            ->map(fn (EventProviderMessage $message): array => $this->formatSingleMessage($message))
            ->values()
            ->all();
    }

    /**
     * @return array<string, mixed>
     */
    private function formatSingleMessage(EventProviderMessage $message): array
    {
        return [
            'id' => $message->id,
            'sender_user_id' => $message->sender_user_id,
            'sender_name' => $message->sender?->name ?? ($message->sender_role === 'provider' ? 'Proveedor' : 'Organizador'),
            'sender_role' => $message->sender_role,
            'body' => $message->body,
            'created_at' => $message->created_at?->timezone(config('business.timezone'))->format('Y-m-d H:i'),
        ];
    }
}
