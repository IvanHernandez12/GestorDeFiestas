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
 * @descripción Lista, registra y asigna sillas a los invitados de eventos propios.
 */

namespace App\Http\Controllers;

use App\Mail\GuestInvitation;
use App\Models\Event;
use App\Models\Guest;
use App\Models\User;
use App\Services\EventAccess;
use App\Services\EventActivityLogger;
use App\Services\PlanLimitService;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Throwable;

class GuestController extends Controller
{
    /**
     * Crea el controlador con el servicio de límites inyectado.
     */
    public function __construct(private PlanLimitService $planLimitService) {}

    /**
     * Lista los invitados de un evento que pertenece al usuario autenticado.
     *
     * @return JsonResponse<array{guests: Collection<int, Guest>}>
     */
    public function index(Request $request, int $eventId, EventAccess $access): JsonResponse
    {
        $user = $request->user();
        abort_unless($user instanceof User, 401);

        $event = $user->events()->findOrFail($eventId);
        Gate::authorize('view', $event);
        $showSeating = $access->allows($event, 'viewLayout');
        $guests = $event->guests()
            ->with($showSeating ? ['category', 'table'] : ['category'])
            ->orderBy('name')
            ->get();

        if (! $showSeating) {
            $guests->makeHidden(['table_id', 'seat_number']);
        }

        return response()->json(['guests' => $guests]);
    }

