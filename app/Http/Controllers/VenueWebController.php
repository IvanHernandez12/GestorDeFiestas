<?php

/**
 * @empresa Bigbitbyte
 *
 * @autor Antigravity
 *
 * @creado 08/diciembre/2026
 *
 * @descripción Vistas web del dueño de salón para revisar sus eventos, escanear QR de proveedores y consultar el croquis 2D.
 */

namespace App\Http\Controllers;

use App\Models\Event;
use App\Models\EventProviderBooking;
use App\Models\User;
use App\Models\Venue;
use App\Services\EventLifecycle;
use App\Services\FloorPlanService;
use App\Services\ProviderBookingService;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class VenueWebController extends Controller
{
    /**
     * Lista en tarjetas los eventos próximos programados en el salón del usuario.
     */
    public function index(Request $request, ProviderBookingService $bookings, EventLifecycle $lifecycle): Response
    {
        $venue = $this->venue($request);
        $today = $lifecycle->today();

        $events = $venue->events()
            ->with('user')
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
                'details_available' => $bookings->isVenueDetailAvailable($event),
                'details_available_from' => $bookings->venueAvailableFrom($event)->toDateString(),
                'scheduled_deliveries_count' => (int) $event->scheduled_deliveries_count,
            ]);

        return Inertia::render('Venue/Events', [
            'venue' => $venue,
            'events' => $events,
        ]);
    }

    /**
     * Muestra el detalle del evento en el salón (escaneo QR de entregas y croquis 2D, habilitados 1 semana antes).
     */
    public function show(
        Request $request,
        int $eventId,
        ProviderBookingService $bookings,
        FloorPlanService $floorPlan,
        EventLifecycle $lifecycle,
    ): Response {
        $venue = $this->venue($request);
        $event = $venue->events()->with(['user', 'venue'])->findOrFail($eventId);
        $available = $bookings->isVenueDetailAvailable($event);
        $availableFrom = $bookings->venueAvailableFrom($event);

        $deliveries = [];
        $tables = [];
        $spaces = [];
        $guests = [];

        if ($available) {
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
                        'provider_name' => $booking->provider->name,
                        'category' => $booking->provider->category,
                        'contact_info' => $booking->provider->contact_info,
                        'services' => $booking->items->pluck('name')->values()->all(),
                        'delivery_date' => $booking->delivery_date?->toDateString(),
                        'delivery_time' => $booking->delivery_time,
                        'delivery_notes' => $booking->delivery_notes,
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

            $tables = $event->tables;
            $spaces = $event->eventSpaces;
            $guests = $event->guests;
        }

        return Inertia::render('Venue/EventDetail', [
            'venue' => $venue,
            'event' => [
                'id' => $event->id,
                'name' => $event->name,
                'category' => $event->category,
                'event_date' => $event->event_date->toDateString(),
                'event_time' => $event->event_time ?? '18:00',
                'guest_count' => $event->guest_count,
                'organizer_name' => $event->user?->name,
                'venue_id' => $venue->id,
                'venue' => $venue,
                'rules' => $event->rules,
            ],
            'detailsAvailable' => $available,
            'detailsAvailableFrom' => $availableFrom->toDateString(),
            'deliveries' => $deliveries,
            'tables' => $tables,
            'spaces' => $spaces,
            'guests' => $guests,
        ]);
    }

    private function venue(Request $request): Venue
    {
        $user = $request->user();
        abort_unless($user instanceof User, 401);

        return $user->venue()->firstOrFail();
    }
}
