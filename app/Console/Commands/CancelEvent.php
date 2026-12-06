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
 * @descripción Cancela por soporte un evento capturado por error o suspendido.
 */

namespace App\Console\Commands;

use App\Models\Event;
use App\Services\EventActivityLogger;
use Illuminate\Console\Command;

class CancelEvent extends Command
{
    protected $signature = 'events:cancel {event : ID del evento} {--reason= : Motivo de la cancelación}';

    protected $description = 'Cancela un evento sin borrar sus datos y libera al usuario para crear otro.';

    /**
     * Cancela el evento indicado y lo anota en su bitácora.
     */
    public function handle(EventActivityLogger $logger): int
    {
        $event = Event::query()->find($this->argument('event'));

        if (! $event instanceof Event) {
            $this->error('No existe el evento indicado.');

            return self::FAILURE;
        }

        if ($event->cancelled_at !== null) {
            $this->warn('El evento ya estaba cancelado.');

            return self::SUCCESS;
        }

        $event->update(['cancelled_at' => now()]);
        $logger->log($event, 'event_cancelled', trim('Evento cancelado por soporte. '.$this->option('reason')));
        $this->info("Evento {$event->id} cancelado.");

        return self::SUCCESS;
    }
}
