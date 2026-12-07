<?php

/**
 * @empresa Bigbitbyte
 *
 * @autor Ivan Hernandez Hinojosa
 *
 * @asistencia Claude (IA)
 *
 * @creado 20/noviembre/2026
 *
 * @modificado 05/diciembre/2026
 *
 * @descripción Expone invitaciones individuales y grupales, el plano y el salón mediante tokens públicos.
 */

namespace App\Http\Controllers;

use App\Enums\EventPhase;
use App\Models\Event;
use App\Models\Guest;
use App\Models\GuestCategory;
use App\Models\Venue;
use App\Services\EventAccess;
use App\Services\EventLifecycle;
use App\Services\EventPhotoStore;
use App\Services\PlanLimitService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class PublicGuestController extends Controller
{
    /**
     * Recibe las reglas de acceso y de ciclo de vida del evento.
     */
    public function __construct(
        private EventAccess $access,
        private EventLifecycle $lifecycle,
        private EventPhotoStore $photoStore,
    ) {}

    /**
     * Devuelve los datos del invitado, su evento y el salón mediante su token QR.
     */
    public function show(string $qrToken): JsonResponse
    {
        $guest = $this->findGuestByToken($qrToken);

        if (! $guest instanceof Guest || ! $this->access->allows($guest->event, 'view')) {
            return response()->json([
                'message' => 'Invitación no encontrada',
            ], 404);
        }

        $event = $guest->event;
        $hasLayout = $event->effectivePlan()->hasModule('layout');
        $isCheckedIn = $guest->attended_at !== null;
        $hasPhotosModule = $event->effectivePlan()->hasModule('photos');

        return response()->json([
            'guest' => [
                'id' => $guest->id,
                'name' => $guest->name,
                'status' => $guest->status,
                'category' => $guest->category?->name,
                'category_color' => $guest->category?->color,
                'invitation_status' => $guest->invitation_status,
                'invitation_status_label' => Guest::statusLabel($guest->invitation_status),
                'checked_in' => $isCheckedIn,
            ],
            'reservation' => ! $hasLayout || $guest->table === null ? null : [
                'table_number' => (int) $guest->table->table_number,
                'seat_number' => $guest->seat_number,
                'table' => [
                    'position_x' => (float) $guest->table->position_x,
                    'position_y' => (float) $guest->table->position_y,
                    'shape' => $guest->table->shape,
                    'width' => (int) $guest->table->width,
                    'height' => (int) $guest->table->height,
                    'capacity' => (int) $guest->table->capacity,
                ],
            ],
            'event' => [
                'id' => $event->id,
                'public_uuid' => $event->public_uuid,
                'name' => $event->name,
                'date' => $event->event_date?->toDateString(),
                'rules' => $event->rules,
                'phase' => $this->lifecycle->phaseFor($event)->value,
            ],
            'checked_in' => $isCheckedIn,
            'can_upload_photos' => $this->access->allows($event, 'uploadPhotos') && $isCheckedIn,
            'can_view_photos' => $this->access->allows($event, 'viewPhotos') && $isCheckedIn,
            'photo_quota' => $hasPhotosModule && $isCheckedIn ? $this->photoStore->quotaFor($event, $guest) : null,
            'venue' => $this->venuePayload($event->venue),
            'spaces' => ($hasLayout ? $event->eventSpaces : collect())->map(fn ($space): array => [
                'id' => $space->id,
                'name' => $space->name,
                'type' => $space->type,
                'position_x' => (float) $space->position_x,
                'position_y' => (float) $space->position_y,
                'width' => (int) $space->width,
                'height' => (int) $space->height,
            ])->all(),
        ]);
    }

    /**
     * Registra la respuesta individual de asistencia asociada con un token QR.
     */
    public function updateStatus(Request $request, string $qrToken): JsonResponse
    {
        $validated = $request->validate([
            'status' => ['required', 'string', Rule::in(Guest::statuses())],
        ]);
        $guest = $this->findGuestByToken($qrToken);

        if (! $guest instanceof Guest || ! $this->access->allows($guest->event, 'view')) {
            return response()->json([
                'message' => 'Invitación no encontrada',
            ], 404);
        }

        if ($this->lifecycle->phaseFor($guest->event) !== EventPhase::Planning) {
            return response()->json([
                'message' => 'Las confirmaciones ya están cerradas para este evento.',
            ], 403);
        }

        $updatedGuest = DB::transaction(function () use ($guest, $validated): Guest {
            $lockedGuest = Guest::query()->whereKey($guest->id)->lockForUpdate()->firstOrFail();
            $lockedGuest->status = $validated['status'];
            $lockedGuest->save();

            return $lockedGuest;
        });

        return response()->json([
            'message' => 'Respuesta registrada correctamente.',
            'guest' => [
                'id' => $updatedGuest->id,
                'name' => $updatedGuest->name,
                'status' => $updatedGuest->status,
                'invitation_status' => $updatedGuest->invitation_status,
                'status_label' => Guest::statusLabel($updatedGuest->status),
            ],
        ]);
    }

    /**
     * Muestra la invitación pública asociada con un token QR personal.
     */
    public function invitation(string $qrToken): Response
    {
        return Inertia::render('Public/GuestInvitation', [
            'qrToken' => $qrToken,
        ]);
    }

    /**
     * Muestra la invitación grupal de una categoría a partir de su UUID público.
     */
    public function categoryInvitation(string $publicUuid): Response
    {
        return Inertia::render('Public/CategoryInvitation', [
            'publicUuid' => $publicUuid,
        ]);
    }

    /**
     * Devuelve los invitados de una categoría y el resumen de respuestas de su invitación grupal.
     */
    public function showCategory(string $publicUuid): JsonResponse
    {
        $category = $this->findCategoryByToken($publicUuid);

        if (! $category instanceof GuestCategory || ! $this->access->allows($category->event, 'view')) {
            return response()->json([
                'message' => 'Invitación de categoría no encontrada',
            ], 404);
        }

        $category->load(['event.venue', 'guests' => fn ($query) => $query->orderBy('name')]);

        return response()->json($this->categoryPayload($category));
    }

    /**
     * Registra a un invitado mediante el QR público de su categoría.
     *
     * @return JsonResponse<array<string, mixed>>
     */
    public function registerGuestInCategory(Request $request, string $publicUuid, PlanLimitService $planLimits): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['nullable', 'email', 'max:255'],
        ]);

        $category = $this->findCategoryByToken($publicUuid);

        if (! $category instanceof GuestCategory || ! $this->access->allows($category->event, 'view')) {
            return response()->json([
                'message' => 'Invitación de categoría no encontrada',
            ], 404);
        }

        if ($this->lifecycle->phaseFor($category->event) !== EventPhase::Planning) {
            return response()->json([
                'message' => 'El registro ya está cerrado para este evento.',
            ], 403);
        }

        $guest = DB::transaction(function () use ($category, $validated, $planLimits): Guest {
            $lockedEvent = Event::query()->whereKey($category->event_id)->lockForUpdate()->firstOrFail();
            $lockedCategory = GuestCategory::query()->whereKey($category->id)->lockForUpdate()->firstOrFail();
            $currentGuestCount = $lockedCategory->guests()->count();

            if ($currentGuestCount >= (int) $lockedCategory->guest_count) {
                throw ValidationException::withMessages([
                    'category' => "La categoría «{$lockedCategory->name}» ya alcanzó su cupo de {$lockedCategory->guest_count} invitados.",
                ]);
            }

            $limitError = $planLimits->guestCreationError($lockedEvent);

            if ($limitError !== null) {
                // El mensaje para el organizador menciona su panel; al invitado no le sirve.
                throw ValidationException::withMessages([
                    'category' => 'El evento ya no admite más registros. Avisa a quien te invitó.',
                ]);
            }

            if ($this->isAlreadyRegistered($lockedCategory, $validated['name'], $validated['email'] ?? null)) {
                throw ValidationException::withMessages([
                    'name' => 'Ya hay un registro con ese nombre y correo. Búscalo en la lista de invitados.',
                ]);
            }

            return Guest::query()->create([
                'event_id' => $lockedCategory->event_id,
                'category_id' => $lockedCategory->id,
                'name' => $validated['name'],
                'email' => $validated['email'] ?? null,
                'qr_token' => (string) Str::uuid(),
                'status' => Guest::STATUS_PENDING,
            ]);
        });

        $guest->load('category');
        $event = $category->event;

        return response()->json([
            'guest' => [
                'id' => $guest->id,
                'name' => $guest->name,
                'email' => $guest->email,
                'qr_token' => $guest->qr_token,
                'status' => $guest->status,
                'category' => $guest->category?->name,
                'category_color' => $guest->category?->color,
                'invitation_status' => $guest->invitation_status,
                'invitation_status_label' => Guest::statusLabel($guest->invitation_status),
                'checked_in' => false,
            ],
            'reservation' => null,
            'event' => [
                'id' => $event->id,
                'public_uuid' => $event->public_uuid,
                'name' => $event->name,
                'date' => $event->event_date?->toDateString(),
                'rules' => $event->rules,
                'phase' => $this->lifecycle->phaseFor($event)->value,
            ],
            'checked_in' => false,
            'can_upload_photos' => false,
            'can_view_photos' => false,
            'photo_quota' => null,
            'venue' => $this->venuePayload($event->venue),
            'spaces' => [],
        ], 201);
    }

    /**
     * Registra la respuesta de un invitado a la invitación grupal de su categoría.
     */
    public function respondToCategoryInvitation(Request $request, string $publicUuid): JsonResponse
    {
        $validated = $request->validate([
            'guest_id' => ['required', 'integer'],
            'status' => ['required', Rule::in(Guest::statuses())],
        ]);

        $category = $this->findCategoryByToken($publicUuid);

        if (! $category instanceof GuestCategory || ! $this->access->allows($category->event, 'view')) {
            return response()->json([
                'message' => 'Invitación de categoría no encontrada',
            ], 404);
        }

        if ($this->lifecycle->phaseFor($category->event) !== EventPhase::Planning) {
            return response()->json([
                'message' => 'Las confirmaciones ya están cerradas para este evento.',
            ], 403);
        }

        $guest = Guest::query()
            ->whereKey($validated['guest_id'])
            ->where('guest_category_id', $category->id)
            ->first();

        if (! $guest instanceof Guest) {
            throw ValidationException::withMessages([
                'guest_id' => 'El invitado no pertenece a esta categoría.',
            ]);
        }

        DB::transaction(function () use ($guest, $validated): void {
            // Se guarda por el modelo para que quien rechaza libere su silla.
            Guest::query()->whereKey($guest->id)->lockForUpdate()->firstOrFail()
                ->update(['invitation_status' => $validated['status']]);
        });

        $category->load(['event.venue', 'guests' => fn ($query) => $query->orderBy('name')]);

        return response()->json([
            'message' => 'Respuesta registrada.',
            'guest' => [
                'id' => $guest->id,
                'name' => $guest->name,
                'status' => $validated['status'],
                'status_label' => Guest::statusLabel($validated['status']),
            ],
            ...$this->categoryPayload($category),
        ]);
    }

    /**
     * Devuelve los datos públicos del evento a partir de su UUID público. No incluye los
     * UUID de categoría: con ellos cualquiera podría responder por los invitados.
     */
    public function showEvent(string $publicUuid): JsonResponse
    {
        $event = Event::query()
            ->with(['venue', 'eventSpaces', 'guestCategories'])
            ->whereRaw('lower(public_uuid) = ?', [strtolower($publicUuid)])
            ->first();

        if (! $event instanceof Event || ! $this->access->allows($event, 'view')) {
            return response()->json([
                'message' => 'Evento no encontrado',
            ], 404);
        }

        return response()->json([
            'event' => [
                'id' => $event->id,
                'public_uuid' => $event->public_uuid,
                'name' => $event->name,
                'category' => $event->category,
                'date' => $event->event_date?->toDateString(),
                'rules' => $event->rules,
                'phase' => $this->lifecycle->phaseFor($event)->value,
            ],
            'venue' => $this->venuePayload($event->venue),
            'spaces' => ($event->effectivePlan()->hasModule('layout') ? $event->eventSpaces : collect())->map(fn ($space): array => [
                'id' => $space->id,
                'name' => $space->name,
                'type' => $space->type,
                'position_x' => (float) $space->position_x,
                'position_y' => (float) $space->position_y,
                'width' => (int) $space->width,
                'height' => (int) $space->height,
            ])->all(),
            'guest_categories' => $event->guestCategories->map(fn ($category): array => [
                'id' => $category->id,
                'name' => $category->name,
                'color' => $category->color,
                'guest_count' => (int) $category->guest_count,
                'priority' => (int) $category->priority,
            ])->all(),
        ]);
    }

    /**
     * Busca un invitado por su token QR sin distinguir mayúsculas.
     */
    /**
     * Evita que la misma persona quede registrada dos veces en una categoría.
     */
    private function isAlreadyRegistered(GuestCategory $category, string $name, ?string $email): bool
    {
        $normalize = fn (?string $value): string => mb_strtolower(trim((string) $value));

        return $category->guests()->get(['name', 'email'])->contains(
            fn (Guest $guest): bool => $normalize($guest->name) === $normalize($name)
                && $normalize($guest->email) === $normalize($email),
        );
    }

    private function findGuestByToken(string $qrToken): ?Guest
    {
        return Guest::query()
            ->with(['category', 'event.venue', 'event.eventSpaces', 'table'])
            ->whereRaw('lower(qr_token) = ?', [strtolower($qrToken)])
            ->first();
    }

    /**
     * Busca una categoría por su UUID público sin distinguir mayúsculas.
     */
    private function findCategoryByToken(string $publicUuid): ?GuestCategory
    {
        return GuestCategory::query()
            ->whereRaw('lower(public_uuid) = ?', [strtolower($publicUuid)])
            ->first();
    }

    /**
     * @return array{category: array<string, mixed>, event: array<string, mixed>, guests: list<array<string, mixed>>, status_counts: array<string, int>, status_labels: array<string, string>, venue: array<string, mixed>|null}
     */
    private function categoryPayload(GuestCategory $category): array
    {
        $event = $category->event;
        $guests = $category->guests;
        $statusCounts = array_fill_keys(Guest::statuses(), 0);

        foreach ($guests as $guest) {
            $status = in_array($guest->invitation_status, Guest::statuses(), true)
                ? $guest->invitation_status
                : Guest::STATUS_PENDING;
            $statusCounts[$status]++;
        }

        return [
            'category' => [
                'id' => $category->id,
                'name' => $category->name,
                'public_uuid' => $category->public_uuid,
                'guest_count' => (int) $category->guest_count,
                'total' => $guests->count(),
            ],
            'event' => [
                'id' => $event->id,
                'public_uuid' => $event->public_uuid,
                'name' => $event->name,
                'date' => $event->event_date?->toDateString(),
                'rules' => $event->rules,
                'phase' => $this->lifecycle->phaseFor($event)->value,
            ],
            'guests' => $guests->map(fn (Guest $guest): array => [
                'id' => $guest->id,
                'name' => $guest->name,
                'status' => $guest->invitation_status,
                'status_label' => Guest::statusLabel($guest->invitation_status),
            ])->all(),
            'status_counts' => $statusCounts,
            'status_labels' => [
                Guest::STATUS_PENDING => Guest::statusLabel(Guest::STATUS_PENDING),
                Guest::STATUS_CONFIRMED => Guest::statusLabel(Guest::STATUS_CONFIRMED),
                Guest::STATUS_REJECTED => Guest::statusLabel(Guest::STATUS_REJECTED),
            ],
            'venue' => $this->venuePayload($event->venue),
        ];
    }

    /**
     * @return array<string, mixed>|null
     */
    private function venuePayload(?Venue $venue): ?array
    {
        if (! $venue instanceof Venue) {
            return null;
        }

        return [
            'name' => $venue->name,
            'address' => $venue->address,
            'lat' => $venue->lat === null ? null : (float) $venue->lat,
            'lng' => $venue->lng === null ? null : (float) $venue->lng,
            'google_maps_url' => $venue->google_maps_url,
        ];
    }
}
