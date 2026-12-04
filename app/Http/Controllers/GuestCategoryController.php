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
 * @descripción Crea categorías de invitados en un evento propio.
 */

namespace App\Http\Controllers;

use App\Models\GuestCategory;
use App\Models\User;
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
    public function store(Request $request, int $eventId): JsonResponse
    {
        $user = $request->user();
        abort_unless($user instanceof User, 401);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],
        ]);

        $category = DB::transaction(function () use ($user, $eventId, $validated): GuestCategory {
            $event = $user->events()->whereKey($eventId)->lockForUpdate()->firstOrFail();
            Gate::authorize('manageGuests', $event);
            $name = trim($validated['name']);

            if ($event->guestCategories()->where('name', $name)->exists()) {
                throw ValidationException::withMessages([
                    'name' => 'Ya existe una categoría con ese nombre en este evento.',
                ]);
            }

            $categoryCount = $event->guestCategories()->count();
            $priority = (int) ($event->guestCategories()->max('priority') ?? 0) + 1;

            if ($categoryCount >= 255 || $priority > 255) {
                throw ValidationException::withMessages([
                    'name' => 'Este evento ya alcanzó el máximo de categorías.',
                ]);
            }

            $availableGuestCount = max(0, (int) $event->guest_count - $event->guests()->count());

            return $event->guestCategories()->create([
                'name' => $name,
                'guest_count' => $availableGuestCount,
                'priority' => $priority,
                'public_uuid' => (string) Str::uuid(),
            ]);
        });

        return response()->json($category, 201);
    }
}
