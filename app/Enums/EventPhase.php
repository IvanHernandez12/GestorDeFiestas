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
 * @descripción Enumera las etapas del ciclo de vida de un evento.
 */

namespace App\Enums;

enum EventPhase: string
{
    case Planning = 'planning';
    case EventDay = 'event_day';
    case Summary = 'summary';
    case Past = 'past';
    case Expired = 'expired';

    public function label(): string
    {
        return match ($this) {
            self::Planning => 'Planeación',
            self::EventDay => 'Día del evento',
            self::Summary => 'Resumen',
            self::Past => 'Evento pasado',
            self::Expired => 'Expirado',
        };
    }
}
