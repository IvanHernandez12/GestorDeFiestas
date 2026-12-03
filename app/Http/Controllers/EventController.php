<?php

/**
 * @empresa Bigbitbyte
 *
 * @autor Ivan Hernandez Hinojosa
 *
 * @creado 13/noviembre/2026
 *
 * @modificado 26/noviembre/2026
 *
 * @descripción Lista, crea y muestra eventos del usuario autenticado.
 */

namespace App\Http\Controllers;

use App\Models\Event;
use App\Models\GuestCategory;
use App\Models\User;
use App\Services\PlanLimitService;
use App\Services\TableDistributionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator as ValidationValidator;

class EventController extends Controller
{
    /**
     * Lista los eventos del usuario autenticado.
     */
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();

        if (! $user instanceof User) {
            return response()->json(['message' => 'No autenticado.'], 401);
        }

        $events = $user->events()
            ->with('venue')
            ->latest()
            ->get();

        return response()->json($events);
    }

    /**
     * Crea un evento y genera su UUID público.
     */
    public function store(Request $request, TableDistributionService $tableDistributionService, PlanLimitService $planLimitService): JsonResponse
    {
        $user = $request->user();

        if (! $user instanceof User) {
            return response()->json(['message' => 'No autenticado.'], 401);
        }

        $allowedColors = GuestCategory::allowedColors();

        $validator = Validator::make($request->all(), [
            'name' => ['required', 'string', 'max:255'],
            'category' => ['required', 'string', 'max:100'],
            'event_date' => ['required', 'date', 'after_or_equal:'.now()->addDays(15)->toDateString()],
            'guest_count' => ['required', 'integer', 'min:1', 'max:100000'],
            'total_budget' => ['required', 'numeric', 'min:5000', 'max:100000000'],
            'venue_id' => ['required', 'integer', 'exists:venues,id'],
            'rules' => ['nullable', 'string', 'max:5000'],
            'guest_categories' => ['sometimes', 'array', 'max:5'],
            'guest_categories.*.name' => ['required', 'string', 'max:100'],
            'guest_categories.*.guest_count' => ['required', 'integer', 'min:1', 'max:100000'],
            'guest_categories.*.priority' => ['sometimes', 'integer', 'min:1', 'max:255', 'distinct'],
            'guest_categories.*.color' => ['sometimes', 'nullable', 'string', Rule::in($allowedColors)],
        ], [
            'event_date.after_or_equal' => 'La fecha debe ser al menos 15 días después de hoy',
            'guest_categories.max' => 'Solo puedes crear un máximo de 5 categorías.',
            'guest_categories.*.name.required' => 'El nombre de cada categoría es obligatorio.',
            'guest_categories.*.guest_count.min' => 'Cada categoría debe tener al menos 1 invitado.',
            'guest_categories.*.color.in' => 'Selecciona uno de los 5 colores permitidos para la categoría.',
        ]);

        $validator->after(function (ValidationValidator $validator) use ($request): void {
            if ($validator->errors()->isNotEmpty() || ! $request->exists('guest_categories')) {
                return;
            }

            $categories = $request->input('guest_categories', []);
            $assignedGuestCount = array_sum(array_column($categories, 'guest_count'));

            if ($assignedGuestCount > (int) $request->input('guest_count')) {
                $validator->errors()->add('guest_categories', 'La suma de invitados por categoría no puede exceder el total del evento.');
            }

            $seenNames = [];
            $seenColors = [];

            foreach ($categories as $index => $category) {
                $normalizedName = mb_strtolower(trim((string) ($category['name'] ?? '')));

                if ($normalizedName === '') {
                    $validator->errors()->add("guest_categories.{$index}.name", 'El nombre de cada categoría es obligatorio.');

                    continue;
                }

                if ($normalizedName === 'categoría general' || $normalizedName === 'categoria general') {
                    $validator->errors()->add("guest_categories.{$index}.name", 'El nombre "Categoría General" está reservado para invitados sin categoría.');

                    continue;
                }

                if (in_array($normalizedName, $seenNames, true)) {
                    $validator->errors()->add("guest_categories.{$index}.name", 'Los nombres de las categorías no pueden repetirse.');

                    continue;
                }

                $seenNames[] = $normalizedName;

                $color = isset($category['color']) && $category['color'] !== null && $category['color'] !== ''
                    ? strtoupper(trim((string) $category['color']))
                    : null;

                if ($color !== null) {
                    if (in_array($color, $seenColors, true)) {
                        $validator->errors()->add("guest_categories.{$index}.color", 'Cada categoría debe tener un color diferente.');

                        continue;
                    }

                    $seenColors[] = $color;
                }
            }
        });

        $validated = $validator->validate();
        $guestCategories = $validated['guest_categories'] ?? [];
        unset($validated['guest_categories']);

        $event = DB::transaction(function () use ($user, $validated, $guestCategories, $allowedColors, $tableDistributionService, $planLimitService): Event {
            $lockedUser = User::query()->whereKey($user->id)->lockForUpdate()->firstOrFail();
            $limitError = $planLimitService->eventCreationError($lockedUser, (int) $validated['guest_count']);

            if ($limitError !== null) {
                abort(403, $limitError);
            }

            $event = $lockedUser->events()->create([
                ...$validated,
                'public_uuid' => (string) Str::uuid(),
            ]);

            $usedColors = [];

            foreach ($guestCategories as $guestCategory) {
                if (! empty($guestCategory['color'])) {
                    $usedColors[] = $guestCategory['color'];
                }
            }

            foreach ($guestCategories as $index => $guestCategory) {
                $color = $guestCategory['color'] ?? null;

                if ($color === null || $color === '') {
                    $color = collect($allowedColors)->first(
                        fn (string $allowedColor): bool => ! in_array($allowedColor, $usedColors, true),
                    ) ?? $allowedColors[$index % count($allowedColors)];
                    $usedColors[] = $color;
                }

                $event->guestCategories()->create([
                    'name' => trim((string) $guestCategory['name']),
                    'guest_count' => $guestCategory['guest_count'],
                    'priority' => $guestCategory['priority'] ?? $index + 1,
                    'color' => $color,
                    'public_uuid' => (string) Str::uuid(),
                ]);
            }

            $tableDistributionService->distribute($event);
            $event->eventSpaces()->create([
                'name' => 'ESCENARIO',
                'type' => 'main_stage',
                'position_x' => 450,
                'position_y' => 51,
                'width' => 300,
                'height' => 54,
            ]);

            return $event;
        });

        return response()->json($event->load(['venue', 'guestCategories', 'tables.guestCategory']), 201);
    }

    /**
     * Muestra un evento solo si pertenece al usuario autenticado.
     */
    public function show(Request $request, int $id): JsonResponse
    {
        $user = $request->user();

        if (! $user instanceof User) {
            return response()->json(['message' => 'No autenticado.'], 401);
        }

        $event = $user->events()
            ->with(['venue', 'guestCategories', 'tables.guestCategory', 'packages.providers'])
            ->findOrFail($id);

        return response()->json($event);
    }
}
