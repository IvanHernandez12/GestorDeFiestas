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
 * @descripción Registra en la bitácora las acciones relevantes de un evento.
 */

namespace App\Services;

use App\Models\Event;
use App\Models\EventActivity;
use App\Models\User;

class EventActivityLogger
{
    /**
     * Registra una acción en la bitácora del evento.
     */
    public function log(Event $event, string $action, string $description, ?User $user = null): EventActivity
    {
        return $event->activities()->create([
            'user_id' => $user?->id,
            'action' => $action,
            'description' => mb_substr($description, 0, 500),
        ]);
    }
}
