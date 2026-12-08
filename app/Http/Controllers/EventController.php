<?php

/**
 * @empresa Bigbitbyte
 *
 * @autor Ivan Hernandez Hinojosa
 *
 * @asistencia Claude (IA)
 *
 * @creado 13/noviembre/2026
 *
 * @modificado 08/diciembre/2026
 *
 * @descripción Lista, crea y muestra eventos del usuario autenticado.
 */

namespace App\Http\Controllers;

use App\Models\Event;
use App\Models\GuestCategory;
use App\Models\User;
use App\Models\Venue;
use App\Services\EventAccess;
use App\Services\EventActivityLogger;
use App\Services\EventLifecycle;
use App\Services\FloorPlanService;
use App\Services\PlanLimitService;
use App\Services\TableDistributionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\Validation\Validator as ValidationValidator;

class EventController extends Controller
{
    /**
     * Lista los eventos vigentes del usuario autenticado.
     */
    public function index(Request $request, EventAccess $access): JsonResponse
    {
        $user = $request->user();

        if (! $user instanceof User) {
            return response()->json(['message' => 'No autenticado.'], 401);
        }

        $events = $user->events()
            ->with(['venue', 'plan'])
            ->latest()
            ->get()
            ->filter(fn (Event $event): bool => $access->allows($event, 'view'))
            ->map(fn (Event $event): array => $access->present($event))
            ->values();

        return response()->json($events);
    }

    /**
     * Crea un evento y genera su UUID público.
     */
    public function store(Request $request, TableDistributionService $tableDistributionService, PlanLimitService $planLimitService, EventLifecycle $lifecycle, EventAccess $access, EventActivityLogger $logger): JsonResponse
    {
        $user = $request->user();

        if (! $user instanceof User) {
            return response()->json(['message' => 'No autenticado.'], 401);
        }

        $allowedColors = GuestCategory::allowedColors();

        $validator = Validator::make($request->all(), [
            'name' => ['required', 'string', 'max:255'],
            'category' => ['required', 'string', 'max:100'],
            'event_date' => [
                'required',
                'date_format:Y-m-d',
                'after_or_equal:'.$lifecycle->earliestEventDate()->toDateString(),
                'before_or_equal:'.$lifecycle->latestEventDate()->toDateString(),
            ],
            'event_time' => ['nullable', 'date_format:H:i'],
            'date_confirmed' => ['accepted'],
            'guest_count' => ['required', 'integer', 'min:1', 'max:100000'],
            'total_budget' => ['nullable', 'numeric', 'min:5000', 'max:100000000'],
            'venue_id' => ['nullable', 'integer', 'exists:venues,id'],
            'rules' => ['nullable', 'string', 'max:5000'],
            'guest_categories' => ['sometimes', 'array', 'max:5'],
            'guest_categories.*.name' => ['required', 'string', 'max:100'],
            'guest_categories.*.guest_count' => ['required', 'integer', 'min:1', 'max:100000'],
            'guest_categories.*.priority' => ['sometimes', 'integer', 'min:1', 'max:255', 'distinct'],
            'guest_categories.*.color' => ['sometimes', 'nullable', 'string', Rule::in($allowedColors)],
        ], [
            'event_date.after_or_equal' => 'La fecha del evento debe ser a partir del '.$lifecycle->earliestEventDate()->format('d/m/Y').'.',
            'event_date.before_or_equal' => 'La fecha no puede superar los '.config('business.max_months_ahead').' meses a partir de hoy.',
            'date_confirmed.accepted' => 'Confirma la fecha del evento: no podrá modificarse después.',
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
                $normalizedName = mb_strtolower($this->cleanName((string) ($category['name'] ?? '')));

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
        $venueError = $planLimitService->venueCapacityError(
            Venue::query()->find($validated['venue_id'] ?? null),
            (int) $validated['guest_count'],
        );

        if ($venueError !== null) {
            throw ValidationException::withMessages(['venue_id' => $venueError]);
        }

        $guestCategories = $validated['guest_categories'] ?? [];
        unset($validated['guest_categories'], $validated['date_confirmed']);
        $validated['total_budget'] ??= 0;
        $validated['event_time'] ??= '18:00';

        $event = DB::transaction(function () use ($user, $validated, $guestCategories, $allowedColors, $tableDistributionService, $planLimitService, $logger): Event {
            $lockedUser = User::query()->whereKey($user->id)->lockForUpdate()->firstOrFail();
            $limitError = $planLimitService->eventCreationError($lockedUser, (int) $validated['guest_count']);

            if ($limitError !== null) {
                abort(403, $limitError);
            }

            $accountPlan = $planLimitService->accountPlan($lockedUser);
            $event = $lockedUser->events()->create([
                ...$validated,
                'public_uuid' => (string) Str::uuid(),
                'plan_id' => $accountPlan->id,
                'date_confirmed_at' => now(),
            ]);
            $logger->log($event, 'event_created', "Evento creado con Plan {$accountPlan->name} y fecha confirmada.", $lockedUser);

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
                    'name' => $this->cleanName((string) $guestCategory['name']),
                    'guest_count' => $guestCategory['guest_count'],
                    'priority' => $guestCategory['priority'] ?? $index + 1,
                    'color' => $color,
                    'public_uuid' => (string) Str::uuid(),
                ]);
            }

            $tableDistributionService->distribute($event);
            $event->eventSpaces()->create(FloorPlanService::MAIN_STAGE);

            return $event;
        });

        return response()->json($access->present($event->load(['venue', 'plan', 'guestCategories', 'tables.guestCategory'])), 201);
    }

    /**
     * Muestra un evento solo si pertenece al usuario autenticado y sigue vigente.
     */
    public function show(Request $request, int $id, EventAccess $access): JsonResponse
    {
        $user = $request->user();

        if (! $user instanceof User) {
            return response()->json(['message' => 'No autenticado.'], 401);
        }

        $event = $user->events()
            ->with(['venue', 'plan', 'guestCategories', 'tables.guestCategory', 'packages.providers'])
            ->findOrFail($id);
        Gate::authorize('view', $event);

        return response()->json($access->present($event));
    }
}
