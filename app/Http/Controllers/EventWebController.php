<?php

/**
 * @empresa Bigbitbyte
 *
 * @autor Ivan Hernandez Hinojosa
 *
 * @creado 13/noviembre/2026
 *
 * @modificado 05/diciembre/2026
 *
 * @descripción Renderiza las páginas Inertia del panel de eventos y administra su plano de mesas.
 */

namespace App\Http\Controllers;

use App\Enums\EventPhase;
use App\Models\Event;
use App\Models\EventProviderBooking;
use App\Models\GuestCategory;
use App\Models\Plan;
use App\Models\Table;
use App\Models\User;
use App\Models\Venue;
use App\Services\EventAccess;
use App\Services\EventActivityLogger;
use App\Services\EventLifecycle;
use App\Services\FloorPlanService;
use App\Services\PlanLimitService;
use App\Services\ProviderBookingService;
use App\Services\TableDistributionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use InvalidArgumentException;

class EventWebController extends Controller
{
    /**
     * Muestra el evento en curso y los eventos pasados todavía consultables.
     */
    public function index(Request $request, EventAccess $access, EventLifecycle $lifecycle): Response
    {
        $user = $request->user();
        abort_unless($user instanceof User, 401);

        [$past, $current] = $user->events()
            ->with(['venue', 'plan', 'tables.guestCategory'])
            ->withCount('photos')
            ->latest('event_date')
            ->latest('id')
            ->get()
            ->filter(fn (Event $event): bool => $access->allows($event, 'view'))
            ->partition(fn (Event $event): bool => $lifecycle->phaseFor($event) === EventPhase::Past);

        return Inertia::render('Events/Index', [
            'events' => $current->map(fn (Event $event): array => $access->present($event))->values(),
            'pastEvents' => $past->map(fn (Event $event): array => [
                ...$access->present($event),
                'available_until' => $event->event_date->copy()->addDays(1 + (int) config('business.history_days'))->toDateString(),
            ])->values(),
        ]);
    }

    /**
     * Muestra los detalles de un evento propio según su etapa y plan.
     */
    public function show(Request $request, int $eventId, EventAccess $access, FloorPlanService $floorPlan, ProviderBookingService $bookings): Response
    {
        $user = $request->user();
        abort_unless($user instanceof User, 401);

        $event = $user->events()->findOrFail($eventId);
        Gate::authorize('view', $event);
        $floorPlan->ensureStage($event);
        $event->load(['venue', 'plan', 'guestCategories', 'tables.guestCategory', 'eventSpaces', 'packages.providers']);

        $providerBookings = $access->allows($event, 'viewBudget')
            ? $event->providerBookings()
                ->with(['provider.services', 'items', 'event.venue', 'event.user'])
                ->latest('id')
                ->get()
                ->map(fn (EventProviderBooking $booking): array => $bookings->serializeBooking($booking, 'organizer'))
                ->values()
            : [];

        return Inertia::render('Events/Show', [
            'event' => $access->present($event),
            'venues' => Venue::query()->orderBy('capacity')->get(['id', 'name', 'address', 'capacity', 'layout_preset', 'min_price']),
            'providerBookings' => $providerBookings,
        ]);
    }

