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
 * @descripción Autoriza las acciones sobre eventos según propietario, etapa y plan.
 */

namespace App\Policies;

use App\Models\Event;
use App\Models\User;
use App\Services\EventAccess;
use Illuminate\Auth\Access\Response;

class EventPolicy
{
    public function __construct(private EventAccess $access) {}

    public function view(User $user, Event $event): Response
    {
        if ($event->user_id !== $user->id || ! $this->access->allows($event, 'view')) {
            return Response::denyAsNotFound();
        }

        return Response::allow();
    }

    public function update(User $user, Event $event): Response
    {
        return $this->decide($user, $event, 'update');
    }

    public function manageGuests(User $user, Event $event): Response
    {
        return $this->decide($user, $event, 'manageGuests');
    }

    public function upgrade(User $user, Event $event): Response
    {
        return $this->decide($user, $event, 'upgrade');
    }

    public function checkIn(User $user, Event $event): Response
    {
        return $this->decide($user, $event, 'checkIn');
    }

    public function viewLayout(User $user, Event $event): Response
    {
        return $this->decide($user, $event, 'viewLayout');
    }

    public function manageLayout(User $user, Event $event): Response
    {
        return $this->decide($user, $event, 'manageLayout');
    }

    public function viewBudget(User $user, Event $event): Response
    {
        return $this->decide($user, $event, 'viewBudget');
    }

    public function managePackages(User $user, Event $event): Response
    {
        return $this->decide($user, $event, 'managePackages');
    }

    public function downloadReport(User $user, Event $event): Response
    {
        return $this->decide($user, $event, 'downloadReport');
    }

    public function viewPhotos(User $user, Event $event): Response
    {
        return $this->decide($user, $event, 'viewPhotos');
    }

    public function uploadPhotos(User $user, Event $event): Response
    {
        return $this->decide($user, $event, 'uploadPhotos');
    }

    public function useSeatingAssistant(User $user, Event $event): Response
    {
        return $this->decide($user, $event, 'useSeatingAssistant');
    }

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
