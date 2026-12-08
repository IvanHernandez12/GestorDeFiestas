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
 * @descripción Guarda el plano completo (deshacer, mover en grupo) y aplica plantillas de acomodo.
 */

namespace App\Http\Controllers;

use App\Models\Event;
use App\Models\User;
use App\Services\FloorPlanService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class EventLayoutController extends Controller
{
    /**
     * Recibe el servicio que valida el plano.
     */
    public function __construct(private FloorPlanService $floorPlan) {}

    /**
     * Guarda en bloque posiciones y medidas del plano.
     */
    public function update(Request $request, int $eventId): JsonResponse
    {
        $event = $this->event($request, $eventId);
        $x = ['required', 'numeric', 'min:0', 'max:'.FloorPlanService::CANVAS_WIDTH];
        $y = ['required', 'numeric', 'min:0', 'max:'.FloorPlanService::MAX_HEIGHT];
        $validated = $request->validate([
            'tables' => ['present', 'array', 'max:200'],
            'tables.*.id' => ['nullable', 'integer'],
            'tables.*.table_number' => ['required', 'integer', 'min:1', 'distinct'],
            'tables.*.guest_category_id' => ['nullable', 'integer', Rule::exists('guest_categories', 'id')->where('event_id', $event->id)],
            'tables.*.capacity' => ['required', 'integer', 'min:1', 'max:8'],
            'tables.*.shape' => ['required', 'in:round,square,rectangle'],
            'tables.*.width' => ['required', 'integer', 'min:40', 'max:200'],
            'tables.*.height' => ['required', 'integer', 'min:40', 'max:200'],
            'tables.*.position_x' => $x,
            'tables.*.position_y' => $y,
            'tables.*.floor' => ['sometimes', 'integer', 'in:1,2'],
            'spaces' => ['present', 'array', 'max:50'],
            'spaces.*.id' => ['nullable', 'integer'],
            'spaces.*.name' => ['required', 'string', 'max:100'],
            'spaces.*.type' => ['required', 'in:main_stage,bar,dance_floor,gift_table,stage,catering,photo_zone,other'],
            'spaces.*.width' => ['required', 'integer', 'min:60', 'max:600'],
            'spaces.*.height' => ['required', 'integer', 'min:40', 'max:600'],
            'spaces.*.position_x' => $x,
            'spaces.*.position_y' => $y,
            'spaces.*.floor' => ['sometimes', 'integer', 'in:1,2'],
            'guests' => ['sometimes', 'array', 'max:1000'],
            'guests.*.id' => ['required', 'integer', 'distinct'],
            'guests.*.table_number' => ['nullable', 'integer'],
            'guests.*.seat_number' => ['nullable', 'integer', 'min:1', 'max:8'],
        ]);

        $this->floorPlan->replace($event, $validated['tables'], $validated['spaces'], $validated['guests'] ?? []);

        return $this->layout($event);
    }

    /**
     * Reacomoda el plano con una de las plantillas disponibles.
     */
    public function applyTemplate(Request $request, int $eventId): JsonResponse
    {
        $event = $this->event($request, $eventId);
        $validated = $request->validate(['template' => ['required', Rule::in(FloorPlanService::TEMPLATES)]]);

        $this->floorPlan->applyTemplate($event, $validated['template']);

        return $this->layout($event);
    }

    /**
     * Obtiene el evento propio con permiso para editar el plano.
     */
    private function event(Request $request, int $eventId): Event
    {
        $user = $request->user();
        abort_unless($user instanceof User, 401);

        $event = $user->events()->findOrFail($eventId);
        Gate::authorize('manageLayout', $event);

        return $event;
    }

    /**
     * Devuelve el estado actual de mesas y espacios.
     */
    private function layout(Event $event): JsonResponse
    {
        return response()->json([
            'tables' => $event->tables()->with('guestCategory')->get(),
            'spaces' => $event->eventSpaces()->get(),
            'guests' => $event->guests()->get(['id', 'table_id', 'seat_number']),
        ]);
    }
}
