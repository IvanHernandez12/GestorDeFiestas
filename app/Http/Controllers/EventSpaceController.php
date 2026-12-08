<?php

/**
 * @empresa Bigbitbyte
 *
 * @autor Ivan Hernandez Hinojosa
 *
 * @creado 25/noviembre/2026
 *
 * @modificado 03/diciembre/2026
 *
 * @descripción Administra los espacios personalizables del plano de un evento propio.
 */

namespace App\Http\Controllers;

use App\Models\Event;
use App\Models\User;
use App\Services\FloorPlanService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class EventSpaceController extends Controller
{
    /**
     * Crea un espacio en el plano de un evento propio.
     */
    public function store(Request $request, int $eventId, FloorPlanService $floorPlan): JsonResponse
    {
        $user = $request->user();
        abort_unless($user instanceof User, 401);

        $event = $user->events()->findOrFail($eventId);
        Gate::authorize('manageLayout', $event);
        $validated = $request->validate($this->rules(true));

        $space = DB::transaction(function () use ($event, $validated, $floorPlan) {
            Event::query()->whereKey($event->id)->lockForUpdate()->first();
            $space = $event->eventSpaces()->make([
                'name' => $validated['name'],
                'type' => $validated['type'],
                'width' => $validated['width'] ?? 160,
                'height' => $validated['height'] ?? 100,
                'position_x' => $validated['position_x'] ?? 0,
                'position_y' => $validated['position_y'] ?? 0,
                'floor' => $validated['floor'] ?? 1,
            ]);
            $floorPlan->place($event, $space);
            $space->save();

            if ($space->type === 'main_stage') {
                $event->update(['stage_removed' => false]);
            }

            return $space;
        });

        return response()->json($space, 201);
    }

    /**
     * Actualiza un espacio del plano de un evento propio.
     */
    public function update(Request $request, int $eventId, int $spaceId, FloorPlanService $floorPlan): JsonResponse
    {
        $user = $request->user();
        abort_unless($user instanceof User, 401);

        $event = $user->events()->findOrFail($eventId);
        Gate::authorize('manageLayout', $event);
        $validated = $request->validate($this->rules(false));
        $space = DB::transaction(function () use ($event, $spaceId, $validated, $floorPlan) {
            Event::query()->whereKey($event->id)->lockForUpdate()->first();
            $space = $event->eventSpaces()->findOrFail($spaceId);
            $space->fill($validated);

            if ($space->isDirty(['position_x', 'position_y', 'width', 'height', 'floor'])) {
                $floorPlan->assertFree($event, $space);
            }

            $space->save();

            return $space;
        });

        return response()->json($space);
    }

    /**
     * Elimina un espacio del plano de un evento propio.
     */
    public function destroy(Request $request, int $eventId, int $spaceId): JsonResponse
    {
        $user = $request->user();
        abort_unless($user instanceof User, 401);

        $event = $user->events()->findOrFail($eventId);
        Gate::authorize('manageLayout', $event);
        $space = $event->eventSpaces()->findOrFail($spaceId);
        $wasMainStage = $space->type === 'main_stage';
        $space->delete();

        if ($wasMainStage) {
            $event->update(['stage_removed' => true]);
        }

        return response()->json(['id' => $spaceId]);
    }

    /**
     * @return array<string, list<string>>
     */
    private function rules(bool $creating): array
    {
        return [
            'name' => [$creating ? 'required' : 'sometimes', 'string', 'max:100'],
            'type' => [$creating ? 'required' : 'sometimes', 'string', 'in:main_stage,bar,dance_floor,gift_table,stage,catering,photo_zone,other'],
            'width' => ['sometimes', 'integer', 'min:60', 'max:600'],
            'height' => ['sometimes', 'integer', 'min:40', 'max:600'],
            'position_x' => ['sometimes', 'numeric', 'min:0', 'max:'.FloorPlanService::CANVAS_WIDTH],
            'position_y' => ['sometimes', 'numeric', 'min:0', 'max:'.FloorPlanService::MAX_HEIGHT],
            'floor' => ['sometimes', 'integer', 'in:1,2'],
        ];
    }
}
