<?php

/**
 * @empresa Bigbitbyte
 *
 * @autor Ivan Hernandez Hinojosa
 *
 * @asistencia Claude (IA)
 *
 * @creado 02/diciembre/2026
 *
 * @modificado 05/diciembre/2026
 *
 * @modificado_por Claude AI
 *
 * @descripción Crea, edita y elimina categorías de invitados en un evento propio.
 */

namespace App\Http\Controllers;

use App\Models\Event;
use App\Models\GuestCategory;
use App\Models\User;
use App\Services\EventActivityLogger;
use App\Services\TableDistributionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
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
            $name = $this->cleanName($validated['name']);

            $categories = $event->guestCategories()->get();
            $this->guardName($name, $categories);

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

    /**
     * Cambia el nombre y el cupo de una categoría; la diferencia sale o vuelve a la general.
     */
    public function update(Request $request, int $eventId, int $categoryId, TableDistributionService $tables, EventActivityLogger $logger): JsonResponse
    {
        $user = $request->user();
        abort_unless($user instanceof User, 401);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'guest_count' => ['required', 'integer', 'min:1'],
        ]);

        $category = DB::transaction(function () use ($user, $eventId, $categoryId, $validated, $tables, $logger): GuestCategory {
            [$event, $category] = $this->editableCategory($user, $eventId, $categoryId);
            $name = $this->cleanName($validated['name']);
            $this->guardName($name, $event->guestCategories()->whereKeyNot($category->id)->get());

            $quota = (int) $validated['guest_count'];
            $difference = $quota - (int) $category->guest_count;
            $registered = $category->guests()->count();

            if ($quota < $registered) {
                throw ValidationException::withMessages([
                    'guest_count' => "Esta categoría ya tiene {$registered} invitados registrados: el cupo no puede ser menor.",
                ]);
            }

            if ($difference > 0 && $difference > $tables->freeQuota($event)) {
                $maximum = (int) $category->guest_count + $tables->freeQuota($event);

                throw ValidationException::withMessages([
                    'guest_count' => "El cupo máximo disponible para esta categoría es {$maximum}.",
                ]);
            }

            $category->update(['name' => $name, 'guest_count' => $quota]);

            if ($difference > 0) {
                $tables->allocate($event, $category, $difference);
            } elseif ($difference < 0) {
                $tables->release($event, $category, -$difference);
            }

            $logger->log($event, 'category_updated', "Categoría actualizada: {$name} (cupo {$quota}).", $user);

            return $category;
        });

        return response()->json($category);
    }

    /**
     * Elimina una categoría y pasa sus invitados, mesas y cupo a la general.
     */
    public function destroy(Request $request, int $eventId, int $categoryId, TableDistributionService $tables, EventActivityLogger $logger): JsonResponse
    {
        $user = $request->user();
        abort_unless($user instanceof User, 401);

        DB::transaction(function () use ($user, $eventId, $categoryId, $tables, $logger): void {
            [$event, $category] = $this->editableCategory($user, $eventId, $categoryId);
            $tables->dissolve($event, $category);
            $logger->log($event, 'category_deleted', "Categoría eliminada: {$category->name}. Sus invitados pasaron a la general.", $user);
        });

        return response()->json(['id' => $categoryId]);
    }

    /**
     * Bloquea el evento propio y devuelve una categoría que el organizador puede cambiar.
     *
     * @return array{Event, GuestCategory}
     */
    private function editableCategory(User $user, int $eventId, int $categoryId): array
    {
        $event = $user->events()->whereKey($eventId)->lockForUpdate()->firstOrFail();
        Gate::authorize('manageGuests', $event);
        $category = $event->guestCategories()->findOrFail($categoryId);

        if ($category->name === TableDistributionService::GENERAL_CATEGORY) {
            throw ValidationException::withMessages([
                'category' => 'La categoría general se ajusta sola: no se puede editar ni eliminar.',
            ]);
        }

        return [$event, $category];
    }

    /**
     * Rechaza nombres reservados o repetidos dentro del evento.
     *
     * @param  Collection<int, GuestCategory>  $others
     */
    private function guardName(string $name, Collection $others): void
    {
        $normalizedName = mb_strtolower($name);

        if (in_array($normalizedName, ['categoría general', 'categoria general'], true)) {
            throw ValidationException::withMessages([
                'name' => 'El nombre "Categoría General" está reservado para invitados sin categoría.',
            ]);
        }

        if ($others->contains(fn (GuestCategory $category): bool => mb_strtolower($category->name) === $normalizedName)) {
            throw ValidationException::withMessages([
                'name' => 'Ya existe una categoría con ese nombre en este evento.',
            ]);
        }
    }
}
