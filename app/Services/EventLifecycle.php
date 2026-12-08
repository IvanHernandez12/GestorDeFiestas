<?php

/**
 * @empresa Bigbitbyte
 *
 * @autor Carlos González Laines
 *
 * @creado 02/diciembre/2026
 *
 * @modificado 05/diciembre/2026
 *
 * @descripción Calcula la etapa de los eventos según la fecha en la zona horaria del negocio.
 */

namespace App\Services;

use App\Enums\EventPhase;
use App\Models\Event;
use App\Models\User;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Collection;

class EventLifecycle
{
    /**
     * Fecha actual del negocio, sin hora.
     */
    public function today(): CarbonImmutable
    {
        return CarbonImmutable::parse(now(config('business.timezone'))->toDateString(), 'UTC');
    }

    /**
     * Primera fecha que puede elegirse para un evento:
     * sábado de la semana en curso si hoy es lunes–viernes, o lunes siguiente si hoy es fin de semana.
     */
    public function earliestEventDate(): CarbonImmutable
    {
        $today = $this->today();

        return $today->isWeekend()
            ? $today->next(CarbonInterface::MONDAY)
            : $today->next(CarbonInterface::SATURDAY);
    }

    /**
     * Última fecha que puede elegirse para un evento.
     */
    public function latestEventDate(): CarbonImmutable
    {
        return $this->today()->addMonthsNoOverflow((int) config('business.max_months_ahead'));
    }

    /**
     * Etapa del ciclo de vida en la que está el evento.
     */
    public function phaseFor(Event $event): EventPhase
    {
        if ($event->cancelled_at !== null) {
            return EventPhase::Expired;
        }

        $eventDate = CarbonImmutable::parse($event->event_date->toDateString(), 'UTC');
        $daysSince = (int) $eventDate->diffInDays($this->today());

        return match (true) {
            $daysSince < 0 => EventPhase::Planning,
            $daysSince === 0 => EventPhase::EventDay,
            $daysSince === 1 => EventPhase::Summary,
            $daysSince <= 1 + (int) config('business.history_days') => EventPhase::Past,
            default => EventPhase::Expired,
        };
    }

    /**
     * Evento en curso más próximo (planeación, día del evento o resumen).
     */
    public function activeEventFor(User $user): ?Event
    {
        return $this->activeEventsFor($user)->first();
    }

    /**
     * Eventos en curso que ocupan lugar en el plan, del más próximo al más lejano.
     *
     * @return Collection<int, Event>
     */
    public function activeEventsFor(User $user): Collection
    {
        return $user->events()
            ->whereNull('cancelled_at')
            ->whereDate('event_date', '>=', $this->today()->subDay()->toDateString())
            ->orderBy('event_date')
            ->orderBy('id')
            ->get();
    }

    /**
     * Primer día en que el usuario puede crear otro evento.
     */
    public function nextCreationDate(Event $event): CarbonImmutable
    {
        return CarbonImmutable::parse($event->event_date->toDateString(), 'UTC')->addDays(2);
    }
}
