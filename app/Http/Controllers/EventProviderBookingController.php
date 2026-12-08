<?php

/**
 * @empresa Bigbitbyte
 *
 * @autor Antigravity
 *
 * @creado 08/diciembre/2026
 *
 * @descripción Gestiona las solicitudes del organizador a proveedores, el chat por servicio y el inicio de pago.
 */

namespace App\Http\Controllers;

use App\Models\Event;
use App\Models\EventProviderBooking;
use App\Models\EventProviderMessage;
use App\Models\User;
use App\Services\MercadoPagoSandbox;
use App\Services\ProviderBookingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Throwable;

class EventProviderBookingController extends Controller
{
    /**
     * Lista las contrataciones de proveedores de un evento del organizador.
     */
    public function index(Request $request, int $eventId, ProviderBookingService $bookings): JsonResponse
    {
        $event = $this->ownedEvent($request, $eventId);
        Gate::authorize('viewBudget', $event);

        $items = $event->providerBookings()
            ->with(['provider.services', 'items', 'event.venue', 'event.user'])
            ->latest('id')
            ->get()
            ->map(fn (EventProviderBooking $booking): array => $bookings->serializeBooking($booking, 'organizer'));

        return response()->json([
            'bookings' => $items,
        ]);
    }

    /**
     * Solicita los servicios de uno o varios proveedores para el evento sin realizar el cobro todavía.
     */
    public function store(Request $request, int $eventId, ProviderBookingService $bookings): JsonResponse
    {
        $user = $request->user();
        abort_unless($user instanceof User, 401);

        $event = $this->ownedEvent($request, $eventId);
        Gate::authorize('managePackages', $event);

        $validated = $request->validate([
            'package_id' => ['nullable', 'integer', 'exists:packages,id'],
            'provider_ids' => ['required_with:package_id', 'nullable', 'array', 'min:1'],
            'provider_ids.*' => ['integer', 'distinct', 'exists:providers,id'],
            'provider_service_ids' => ['required_without:package_id', 'nullable', 'array', 'min:1'],
            'provider_service_ids.*' => ['integer', 'distinct', 'exists:provider_services,id'],
        ]);

        $created = $bookings->requestFromOrganizer($event, $validated, $user);

        return response()->json([
            'message' => 'Solicitud enviada al proveedor. Acuerden la entrega por chat antes de pagar.',
            'bookings' => $created->map(fn (EventProviderBooking $booking): array => $bookings->serializeBooking($booking, 'organizer')),
        ], 201);
    }

    /**
     * Consulta los mensajes de chat con un proveedor contratado.
     */
    public function messages(Request $request, int $eventId, int $bookingId, ProviderBookingService $bookings): JsonResponse
    {
        $event = $this->ownedEvent($request, $eventId);
        Gate::authorize('viewBudget', $event);

        $booking = $event->providerBookings()->with('messages.sender')->findOrFail($bookingId);
        $bookings->markMessagesRead($booking, 'organizer');

        return response()->json([
            'booking' => $bookings->serializeBooking($booking, 'organizer'),
            'messages' => $booking->messages()
                ->with('sender')
                ->orderBy('id')
                ->get()
                ->map(fn (EventProviderMessage $message): array => $this->formatMessage($message)),
        ]);
    }

    /**
     * Envía un mensaje del organizador al proveedor en el chat del evento.
     */
    public function sendMessage(Request $request, int $eventId, int $bookingId, ProviderBookingService $bookings): JsonResponse
    {
        $user = $request->user();
        abort_unless($user instanceof User, 401);

        $event = $this->ownedEvent($request, $eventId);
        Gate::authorize('managePackages', $event);

        $booking = $event->providerBookings()->findOrFail($bookingId);
        $validated = $request->validate([
            'body' => ['required', 'string', 'max:2000'],
        ]);

        $message = $bookings->sendMessage($booking, $user, 'organizer', $validated['body']);

        return response()->json([
            'message' => $this->formatMessage($message),
        ], 201);
    }

    /**
     * Inicia el pago de una contratación ya confirmada por el proveedor (mínimo 1 día antes de la entrega).
     */
    public function pay(Request $request, int $eventId, int $bookingId, ProviderBookingService $bookings): JsonResponse
    {
        $event = $this->ownedEvent($request, $eventId);
        Gate::authorize('managePackages', $event);

        $booking = $event->providerBookings()->with(['provider', 'items'])->findOrFail($bookingId);
        $eventPackage = $bookings->preparePaymentPackage($booking);
        $total = (float) $eventPackage->estimated_price;

        if (config('services.payments.simulation')) {
            return response()->json([
                'init_point' => route('payments.simulate', [
                    'type' => 'package',
                    'id' => $eventPackage->id,
                ]),
                'reference_price' => $total,
                'charge_amount' => 1.00,
            ]);
        }

        $sandbox = app(MercadoPagoSandbox::class);

        if (! $sandbox->isConfigured()) {
            return response()->json(['message' => MercadoPagoSandbox::CONFIGURATION_MESSAGE], 503);
        }

        try {
            $preference = $sandbox->checkout(
                (string) $eventPackage->payment_reference,
                (string) $eventPackage->id,
                $eventPackage->name,
                sprintf('Precio acordado: $%.2f MXN. Cobro Sandbox: $1.00 MXN.', $total),
                [
                    'event_id' => $event->id,
                    'package_id' => $eventPackage->id,
                    'booking_id' => $booking->id,
                    'reference_price' => number_format($total, 2, '.', ''),
                ],
            );

            $eventPackage->update(['mercadopago_preference_id' => $preference['id']]);

            return response()->json([
                'init_point' => $preference['url'],
                'reference_price' => $total,
                'charge_amount' => 1.00,
            ]);
        } catch (Throwable $exception) {
            report($exception);

            return response()->json([
                'message' => 'No se pudo iniciar el pago del proveedor. Inténtalo de nuevo.',
            ], 502);
        }
    }

    private function ownedEvent(Request $request, int $eventId): Event
    {
        $user = $request->user();
        abort_unless($user instanceof User, 401);

        return $user->isSuperAdmin()
            ? Event::query()->findOrFail($eventId)
            : $user->events()->findOrFail($eventId);
    }

    /**
     * @return array<string, mixed>
     */
    private function formatMessage(EventProviderMessage $message): array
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