    /**
     * Actualiza los datos editables de un evento en planeación. La fecha nunca cambia.
     */
    public function update(Request $request, int $eventId, TableDistributionService $tables, EventActivityLogger $logger, PlanLimitService $planLimits, FloorPlanService $floorPlan): JsonResponse
    {
        $user = $request->user();
        abort_unless($user instanceof User, 401);
        $event = $user->events()->with('plan')->findOrFail($eventId);
        Gate::authorize('update', $event);

        $plan = $event->effectivePlan();
        $paid = (float) $event->packages()->where('is_paid', true)->sum('estimated_price');
        $registeredGuests = $event->guests()->count();

        $validated = $request->validate([
            'name' => ['sometimes', 'required', 'string', 'max:255'],
            'event_time' => ['sometimes', 'required', 'date_format:H:i'],
            'rules' => ['sometimes', 'nullable', 'string', 'max:5000'],
            'venue_id' => ['sometimes', 'nullable', 'integer', 'exists:venues,id'],
            'custom_width_m' => ['sometimes', 'nullable', 'numeric', 'min:2', 'max:500'],
            'custom_height_m' => ['sometimes', 'nullable', 'numeric', 'min:2', 'max:500'],
            'total_budget' => $plan->hasModule('budget')
                ? ['sometimes', 'numeric', 'min:'.max(5000, $paid), 'max:100000000']
                : ['prohibited'],
            'guest_count' => ['sometimes', 'integer', 'min:'.max(1, $registeredGuests), 'max:'.$plan->max_guests],
            'event_date' => ['prohibited'],
        ], [
            'event_date.prohibited' => 'La fecha confirmada no puede modificarse.',
            'total_budget.prohibited' => 'Tu plan actual no incluye presupuesto.',
            'guest_count.max' => "Tu plan permite hasta {$plan->max_guests} invitados.",
            'guest_count.min' => 'El total no puede ser menor que los invitados ya registrados ('.max(1, $registeredGuests).').',
            'total_budget.min' => $paid > 5000
                ? 'Ya has pagado $'.number_format($paid, 2).' en paquetes: el presupuesto no puede ser menor.'
                : 'El presupuesto mínimo es de $5,000.',
        ]);

        DB::transaction(function () use ($event, $validated, $tables, $logger, $user, $planLimits, $floorPlan): void {
            $lockedEvent = Event::query()->whereKey($event->id)->lockForUpdate()->firstOrFail();
            $guestCount = $validated['guest_count'] ?? null;
            unset($validated['guest_count']);
            $lockedEvent->fill($validated);
            $newGuestCount = (int) ($guestCount ?? $lockedEvent->guest_count);

            // Solo se revisa el cupo cuando cambian el salón o el total, para no bloquear otras ediciones.
            if ($lockedEvent->isDirty('venue_id') || $newGuestCount !== (int) $lockedEvent->guest_count) {
                $venueError = $planLimits->venueCapacityError($lockedEvent->venue()->first(), $newGuestCount);

                if ($venueError !== null) {
                    throw ValidationException::withMessages([$lockedEvent->isDirty('venue_id') ? 'venue_id' : 'guest_count' => $venueError]);
                }
            }

            $venueChanged = $lockedEvent->isDirty('venue_id');
            if ($venueChanged && $lockedEvent->venue_id !== null) {
                $lockedEvent->custom_width_m = null;
                $lockedEvent->custom_height_m = null;
            } elseif (isset($validated['custom_width_m'], $validated['custom_height_m'])) {
                $lockedEvent->venue_id = null;
            }

            $lockedEvent->save();

            if ($guestCount !== null && (int) $guestCount !== (int) $lockedEvent->guest_count) {
                try {
                    $tables->resize($lockedEvent, (int) $guestCount);
                } catch (InvalidArgumentException $exception) {
                    throw ValidationException::withMessages(['guest_count' => $exception->getMessage()]);
                }
            }

            if ($venueChanged && $lockedEvent->venue_id !== null) {
                $floorPlan->applyVenuePreset($lockedEvent);
            }

            $logger->log($lockedEvent, 'event_updated', 'Datos del evento actualizados.', $user);
        });

        $freshEvent = $event->fresh()->load(['venue', 'tables.guestCategory', 'eventSpaces']);

        return response()->json([
            'message' => 'Evento actualizado.',
            'venue' => $freshEvent->venue,
            'venue_id' => $freshEvent->venue_id,
            'custom_width_m' => $freshEvent->custom_width_m,
            'custom_height_m' => $freshEvent->custom_height_m,
            'tables' => $freshEvent->tables,
            'event_spaces' => $freshEvent->eventSpaces,
        ]);
    }

