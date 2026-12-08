<?php

/**
 * @empresa Bigbitbyte
 *
 * @autor Antigravity
 *
 * @creado 08/diciembre/2026
 *
 * @descripción API REST del apartado Dueño de Salón (eventos en su salón, entregas/QR y croquis 2D desde 7 días antes).
 */

namespace App\Http\Controllers;

use App\Models\Event;
use App\Models\EventProviderBooking;
use App\Models\EventSpace;
use App\Models\Guest;
use App\Models\Table;
use App\Models\User;
use App\Models\Venue;
use App\Services\EventLifecycle;
use App\Services\FloorPlanService;
use App\Services\ProviderBookingService;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class VenueOwnerApiController extends Controller
{
    /**
     * Lista en tarjetas los eventos asignados al salón del usuario autenticado.
     */
    public function events(Request $request, ProviderBookingService $bookings, EventLifecycle $lifecycle): JsonResponse
    {
        $venue = $this->venue($request);
        $today = $lifecycle->today();

        $events = $venue->events()
            ->with(['user'])
            ->withCount([
                'providerBookings as scheduled_deliveries_count' => fn ($query) => $query->whereIn('status', [
                    EventProviderBooking::STATUS_CONFIRMED,
                    EventProviderBooking::STATUS_PAID,
                    EventProviderBooking::STATUS_DELIVERED,
                ]),
            ])
            ->whereNull('cancelled_at')
            ->whereDate('event_date', '>=', $today->subDay()->toDateString())
            ->orderBy('event_date')
            ->orderBy('id')
            ->get()
            ->map(fn (Event $event): array => [
                'id' => $event->id,
                'name' => $event->name,
                'category' => $event->category,
                'event_date' => $event->event_date->toDateString(),
                'event_time' => $event->event_time ?? '18:00',
                'guest_count' => $event->guest_count,
                'organizer_name' => $event->user?->name,
                'organizer_email' => $event->user?->email,
                'details_available' => $bookings->isVenueDetailAvailable($event),
                'details_available_from' => $bookings->venueAvailableFrom($event)->toDateString(),
                'scheduled_deliveries_count' => (int) $event->scheduled_deliveries_count,
            ]);

        return response()->json([
            'venue' => $venue,
            'events' => $events,
        ]);
    }

    /**
     * Devuelve el detalle extendido del evento (proveedores/escáner QR y acomodo 2D), habilitado 1 semana antes.
     */
    public function showEvent(
        Request $request,
        int $eventId,
        ProviderBookingService $bookings,
        FloorPlanService $floorPlan,
        EventLifecycle $lifecycle,
    ): JsonResponse {
        $venue = $this->venue($request);
        $event = $venue->events()->with(['user', 'venue'])->findOrFail($eventId);
        $available = $bookings->isVenueDetailAvailable($event);
        $availableFrom = $bookings->venueAvailableFrom($event);

        $summary = [
            'id' => $event->id,
            'name' => $event->name,
            'category' => $event->category,
            'event_date' => $event->event_date->toDateString(),
            'event_time' => $event->event_time ?? '18:00',
            'guest_count' => $event->guest_count,
            'organizer_name' => $event->user?->name,
            'organizer_email' => $event->user?->email,
            'rules' => $event->rules,
        ];

        if (! $available) {
            return response()->json([
                'venue' => $venue,
                'event' => $summary,
                'details_available' => false,
                'details_available_from' => $availableFrom->toDateString(),
                'message' => 'La lista de entregas de proveedores, el escáner QR y el acomodo de mesas estarán disponibles a partir del '.$availableFrom->format('d/m/Y').' (una semana antes del evento).',
                'deliveries' => [],
                'layout' => null,
            ]);
        }

        $floorPlan->ensureStage($event);
        $event->load(['tables.guestCategory', 'guests.category', 'eventSpaces']);
        $today = $lifecycle->today();

        $deliveries = $event->providerBookings()
            ->with(['provider', 'items'])
            ->whereIn('status', [
                EventProviderBooking::STATUS_CONFIRMED,
                EventProviderBooking::STATUS_PAID,
                EventProviderBooking::STATUS_DELIVERED,
            ])
            ->orderBy('delivery_date')
            ->orderBy('delivery_time')
            ->get()
            ->map(function (EventProviderBooking $booking) use ($today): array {
                $deliveryDate = $booking->delivery_date
                    ? CarbonImmutable::parse($booking->delivery_date->toDateString(), 'UTC')
                    : null;

                return [
                    'booking_id' => $booking->id,
                    'provider_id' => $booking->provider_id,
                    'provider_name' => $booking->provider->name,
                    'category' => $booking->provider->category,
                    'contact_info' => $booking->provider->contact_info,
                    'services' => $booking->items->pluck('name')->values()->all(),
                    'delivery_date' => $booking->delivery_date?->toDateString(),
                    'delivery_time' => $booking->delivery_time,
                    'delivery_notes' => $booking->delivery_notes,
                    'is_event_day_delivery' => $deliveryDate?->equalTo(CarbonImmutable::parse($booking->event->event_date->toDateString(), 'UTC')) ?? false,
                    'can_scan_today' => $booking->status === EventProviderBooking::STATUS_PAID
                        && $deliveryDate !== null
                        && $today->equalTo($deliveryDate),
                    'status' => $booking->status,
                    'status_label' => match ($booking->status) {
                        EventProviderBooking::STATUS_CONFIRMED => 'Confirmado (pago pendiente)',
                        EventProviderBooking::STATUS_PAID => 'Programado · Listo para recibir',
                        EventProviderBooking::STATUS_DELIVERED => 'Entregado y validado',
                        default => $booking->status,
                    },
                    'delivered_at' => $booking->delivered_at?->timezone(config('business.timezone'))->format('Y-m-d H:i'),
                ];
            })
            ->values();

        return response()->json([
            'venue' => $venue,
            'event' => $summary,
            'details_available' => true,
            'details_available_from' => $availableFrom->toDateString(),
            'deliveries' => $deliveries,
            'layout' => [
                'canvas_width' => FloorPlanService::CANVAS_WIDTH,
                'layout_preset' => $venue->layout_preset ?? 'classic',
                'is_two_floors' => ($venue->layout_preset ?? 'classic') === 'two_floors',
                'tables' => $event->tables->map(fn (Table $table): array => [
                    'id' => $table->id,
                    'table_number' => $table->table_number,
                    'capacity' => $table->capacity,
                    'shape' => $table->shape,
                    'width' => $table->width,
                    'height' => $table->height,
                    'position_x' => (float) $table->position_x,
                    'position_y' => (float) $table->position_y,
                    'floor' => (int) ($table->floor ?: 1),
                    'guest_category' => $table->guestCategory?->only('id', 'name', 'color', 'priority'),
                ])->values(),
                'spaces' => $event->eventSpaces->map(fn (EventSpace $space): array => [
                    'id' => $space->id,
                    'name' => $space->name,
                    'type' => $space->type,
                    'width' => $space->width,
                    'height' => $space->height,
                    'position_x' => (float) $space->position_x,
                    'position_y' => (float) $space->position_y,
                    'floor' => (int) ($space->floor ?: 1),
                ])->values(),
                'guests' => $event->guests
                    ->whereNotNull('table_id')
                    ->values()
                    ->map(fn (Guest $guest): array => [
                        'id' => $guest->id,
                        'name' => $guest->name,
                        'table_id' => $guest->table_id,
                        'seat_number' => $guest->seat_number,
                        'invitation_status' => $guest->invitation_status,
                        'category' => $guest->category?->only('id', 'name', 'color'),
                    ]),
            ],
        ]);
    }

    /**
     * Escanea el código QR del proveedor al llegar al salón y valida su entrega.
     */
    public function scanProviderQr(Request $request, int $eventId, ProviderBookingService $bookings): JsonResponse
    {
        $user = $request->user();
        abort_unless($user instanceof User, 401);

        $venue = $this->venue($request);
        $event = $venue->events()->findOrFail($eventId);

        $validated = $request->validate([
            'qr_token' => ['required', 'string', 'max:100'],
        ]);

        $delivered = $bookings->scanProviderQr($venue, $event, $validated['qr_token'], $user);

        return response()->json([
            'message' => "Entrega validada correctamente: {$delivered->provider->name}.",
            'delivery' => [
                'booking_id' => $delivered->id,
                'provider_name' => $delivered->provider->name,
                'services' => $delivered->items->pluck('name')->values()->all(),
                'delivery_date' => $delivered->delivery_date?->toDateString(),
                'delivery_time' => $delivered->delivery_time,
                'status' => $delivered->status,
                'delivered_at' => $delivered->delivered_at?->timezone(config('business.timezone'))->format('Y-m-d H:i'),
            ],
        ]);
    }

    private function venue(Request $request): Venue
    {
        $user = $request->user();
        abort_unless($user instanceof User, 401);

        return $user->venue()->firstOrFail();
    }
}
