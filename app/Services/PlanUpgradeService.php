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
 * @descripción Amplía el plan de un evento sin alterar su total de invitados, mesas ni asientos.
 */

namespace App\Services;

use App\Models\Event;
use App\Models\Plan;
use App\Models\PlanPurchase;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class PlanUpgradeService
{
    /**
     * Recibe acceso, bitácora y ciclo de vida.
     */
    public function __construct(
        private EventAccess $access,
        private EventActivityLogger $logger,
        private EventLifecycle $lifecycle,
    ) {}

    /**
     * Evento sobre el que se registra una ampliación: el más lejano que la admite,
     * porque la cobertura del plan dura lo que dure ese evento.
     */
    public function targetEventFor(User $user): ?Event
    {
        $active = $this->lifecycle->activeEventsFor($user);

        return $active->reverse()->first(fn (Event $event): bool => $this->access->allows($event, 'upgrade'))
            ?? $active->first();
    }

    /**
     * Devuelve el motivo por el que el evento no puede cambiar al plan indicado.
     */
    public function upgradeError(Event $event, Plan $plan): ?string
    {
        $message = $this->access->denialMessage($event, 'upgrade');

        if ($message !== null) {
            return $message;
        }

        if ((float) $plan->price <= (float) $event->effectivePlan()->price) {
            return 'No es posible cambiar a un plan de menor o igual precio.';
        }

        return null;
    }

    /**
     * Diferencia de precio entre el plan actual del evento y el plan solicitado.
     */
    public function amountDue(Event $event, Plan $plan): float
    {
        return max(0, (float) $plan->price - (float) $event->effectivePlan()->price);
    }

    /**
     * Aplica el cambio de plan y registra la compra dentro de una transacción.
     */
    public function upgrade(User $user, Event $event, Plan $plan): PlanPurchase
    {
        return DB::transaction(function () use ($user, $event, $plan): PlanPurchase {
            $lockedEvent = Event::query()->whereKey($event->id)->lockForUpdate()->firstOrFail();
            $error = $this->upgradeError($lockedEvent, $plan);

            if ($error !== null) {
                throw ValidationException::withMessages(['id' => $error]);
            }

            $purchase = $this->createPurchase($user, $lockedEvent, $plan, PlanPurchase::STATUS_PAID);
            $this->apply($lockedEvent, $plan, $user);

            return $purchase;
        });
    }

    /**
     * Registra una compra que se aplicará cuando el proveedor de pagos la confirme.
     */
    public function createPending(User $user, Event $event, Plan $plan): PlanPurchase
    {
        return $this->createPurchase($user, $event, $plan, PlanPurchase::STATUS_PENDING);
    }

    /**
     * Aplica una compra pendiente ya cobrada. Si el evento ya no admite el cambio, queda en revisión.
     */
    public function confirmPending(PlanPurchase $purchase, string $paymentId): bool
    {
        return DB::transaction(function () use ($purchase, $paymentId): bool {
            $locked = PlanPurchase::query()->whereKey($purchase->id)->lockForUpdate()->firstOrFail();

            if ($locked->status !== PlanPurchase::STATUS_PENDING) {
                return $locked->mercadopago_payment_id === $paymentId;
            }

            $event = Event::query()->whereKey($locked->event_id)->lockForUpdate()->firstOrFail();
            $plan = Plan::query()->findOrFail($locked->to_plan_id);
            $error = $this->upgradeError($event, $plan);
            $locked->update([
                'status' => $error === null ? PlanPurchase::STATUS_PAID : PlanPurchase::STATUS_REVIEW,
                'mercadopago_payment_id' => $paymentId,
                'paid_at' => now(),
            ]);

            if ($error !== null) {
                $this->logger->log($event, 'plan_payment_review', "Pago del plan {$plan->name} recibido sin poder aplicarse: revisar. {$error}");

                return true;
            }

            $this->apply($event, $plan, null);

            return true;
        });
    }

    /**
     * Registra la compra de un plan con el estado indicado.
     */
    private function createPurchase(User $user, Event $event, Plan $plan, string $status): PlanPurchase
    {
        return $event->planPurchases()->create([
            'user_id' => $user->id,
            'from_plan_id' => $event->effectivePlan()->id,
            'to_plan_id' => $plan->id,
            'amount' => $this->amountDue($event, $plan),
            'status' => $status,
            'reference' => (string) Str::uuid(),
            'paid_at' => $status === PlanPurchase::STATUS_PAID ? now() : null,
        ]);
    }

    /**
     * El plan cubre todos los eventos en curso de la cuenta. Solo sube el límite: el total
     * de invitados y las mesas los decide el organizador.
     */
    private function apply(Event $event, Plan $plan, ?User $user): void
    {
        $this->changePlan($event, $plan, $user);

        foreach ($this->lifecycle->activeEventsFor($event->user) as $other) {
            if ($other->id !== $event->id && (float) $other->effectivePlan()->price < (float) $plan->price) {
                $this->changePlan($other, $plan, $user);
            }
        }
    }

    /**
     * Asigna el plan a un evento y lo anota en su bitácora.
     */
    private function changePlan(Event $event, Plan $plan, ?User $user): void
    {
        $previousPlan = $event->effectivePlan();
        $event->update(['plan_id' => $plan->id]);
        $event->setRelation('plan', $plan);

        $this->logger->log($event, 'plan_upgraded', "Plan actualizado de {$previousPlan->name} a {$plan->name}.", $user);
    }
}