    /**
     * Crea un invitado con un token QR único para un evento propio.
     *
     * @return JsonResponse<array{guest: Guest}>
     */
    public function store(Request $request, int $eventId): JsonResponse
    {
        $user = $request->user();
        abort_unless($user instanceof User, 401);

        $event = $user->events()->findOrFail($eventId);
        Gate::authorize('manageGuests', $event);
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['nullable', 'email', 'max:255'],
            'category_id' => [
                'required',
                'integer',
                Rule::exists('guest_categories', 'id')->where('event_id', $event->id),
            ],
        ]);

        $guest = DB::transaction(function () use ($event, $validated): Guest {
            $lockedEvent = Event::query()->whereKey($event->id)->lockForUpdate()->firstOrFail();
            $category = $lockedEvent->guestCategories()
                ->whereKey($validated['category_id'])
                ->lockForUpdate()
                ->firstOrFail();

            $categoryGuestCount = $category->guests()->count();

            if ($categoryGuestCount >= (int) $category->guest_count) {
                throw ValidationException::withMessages([
                    'category_id' => "La categoría «{$category->name}» ya alcanzó su cupo de {$category->guest_count} invitados.",
                ]);
            }

            $limitError = $this->planLimitService->guestCreationError($lockedEvent);

            if ($limitError !== null) {
                throw ValidationException::withMessages(['guest_count' => $limitError]);
            }

            return $lockedEvent->guests()->create([
                ...$validated,
                'qr_token' => (string) Str::uuid(),
            ]);
        });

        return response()->json([
            'guest' => $guest->load('category'),
        ], 201);
    }

    /**
     * Corrige los datos de un invitado. Su código QR, respuesta y silla se conservan.
     *
     * @return JsonResponse<array{guest: Guest}>
     */
    public function update(Request $request, int $eventId, int $guestId, EventActivityLogger $logger): JsonResponse
    {
        $user = $request->user();
        abort_unless($user instanceof User, 401);

        $event = $user->events()->findOrFail($eventId);
        Gate::authorize('manageGuests', $event);
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['nullable', 'email', 'max:255'],
            'category_id' => [
                'required',
                'integer',
                Rule::exists('guest_categories', 'id')->where('event_id', $event->id),
            ],
        ]);

        $guest = DB::transaction(function () use ($event, $guestId, $validated, $logger, $user): Guest {
            $lockedEvent = Event::query()->whereKey($event->id)->lockForUpdate()->firstOrFail();
            $guest = $lockedEvent->guests()->whereKey($guestId)->lockForUpdate()->firstOrFail();

            if ((int) $guest->category_id !== (int) $validated['category_id']) {
                $category = $lockedEvent->guestCategories()->whereKey($validated['category_id'])->lockForUpdate()->firstOrFail();

                if ($category->guests()->count() >= (int) $category->guest_count) {
                    throw ValidationException::withMessages([
                        'category_id' => "La categoría «{$category->name}» ya alcanzó su cupo de {$category->guest_count} invitados.",
                    ]);
                }
            }

            $guest->update($validated);
            $logger->log($lockedEvent, 'guest_updated', "Invitado actualizado: {$guest->name}.", $user);

            return $guest;
        });

        return response()->json(['guest' => $guest->load(['category', 'table'])]);
    }

    /**
     * Elimina a un invitado; su silla queda libre y su invitación deja de funcionar.
     */
    public function destroy(Request $request, int $eventId, int $guestId, EventActivityLogger $logger): JsonResponse
    {
        $user = $request->user();
        abort_unless($user instanceof User, 401);

        $event = $user->events()->findOrFail($eventId);
        Gate::authorize('manageGuests', $event);
        $guest = $event->guests()->findOrFail($guestId);

        DB::transaction(function () use ($event, $guest, $logger, $user): void {
            $guest->delete();
            $logger->log($event, 'guest_deleted', "Invitado eliminado: {$guest->name}.", $user);
        });

        return response()->json(['id' => $guestId]);
    }

    /**
     * Envía la invitación personal con su código QR a un invitado con correo registrado.
     *
     * @return JsonResponse<array{email: string, invitation_url: string, message: string}>
     */
    public function sendInvitation(Request $request, int $eventId, int $guestId): JsonResponse
    {
        $user = $request->user();
        abort_unless($user instanceof User, 401);

        $event = $user->events()->findOrFail($eventId);
        Gate::authorize('manageGuests', $event);
        $guest = $event->guests()->findOrFail($guestId);
        $validated = $request->validate([
            'qr_png' => [
                'required',
                'string',
                'max:100000',
                'regex:/^data:image\/png;base64,[A-Za-z0-9+\/=]+$/',
            ],
        ]);

        if (! filter_var($guest->email, FILTER_VALIDATE_EMAIL)) {
            throw ValidationException::withMessages([
                'email' => 'El invitado no tiene un correo válido registrado.',
            ]);
        }

        if (config('mail.default') === 'log') {
            return response()->json(['message' => 'El envío de correo no está configurado: la invitación no salió. Configura el servidor de correo en el archivo .env.'], 503);
        }

        $guest->load('event.venue');
        $publicUrl = rtrim((string) config('app.public_url'), '/');
        $path = route('public.invitations.show', ['qr_token' => $guest->qr_token], false);
        $invitationUrl = $publicUrl === '' ? url($path) : $publicUrl.$path;

        try {
            Mail::to($guest->email)->send(new GuestInvitation(
                $guest,
                $invitationUrl,
                $validated['qr_png'],
            ));
        } catch (Throwable $exception) {
            report($exception);

            return response()->json(['message' => 'No se pudo enviar el correo. Revisa la configuración e inténtalo de nuevo.'], 502);
        }

        return response()->json([
            'message' => 'Invitación enviada correctamente.',
            'email' => $guest->email,
            'invitation_url' => $invitationUrl,
        ]);
    }

    /**
     * Asigna o libera la silla reservada de un invitado de un evento propio.
     *
     * @return JsonResponse<array{guest: Guest}>
     */
    public function assignSeat(Request $request, int $eventId, int $guestId): JsonResponse
    {
        $user = $request->user();
        abort_unless($user instanceof User, 401);

        $event = $user->events()->findOrFail($eventId);
        Gate::authorize('manageLayout', $event);
        $validated = $request->validate([
            'table_id' => ['nullable', 'integer'],
            'seat_number' => ['nullable', 'integer', 'min:1', 'max:255'],
        ]);

        $tableId = $validated['table_id'] ?? null;
        $seatNumber = $validated['seat_number'] ?? null;

        if (($tableId === null) !== ($seatNumber === null)) {
            throw ValidationException::withMessages([
                'seat_number' => 'La mesa y el número de silla deben indicarse juntos.',
            ]);
        }

        $guest = DB::transaction(function () use ($event, $guestId, $tableId, $seatNumber): Guest {
            $lockedEvent = Event::query()->whereKey($event->id)->lockForUpdate()->firstOrFail();
            $guest = $lockedEvent->guests()->whereKey($guestId)->lockForUpdate()->firstOrFail();

            if ($tableId !== null) {
                if ($guest->invitation_status === Guest::STATUS_REJECTED) {
                    throw ValidationException::withMessages([
                        'table_id' => "{$guest->name} rechazó la invitación: no se le puede asignar silla.",
                    ]);
                }

                $table = $lockedEvent->tables()->whereKey($tableId)->lockForUpdate()->firstOrFail();

                if ($seatNumber > $table->capacity) {
                    throw ValidationException::withMessages([
                        'seat_number' => 'El número de silla excede el aforo de la mesa.',
                    ]);
                }

                $occupant = $lockedEvent->guests()
                    ->where('table_id', $tableId)
                    ->where('seat_number', $seatNumber)
                    ->whereKeyNot($guest->id)
                    ->lockForUpdate()
                    ->first();

                $occupant?->update([
                    'table_id' => null,
                    'seat_number' => null,
                ]);
            }

            $guest->update([
                'table_id' => $tableId,
                'seat_number' => $seatNumber,
            ]);

            return $guest;
        });

        return response()->json([
            'guest' => $guest->load(['category', 'table']),
        ]);
    }

    /**
     * Marca o desmarca la asistencia de un invitado durante el día del evento.
     *
     * @return JsonResponse<array{guest: Guest}>
     */
    public function attendance(Request $request, int $eventId, int $guestId, EventActivityLogger $logger): JsonResponse
    {
        $user = $request->user();
        abort_unless($user instanceof User, 401);
        $event = $user->events()->findOrFail($eventId);
        Gate::authorize('checkIn', $event);
        $validated = $request->validate(['attended' => ['required', 'boolean']]);
        $guest = $event->guests()->findOrFail($guestId);
        $guest->update(['attended_at' => $validated['attended'] ? ($guest->attended_at ?? now()) : null]);
        $logger->log($event, 'attendance', ($validated['attended'] ? 'Asistencia registrada: ' : 'Asistencia retirada: ').$guest->name, $user);

        return response()->json(['guest' => $guest->load('category')]);
    }

    /**
     * Registra la asistencia de un invitado escaneando su código QR durante el día del evento.
     *
     * @return JsonResponse<array{guest: Guest, already_checked_in: bool}>
     */
    public function checkInByQr(Request $request, int $eventId, EventActivityLogger $logger): JsonResponse
    {
        $user = $request->user();
        abort_unless($user instanceof User, 401);

        $event = $user->events()->findOrFail($eventId);
        Gate::authorize('checkIn', $event);

        $validated = $request->validate([
            'qr_token' => ['required', 'uuid'],
        ]);

        $guest = $event->guests()
            ->with(['category', 'table'])
            ->whereRaw('lower(qr_token) = ?', [strtolower($validated['qr_token'])])
            ->first();

        if (! $guest instanceof Guest) {
            return response()->json([
                'message' => 'El código QR no corresponde a ningún invitado de este evento.',
            ], 404);
        }

        if ($guest->invitation_status === Guest::STATUS_REJECTED) {
            throw ValidationException::withMessages([
                'qr_token' => "{$guest->name} rechazó la invitación y no puede acreditarse.",
            ]);
        }

        $alreadyCheckedIn = $guest->attended_at !== null;

        if (! $alreadyCheckedIn) {
            $guest->update(['attended_at' => now()]);
            $logger->log($event, 'attendance', "Asistencia registrada por QR: {$guest->name}", $user);
        }

        return response()->json([
            'already_checked_in' => $alreadyCheckedIn,
            'guest' => $guest->fresh()->load(['category', 'table']),
        ]);
    }
}
