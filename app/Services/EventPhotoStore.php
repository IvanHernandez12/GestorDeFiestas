<?php

/**
 * @empresa Bigbitbyte
 *
 * @autor Carlos González Laines
 *
 * @asistencia Claude (IA)
 *
 * @creado 02/diciembre/2026
 *
 * @modificado 05/diciembre/2026
 *
 * @descripción Guarda las fotografías de un evento respetando el límite del paquete.
 */

namespace App\Services;

use App\Models\Event;
use App\Models\EventPhoto;
use App\Models\Guest;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class EventPhotoStore
{
    /**
     * Reglas de validación para una fotografía subida.
     *
     * @return array<string, list<string>>
     */
    public static function rules(): array
    {
        return [
            'photo' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:'.config('business.photos.max_kilobytes')],
        ];
    }

    /**
     * Calcula el límite elástico por invitado según los asistentes no rechazados del evento.
     */
    public function perGuestLimit(Event $event): int
    {
        $limit = (int) config('business.photos.limit');
        $minCap = (int) config('business.photos.min_per_guest_cap', 20);
        $activeGuests = max(1, $event->guests()->where('invitation_status', '!=', Guest::STATUS_REJECTED)->count());
        $elastic = max($minCap, (int) ceil(($limit / $activeGuests) * 2));

        if ($activeGuests >= 2) {
            return min($elastic, (int) floor($limit / 2));
        }

        return min($elastic, $limit);
    }

    /**
     * Devuelve los segundos restantes de espera antes de la siguiente fotografía de un invitado.
     */
    public function cooldownRemainingSeconds(Event $event, Guest $guest): int
    {
        $cooldown = (int) config('business.photos.cooldown_seconds', 45);

        if ($cooldown <= 0) {
            return 0;
        }

        $lastPhoto = $event->photos()
            ->where('guest_id', $guest->id)
            ->latest('id')
            ->first();

        if (! $lastPhoto instanceof EventPhoto || $lastPhoto->created_at === null) {
            return 0;
        }

        $elapsed = (int) $lastPhoto->created_at->diffInSeconds(now(), false);

        return max(0, $cooldown - max(0, $elapsed));
    }

    /**
     * Resumen de cuotas disponibles y tiempo de espera para el evento e invitado.
     *
     * @return array{limit_total: int, used_total: int, remaining_total: int, cooldown_seconds: int, guest_limit: int, guest_used: int, guest_remaining: int, cooldown_remaining_seconds: int, has_any_check_in: bool}
     */
    public function quotaFor(Event $event, ?Guest $guest = null): array
    {
        $limitTotal = (int) config('business.photos.limit');
        $usedTotal = $event->photos()->count();
        $guestLimit = $this->perGuestLimit($event);
        $guestUsed = $guest instanceof Guest ? $event->photos()->where('guest_id', $guest->id)->count() : 0;

        return [
            'limit_total' => $limitTotal,
            'used_total' => $usedTotal,
            'remaining_total' => max(0, $limitTotal - $usedTotal),
            'cooldown_seconds' => (int) config('business.photos.cooldown_seconds', 45),
            'guest_limit' => $guestLimit,
            'guest_used' => $guestUsed,
            'guest_remaining' => max(0, $guestLimit - $guestUsed),
            'cooldown_remaining_seconds' => $guest instanceof Guest ? $this->cooldownRemainingSeconds($event, $guest) : 0,
            'has_any_check_in' => $event->guests()->whereNotNull('attended_at')->exists(),
        ];
    }

    /**
     * Guarda una foto respetando asistencia escaneada, cooldown, techo elástico y límite global.
     */
    public function store(Event $event, UploadedFile $photo, ?Guest $guest = null): EventPhoto
    {
        return DB::transaction(function () use ($event, $photo, $guest): EventPhoto {
            $lockedEvent = Event::query()->whereKey($event->id)->lockForUpdate()->firstOrFail();

            if (! $lockedEvent->guests()->whereNotNull('attended_at')->exists()) {
                abort(403, 'La carga de fotografías se habilita cuando el administrador escanea al primer invitado.');
            }

            if (! $guest instanceof Guest) {
                abort(403, 'Solo los invitados con asistencia escaneada pueden subir fotografías.');
            }

            $lockedGuest = $lockedEvent->guests()->whereKey($guest->id)->lockForUpdate()->firstOrFail();

            if ($lockedGuest->attended_at === null) {
                abort(403, 'Tu código QR aún no ha sido escaneado en la entrada del evento.');
            }

            $cooldownRemaining = $this->cooldownRemainingSeconds($lockedEvent, $lockedGuest);

            if ($cooldownRemaining > 0) {
                throw new HttpResponseException(response()->json([
                    'message' => "Debes esperar {$cooldownRemaining} segundos antes de subir otra fotografía.",
                    'retry_after_seconds' => $cooldownRemaining,
                ], 429));
            }

            $limit = (int) config('business.photos.limit');

            if ($lockedEvent->photos()->count() >= $limit) {
                throw ValidationException::withMessages([
                    'photo' => "El álbum ya alcanzó el límite de {$limit} fotos.",
                ]);
            }

            $guestLimit = $this->perGuestLimit($lockedEvent);

            if ($lockedEvent->photos()->where('guest_id', $lockedGuest->id)->count() >= $guestLimit) {
                throw ValidationException::withMessages([
                    'photo' => "Alcanzaste tu límite de {$guestLimit} fotografías para este evento.",
                ]);
            }

            return $lockedEvent->photos()->create([
                'guest_id' => $lockedGuest->id,
                'path' => $photo->store("event-photos/{$lockedEvent->id}", 'local'),
                'original_name' => mb_substr($photo->getClientOriginalName(), 0, 255),
                'size' => $photo->getSize(),
            ]);
        });
    }
}
