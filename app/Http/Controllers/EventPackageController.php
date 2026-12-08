<?php

/**
 * @empresa Bigbitbyte
 *
 * @autor Ivan Hernandez Hinojosa
 *
 * @creado 14/noviembre/2026
 *
 * @modificado 03/diciembre/2026
 *
 * @descripción Recomienda paquetes y guarda la selección de proveedores de un evento.
 */

namespace App\Http\Controllers;

use App\Models\EventProviderBooking;
use App\Models\User;
use App\Services\BudgetService;
use App\Services\ProviderBookingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class EventPackageController extends Controller
{
    /**
     * Devuelve los paquetes del tipo de evento que caben en el presupuesto disponible.
     */
    public function index(Request $request, int $eventId, BudgetService $budgetService, ProviderBookingService $bookings): JsonResponse
    {
        $user = $request->user();
        abort_unless($user instanceof User, 401);

        $event = $user->events()->with('venue')->findOrFail($eventId);
        Gate::authorize('viewBudget', $event);
        $availableBudget = $budgetService->calculateAvailableBudget($event);

        return response()->json([
            'available_budget' => $availableBudget,
            'packages' => $budgetService->suggestPackage($event),
            'providers' => $budgetService->availableProviders($event),
            'bookings' => $event->providerBookings()
                ->with(['provider.services', 'items', 'event.venue', 'event.user'])
                ->get()
                ->map(fn (EventProviderBooking $booking): array => $bookings->serializeBooking($booking, 'organizer')),
        ]);
    }
}
