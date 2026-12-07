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
 * @descripción Cruza la etapa del evento con los módulos del plan para decidir permisos.
 */

namespace App\Services;

use App\Enums\EventPhase;
use App\Models\Event;

class EventAccess
{
    /**
     * Recibe el servicio de ciclo de vida.
     */
    public function __construct(private EventLifecycle $lifecycle) {}

    /**
     * Indica si la acción está permitida para el evento.
     */
    public function allows(Event $event, string $ability): bool
    {
        return $this->denialMessage($event, $ability) === null;
    }

    /**
     * Devuelve el motivo del rechazo, o null cuando el permiso está concedido.
     */
    public function denialMessage(Event $event, string $ability): ?string
    {
        [$module, $phases] = $this->rules()[$ability];
        $phase = $this->lifecycle->phaseFor($event);

        if (! in_array($phase, $phases, true)) {
            return "Esta acción no está disponible en la etapa «{$phase->label()}» del evento.";
        }

        if (! $event->effectivePlan()->hasModule($module)) {
            return 'Tu plan actual no incluye este módulo.';
        }

        return null;
    }

    /**
     * @return array<string, bool>
     */
    public function permissions(Event $event): array
    {
        $permissions = [];

        foreach (array_keys($this->rules()) as $ability) {
            $permissions[$ability] = $this->allows($event, $ability);
        }

        return $permissions;
    }

    /**
     * Serializa el evento sin los datos que la etapa o el plan no permiten consultar.
     *
     * @return array<string, mixed>
     */
    public function present(Event $event): array
    {
        $permissions = $this->permissions($event);
        $phase = $this->lifecycle->phaseFor($event);
        $plan = $event->effectivePlan();
        $data = $event->toArray();

        unset($data['plan']);

        if (! $permissions['viewLayout']) {
            unset($data['tables'], $data['event_spaces']);
        }

        if (! $permissions['viewBudget']) {
            unset($data['packages']);
            $data['total_budget'] = null;
        }

        return [
            ...$data,
            'phase' => $phase->value,
            'phase_label' => $phase->label(),
            'permissions' => $permissions,
            'plan' => [
                'id' => $plan->id,
                'slug' => $plan->slug,
                'name' => $plan->name,
                'max_guests' => $plan->max_guests,
            ],
        ];
    }

    /**
     * Cada permiso indica el módulo requerido y las etapas en que está disponible.
     *
     * @return array<string, array{0: string, 1: list<EventPhase>}>
     */
    private function rules(): array
    {
        $planning = [EventPhase::Planning];
        $current = [EventPhase::Planning, EventPhase::EventDay, EventPhase::Summary];
        $visible = [...$current, EventPhase::Past];

        return [
            'view' => ['guests', $visible],
            'update' => ['guests', $planning],
            'manageGuests' => ['guests', $planning],
            'upgrade' => ['guests', $planning],
            'checkIn' => ['guests', [EventPhase::EventDay]],
            'viewLayout' => ['layout', $current],
            'manageLayout' => ['layout', $planning],
            'viewBudget' => ['budget', $current],
            'managePackages' => ['providers', $planning],
            'downloadReport' => ['reports', $current],
            'viewPhotos' => ['photos', [EventPhase::Summary, EventPhase::Past]],
            'uploadPhotos' => ['photos', [EventPhase::EventDay]],
            'useSeatingAssistant' => ['seating_assistant', $planning],
            'viewActivityLog' => ['activity_log', $current],
        ];
    }
}