    /**
     * Muestra el formulario para crear un evento, o el motivo por el que aún no es posible.
     */
    public function create(Request $request, EventLifecycle $lifecycle, PlanLimitService $planLimitService): Response
    {
        $user = $request->user();
        abort_unless($user instanceof User, 401);

        $accountPlan = $planLimitService->accountPlan($user);

        return Inertia::render('Events/Create', [
            'categoryColors' => GuestCategory::allowedColors(),
            'blockedReason' => $planLimitService->eventCreationError($user, 0),
            'activeEventId' => $lifecycle->activeEventFor($user)?->id,
            'maxGuests' => $accountPlan->max_guests,
            'planName' => $accountPlan->name,
            'minEventDate' => $lifecycle->earliestEventDate()->toDateString(),
            'maxEventDate' => $lifecycle->latestEventDate()->toDateString(),
        ]);
    }

    /**
     * Muestra las sugerencias de paquetes para un evento propio.
     */
    public function selectPackage(Request $request, int $eventId): Response
    {
        $user = $request->user();
        abort_unless($user instanceof User, 401);

        $event = $user->events()->with(['venue', 'plan'])->findOrFail($eventId);
        Gate::authorize('managePackages', $event);

        return Inertia::render('Events/SelectPackage', [
            'event' => $event,
        ]);
    }

    /**
     * Actualiza la posición de una mesa de un evento propio.
     */
    public function updateTablePosition(Request $request, int $eventId, int $tableId, FloorPlanService $floorPlan): JsonResponse
    {
        $validated = $request->validate([
            'position_x' => ['required', 'numeric', 'min:0', 'max:'.FloorPlanService::CANVAS_WIDTH],
            'position_y' => ['required', 'numeric', 'min:0', 'max:'.FloorPlanService::MAX_HEIGHT],
            'width' => ['sometimes', 'integer', 'min:40', 'max:200'],
            'height' => ['sometimes', 'integer', 'min:40', 'max:200'],
        ]);

        $user = $request->user();
        abort_unless($user instanceof User, 401);

        $event = $user->events()->findOrFail($eventId);
        Gate::authorize('manageLayout', $event);
        $table = DB::transaction(function () use ($event, $tableId, $validated, $floorPlan): Table {
            $lockedEvent = Event::query()->whereKey($event->id)->lockForUpdate()->firstOrFail();
            $table = $lockedEvent->tables()->whereKey($tableId)->lockForUpdate()->firstOrFail();

            if ($table->shape === 'round' && (isset($validated['width']) || isset($validated['height']))) {
                $validated['width'] = $validated['height'] = $validated['width'] ?? $validated['height'];
            }

            $table->fill($validated);
            $floorPlan->assertFree($lockedEvent, $table);
            $table->save();

            return $table;
        });

        return response()->json([
            'id' => $table->id,
            'position_x' => $table->position_x,
            'position_y' => $table->position_y,
            'width' => $table->width,
            'height' => $table->height,
        ]);
    }

    /**
     * Agrega una mesa al plano de un evento propio.
     */
    public function storeTable(Request $request, int $eventId, FloorPlanService $floorPlan): JsonResponse
    {
        $validated = $request->validate($this->tableRules());

        $user = $request->user();
        abort_unless($user instanceof User, 401);

        $event = $user->events()->findOrFail($eventId);
        Gate::authorize('manageLayout', $event);

        $table = DB::transaction(function () use ($event, $validated, $floorPlan): Table {
            $lockedEvent = Event::query()->whereKey($event->id)->lockForUpdate()->firstOrFail();
            $tableNumber = (int) ($lockedEvent->tables()->max('table_number') ?? 0) + 1;

            $table = $lockedEvent->tables()->make([
                'table_number' => $tableNumber,
                'capacity' => $validated['capacity'] ?? 8,
                'shape' => $validated['shape'] ?? 'round',
                'width' => $validated['width'] ?? 76,
                'height' => $validated['height'] ?? 76,
                'position_x' => $validated['position_x'] ?? 0,
                'position_y' => $validated['position_y'] ?? 0,
                'floor' => $validated['floor'] ?? 1,
            ]);
            $floorPlan->place($lockedEvent, $table);
            $previousSeats = (int) $lockedEvent->tables()->sum('capacity');
            $table->save();
            $floorPlan->assertSeatsFit($lockedEvent, $previousSeats);

            return $table;
        });

        return response()->json($table, 201);
    }

