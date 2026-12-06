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
 * @descripción Aplica los límites de creación de eventos e invitados.
 */

namespace App\Services;

use App\Models\Event;
use App\Models\Plan;
use App\Models\User;

class PlanLimitService
{
    /**
     * Recibe el servicio de ciclo de vida.
     */
    public function __construct(private EventLifecycle $lifecycle) {}

    /**
     * Devuelve el mensaje de error cuando el usuario no puede crear otro evento.
     */
    public function eventCreationError(User $user, int $requestedGuests): ?string
    {
        $activeEvent = $this->lifecycle->activeEventFor($user);

        if ($activeEvent !== null) {
            $date = $this->lifecycle->nextCreationDate($activeEvent)->format('d/m/Y');

            return "Ya tienes un evento en curso. Podrás crear uno nuevo a partir del {$date}.";
        }

        $maxGuests = Plan::free()->max_guests;

        if ($requestedGuests > $maxGuests) {
            return "Todo evento nuevo inicia en el Plan Gratuito: máximo {$maxGuests} invitados. Podrás ampliarlo después de crearlo.";
        }

        return null;
    }

    /**
     * Devuelve el mensaje de error cuando el evento ya no puede aceptar más invitados.
     */
    public function guestCreationError(Event $event): ?string
    {
        $permittedGuests = min((int) $event->guest_count, $event->effectivePlan()->max_guests);

        if ($event->guests()->count() >= $permittedGuests) {
            return "El evento ya alcanzó el máximo de {$permittedGuests} invitados registrados.";
        }

        return null;
    }
}
