<?php

/**
 * @empresa Bigbitbyte
 *
 * @autor Claude AI
 *
 * @creado 02/diciembre/2026
 *
 * @modificado 02/diciembre/2026
 *
 * @descripción Calcula la etapa de los eventos según la fecha en la zona horaria del negocio.
 */

namespace App\Services;

use App\Enums\EventPhase;
use App\Models\Event;
use App\Models\User;
use Carbon\CarbonImmutable;

class EventLifecycle
{
    /**
     * Fecha actual del negocio, sin hora.
     */
    public function today(): CarbonImmutable
    {
        return CarbonImmutable::parse(now(config('business.timezone'))->toDateString(), 'UTC');
    }

    public function earliestEventDate(): CarbonImmutable
    {
        return $this->today()->addDays((int) config('business.min_days_ahead'));
    }

    public function latestEventDate(): CarbonImmutable
    {
        return $this->today()->addMonthsNoOverflow((int) config('business.max_months_ahead'));
    }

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
     * Evento en curso (planeación, día del evento o resumen) que impide crear otro.
     */
    public function activeEventFor(User $user): ?Event
    {
        return $user->events()
            ->whereNull('cancelled_at')
            ->whereDate('event_date', '>=', $this->today()->subDay()->toDateString())
            ->orderBy('event_date')
            ->orderBy('id')
            ->first();
    }

    /**
     * Primer día en que el usuario puede crear otro evento.
     */
    public function nextCreationDate(Event $event): CarbonImmutable
    {
        return CarbonImmutable::parse($event->event_date->toDateString(), 'UTC')->addDays(2);
    }
}
