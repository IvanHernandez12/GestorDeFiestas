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
 * @descripción Aplica los límites de creación de eventos, invitados y cupo del salón.
 */

namespace App\Services;

use App\Models\Event;
use App\Models\Plan;
use App\Models\PlanPurchase;
use App\Models\User;
use App\Models\Venue;
use Illuminate\Database\Eloquent\Collection;

class PlanLimitService
{
    /**
     * Recibe el servicio de ciclo de vida.
     */
    public function __construct(private EventLifecycle $lifecycle) {}

    /**
     * Plan que cubre los eventos nuevos de la cuenta: el más alto pagado en un evento
     * todavía en curso. Los eventos heredados no extienden la cobertura al terminar el pagado.
     */
    public function accountPlan(User $user): Plan
    {
        return $this->coveringPlan($this->lifecycle->activeEventsFor($user));
    }

    /**
     * Resume cuántos eventos activos tiene la cuenta y cuántos permite su plan.
     *
     * @return array{plan: string, used: int, limit: int, canCreate: bool}
     */
    public function eventQuota(User $user): array
    {
        $active = $this->lifecycle->activeEventsFor($user);
        $plan = $this->coveringPlan($active);

        return [
            'plan' => $plan->name,
            'used' => $active->count(),
            'limit' => $plan->maxEvents(),
            'canCreate' => $active->count() < $plan->maxEvents(),
        ];
    }

    /**
     * Devuelve el mensaje de error cuando el usuario no puede crear otro evento.
     */
    public function eventCreationError(User $user, int $requestedGuests): ?string
    {
        $active = $this->lifecycle->activeEventsFor($user);
        $plan = $this->coveringPlan($active);

        if ($active->count() >= $plan->maxEvents()) {
            $reason = $active->count() === 1
                ? 'Ya tienes un evento en curso.'
                : "Tienes {$active->count()} eventos en curso y tu Plan {$plan->name} permite {$plan->maxEvents()} a la vez.";

            return "{$reason} Podrás crear uno nuevo a partir del {$this->nextSlotDate($active)}, o antes si amplías tu plan.";
        }

        if ($requestedGuests > $plan->max_guests) {
            return $plan->is_free
                ? "Todo evento nuevo inicia en el Plan Gratuito: máximo {$plan->max_guests} invitados. Podrás ampliarlo después de crearlo."
                : "Tu Plan {$plan->name} permite máximo {$plan->max_guests} invitados por evento.";
        }

        return null;
    }

    /**
     * Máximo de invitados contratables: el menor entre el plan y el cupo del salón.
     */
    public function guestLimit(Plan $plan, ?Venue $venue): int
    {
        return min($plan->max_guests, $venue?->capacity ?: $plan->max_guests);
    }

    /**
     * Devuelve el mensaje de error cuando el total de invitados no cabe en el salón.
     */
    public function venueCapacityError(?Venue $venue, int $guestCount): ?string
    {
        if ($venue === null || ! $venue->capacity || $guestCount <= $venue->capacity) {
            return null;
        }

        return "El salón «{$venue->name}» admite máximo {$venue->capacity} invitados. Reduce el total o elige otro salón.";
    }

    /**
     * Devuelve el mensaje de error cuando el evento ya no puede aceptar más invitados.
     */
    public function guestCreationError(Event $event): ?string
    {
        $permittedGuests = min((int) $event->guest_count, $event->effectivePlan()->max_guests);

        if ($event->guests()->count() >= $permittedGuests) {
            $hint = $permittedGuests < $this->guestLimit($event->effectivePlan(), $event->venue)
                ? ' Puedes aumentar el total en Info → Editar evento.'
                : '';

            return "El evento ya alcanzó el máximo de {$permittedGuests} invitados registrados.{$hint}";
        }

        return null;
    }

    /**
     * Plan más alto pagado en alguno de los eventos indicados; Gratuito si no hay ninguno.
     *
     * @param  Collection<int, Event>  $events
     */
    private function coveringPlan(Collection $events): Plan
    {
        $paidPlanIds = PlanPurchase::query()
            ->whereIn('event_id', $events->modelKeys())
            ->where('status', PlanPurchase::STATUS_PAID)
            ->select('to_plan_id');

        return Plan::query()->whereIn('id', $paidPlanIds)->orderByDesc('price')->first() ?? Plan::free();
    }

    /**
     * Primer día en que habrá lugar, considerando que la cobertura puede terminar antes.
     *
     * @param  Collection<int, Event>  $active
     */
    private function nextSlotDate(Collection $active): string
    {
        foreach ($active as $event) {
            $date = $this->lifecycle->nextCreationDate($event);
            $remaining = $active->filter(fn (Event $other): bool => $this->lifecycle->nextCreationDate($other)->greaterThan($date));

            if ($remaining->count() < $this->coveringPlan($remaining)->maxEvents()) {
                break;
            }
        }

        return $date->format('d/m/Y');
    }
}
