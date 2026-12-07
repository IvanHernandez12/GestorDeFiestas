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
 * @descripción Autoriza las acciones sobre eventos según propietario, etapa y plan.
 */

namespace App\Policies;

use App\Models\Event;
use App\Models\User;
use App\Services\EventAccess;
use Illuminate\Auth\Access\Response;

class EventPolicy
{
    /**
     * Recibe las reglas de acceso por plan y etapa.
     */
    public function __construct(private EventAccess $access) {}

    /**
     * Consultar el evento.
     */
    public function view(User $user, Event $event): Response
    {
        if ($event->user_id !== $user->id || ! $this->access->allows($event, 'view')) {
            return Response::denyAsNotFound();
        }

        return Response::allow();
    }

    /**
     * Editar los datos del evento.
     */
    public function update(User $user, Event $event): Response
    {
        return $this->decide($user, $event, 'update');
    }

    /**
     * Administrar invitados.
     */
    public function manageGuests(User $user, Event $event): Response
    {
        return $this->decide($user, $event, 'manageGuests');
    }

    /**
     * Ampliar el plan del evento.
     */
    public function upgrade(User $user, Event $event): Response
    {
        return $this->decide($user, $event, 'upgrade');
    }

    /**
     * Registrar llegadas.
     */
    public function checkIn(User $user, Event $event): Response
    {
        return $this->decide($user, $event, 'checkIn');
    }

    /**
     * Consultar el plano.
     */
    public function viewLayout(User $user, Event $event): Response
    {
        return $this->decide($user, $event, 'viewLayout');
    }

    /**
     * Editar el plano.
     */
    public function manageLayout(User $user, Event $event): Response
    {
        return $this->decide($user, $event, 'manageLayout');
    }

    /**
     * Consultar el presupuesto.
     */
    public function viewBudget(User $user, Event $event): Response
    {
        return $this->decide($user, $event, 'viewBudget');
    }

    /**
     * Contratar paquetes de proveedores.
     */
    public function managePackages(User $user, Event $event): Response
    {
        return $this->decide($user, $event, 'managePackages');
    }

    /**
     * Descargar reportes.
     */
    public function downloadReport(User $user, Event $event): Response
    {
        return $this->decide($user, $event, 'downloadReport');
    }

    /**
     * Consultar el álbum.
     */
    public function viewPhotos(User $user, Event $event): Response
    {
        return $this->decide($user, $event, 'viewPhotos');
    }

    /**
     * El administrador no sube fotos desde la web; solo invitados escaneados en el evento.
     */
    public function uploadPhotos(User $user, Event $event): Response
    {
        if ($event->user_id !== $user->id || ! $this->access->allows($event, 'view')) {
            return Response::denyAsNotFound();
        }

        return Response::deny('El administrador no puede subir fotos; solo los invitados con asistencia registrada pueden hacerlo.');
    }

    /**
     * Usar el asistente de acomodo.
     */
    public function useSeatingAssistant(User $user, Event $event): Response
    {
        return $this->decide($user, $event, 'useSeatingAssistant');
    }

    /**
     * Consultar la bitácora.
     */
    public function viewActivityLog(User $user, Event $event): Response
    {
        return $this->decide($user, $event, 'viewActivityLog');
    }

    /**
     * Los eventos ajenos o expirados se ocultan; el resto responde con el motivo del rechazo.
     */
    private function decide(User $user, Event $event, string $ability): Response
    {
        if ($event->user_id !== $user->id || ! $this->access->allows($event, 'view')) {
            return Response::denyAsNotFound();
        }

        $message = $this->access->denialMessage($event, $ability);

        return $message === null ? Response::allow() : Response::deny($message);
    }
}
