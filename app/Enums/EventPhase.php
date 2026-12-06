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

    /**
     * Nombre de la etapa tal como se muestra al usuario.
     */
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
