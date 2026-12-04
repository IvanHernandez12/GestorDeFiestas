<?php

/**
 * @empresa Bigbitbyte
 *
 * @autor Ivan Hernandez Hinojosa
 *
 * @creado 02/diciembre/2026
 *
 * @modificado 03/diciembre/2026
 *
 * @modificado_por Claude AI
 *
 * @descripción Crea categorías de invitados en un evento propio.
 */

namespace App\Http\Controllers;

use App\Models\GuestCategory;
use App\Models\User;
use App\Services\TableDistributionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class GuestCategoryController extends Controller
{
    /**
     * Crea una categoría de invitados para un evento propio.
     */
    public function store(Request $request, int $eventId, TableDistributionService $tables): JsonResponse
    {
        $user = $request->user();
        abort_unless($user instanceof User, 401);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'guest_count' => ['sometimes', 'integer', 'min:1'],
        ]);

        $category = DB::transaction(function () use ($user, $eventId, $validated, $tables): GuestCategory {
            $event = $user->events()->whereKey($eventId)->lockForUpdate()->firstOrFail();
            Gate::authorize('manageGuests', $event);
            $name = trim($validated['name']);

            $categories = $event->guestCategories()->get();
            $normalizedName = mb_strtolower($name);

            if (in_array($normalizedName, ['categoría general', 'categoria general'], true)) {
                throw ValidationException::withMessages([
                    'name' => 'El nombre "Categoría General" está reservado para invitados sin categoría.',
                ]);
            }

            if ($categories->contains(fn (GuestCategory $category): bool => mb_strtolower($category->name) === $normalizedName)) {
                throw ValidationException::withMessages([
                    'name' => 'Ya existe una categoría con ese nombre en este evento.',
                ]);
            }

            $general = $categories->firstWhere('name', TableDistributionService::GENERAL_CATEGORY);
            $ownCategories = $categories->reject(fn (GuestCategory $category): bool => $category->is($general));
            $color = collect(GuestCategory::allowedColors())->diff($ownCategories->pluck('color'))->first();

            if ($ownCategories->count() >= count(GuestCategory::allowedColors()) || $color === null) {
                throw ValidationException::withMessages([
                    'name' => 'Solo puedes crear un máximo de 5 categorías.',
                ]);
            }

            $freeQuota = $tables->freeQuota($event);
            $quota = (int) ($validated['guest_count'] ?? $freeQuota);

            if ($freeQuota === 0 || $quota > $freeQuota) {
                throw ValidationException::withMessages([
                    'guest_count' => $freeQuota === 0
                        ? 'No quedan lugares libres. Reduce otra categoría o amplía el total de invitados.'
                        : "Solo quedan {$freeQuota} lugares libres.",
                ]);
            }

            $priority = (int) ($ownCategories->max('priority') ?? 0) + 1;

            // La categoría general siempre conserva la última prioridad.
            if ($general !== null && $general->priority <= $priority) {
                $general->update(['priority' => min(255, $priority + 1)]);
            }

            $category = $event->guestCategories()->create([
                'name' => $name,
                'guest_count' => $quota,
                'priority' => $priority,
                'color' => $color,
                'public_uuid' => (string) Str::uuid(),
            ]);
            $tables->allocate($event, $category);

            return $category;
        });

        return response()->json($category, 201);
    }
}