    /**
     * Actualiza la forma, las dimensiones, el aforo o la posición de una mesa propia.
     */
    public function updateTable(Request $request, int $eventId, int $tableId, FloorPlanService $floorPlan): JsonResponse
    {
        $validated = $request->validate($this->tableRules());

        $user = $request->user();
        abort_unless($user instanceof User, 401);

        $event = $user->events()->findOrFail($eventId);
        Gate::authorize('manageLayout', $event);
        $table = DB::transaction(function () use ($event, $tableId, $validated, $floorPlan): Table {
            $lockedEvent = Event::query()->whereKey($event->id)->lockForUpdate()->firstOrFail();
            $table = $lockedEvent->tables()->whereKey($tableId)->lockForUpdate()->firstOrFail();
            $table->fill($validated);

            if ($table->shape === 'round') {
                $table->height = isset($validated['height']) && ! isset($validated['width']) ? $validated['height'] : ($table->width ?? 76);
                $table->width = $table->height;
            }

            $floorChanged = $table->isDirty('floor');

            if ($floorChanged) {
                $floorPlan->place($lockedEvent, $table);
            } elseif ($table->isDirty(['position_x', 'position_y', 'width', 'height'])) {
                $floorPlan->assertFree($lockedEvent, $table);
            }

            $previousSeats = (int) $lockedEvent->tables()->sum('capacity');
            $table->save();
            $floorPlan->assertSeatsFit($lockedEvent, $previousSeats);

            if (isset($validated['capacity'])) {
                $table->guests()
                    ->where('seat_number', '>', $validated['capacity'])
                    ->update(['table_id' => null, 'seat_number' => null]);
            }

            return $table;
        });

        return response()->json($table);
    }

    /**
     * Elimina una mesa del plano de un evento propio.
     */
    public function destroyTable(Request $request, int $eventId, int $tableId): JsonResponse
    {
        $user = $request->user();
        abort_unless($user instanceof User, 401);

        $event = $user->events()->findOrFail($eventId);
        Gate::authorize('manageLayout', $event);
        DB::transaction(function () use ($event, $tableId): void {
            $lockedEvent = Event::query()->whereKey($event->id)->lockForUpdate()->firstOrFail();
            $table = $lockedEvent->tables()->whereKey($tableId)->lockForUpdate()->firstOrFail();
            $table->guests()->update(['table_id' => null, 'seat_number' => null]);
            $table->delete();
        });

        return response()->json(['id' => $tableId]);
    }

    /**
     * Reubica las mesas y espacios encimados o sin colocar.
     */
    public function arrangeLayout(Request $request, int $eventId, FloorPlanService $floorPlan): JsonResponse
    {
        $user = $request->user();
        abort_unless($user instanceof User, 401);

        $event = $user->events()->findOrFail($eventId);
        Gate::authorize('manageLayout', $event);

        return response()->json([
            'moved' => $floorPlan->arrange($event),
            'tables' => $event->tables()->with('guestCategory')->get(),
            'spaces' => $event->eventSpaces()->get(),
        ]);
    }

    /**
     * @return array<string, list<string>>
     */
    private function tableRules(): array
    {
        return [
            'capacity' => ['sometimes', 'integer', 'min:1', 'max:8'],
            'shape' => ['sometimes', 'string', 'in:round,square,rectangle'],
            'width' => ['sometimes', 'integer', 'min:40', 'max:200'],
            'height' => ['sometimes', 'integer', 'min:40', 'max:200'],
            'position_x' => ['sometimes', 'numeric', 'min:0', 'max:'.FloorPlanService::CANVAS_WIDTH],
            'position_y' => ['sometimes', 'numeric', 'min:0', 'max:'.FloorPlanService::MAX_HEIGHT],
            'floor' => ['sometimes', 'integer', 'in:1,2'],
        ];
    }
}
