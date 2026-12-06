<?php

/**
 * @empresa Bigbitbyte
 *
 * @autor Ivan Hernandez Hinojosa
 *
 * @asistencia Claude (IA)
 *
 * @creado 24/noviembre/2026
 *
 * @modificado 05/diciembre/2026
 *
 * @descripción Presenta los planes por evento y atiende su contratación.
 */

namespace App\Http\Controllers;

use App\Models\Plan;
use App\Models\User;
use App\Services\EventLifecycle;
use App\Services\MercadoPagoSandbox;
use App\Services\PlanUpgradeService;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\Response as SymfonyResponse;
use Throwable;

class PlanController extends Controller
{
    /**
     * Muestra el catálogo de planes en relación con el evento en curso.
     */
    public function index(Request $request, EventLifecycle $lifecycle, PlanUpgradeService $upgrades): Response
    {
        $user = $request->user();
        abort_unless($user instanceof User, 401);
        $event = $upgrades->targetEventFor($user);
        $currentPlan = $event?->effectivePlan() ?? Plan::free();

        return Inertia::render('Plans/Index', [
            'plans' => collect(config('business.plans'))->map(function (array $definition, string $slug) use ($event, $upgrades): array {
                $plan = Plan::fromCatalog($slug);

                return [
                    'id' => $plan->id,
                    'name' => $plan->name,
                    'slug' => $slug,
                    'price' => (float) $plan->price,
                    'is_free' => $plan->is_free,
                    'features' => $definition['features'],
                    'max_guests' => $plan->max_guests,
                    'max_events' => $plan->maxEvents(),
                    'modules' => $plan->modules,
                    'can_upgrade' => $event !== null && $upgrades->upgradeError($event, $plan) === null,
                    'amount_due' => $event === null ? (float) $plan->price : $upgrades->amountDue($event, $plan),
                ];
            })->values(),
            'currentPlanId' => $currentPlan->id,
            'activeEvent' => $event === null ? null : [
                'id' => $event->id,
                'name' => $event->name,
                'phase_label' => $lifecycle->phaseFor($event)->label(),
            ],
        ]);
    }

    /**
     * Inicia la compra simulada para ampliar el plan del evento en curso.
     */
    public function subscribe(Request $request, Plan $plan, PlanUpgradeService $upgrades, MercadoPagoSandbox $sandbox): SymfonyResponse
    {
        $user = $request->user();
        abort_unless($user instanceof User, 401);

        if ($plan->is_free) {
            return back()->withErrors(['subscribe' => 'El plan Gratuito no requiere suscripción.']);
        }

        $event = $upgrades->targetEventFor($user);
        $error = $event === null ? 'Crea un evento antes de ampliar su plan.' : $upgrades->upgradeError($event, $plan);

        if ($error !== null) {
            return back()->withErrors(['subscribe' => $error]);
        }

        if (config('services.payments.simulation')) {
            return to_route('payments.simulate', [
                'type' => 'plan',
                'id' => $plan->id,
            ]);
        }

        if (! $sandbox->isConfigured()) {
            return back()->withErrors(['subscribe' => MercadoPagoSandbox::CONFIGURATION_MESSAGE]);
        }

        $purchase = $upgrades->createPending($user, $event, $plan);

        try {
            $preference = $sandbox->checkout(
                $purchase->reference,
                "plan-{$plan->id}",
                "Plan {$plan->name} · {$event->name}",
                sprintf('Precio de referencia: $%.2f MXN. Cobro Sandbox para auditoría: $1.00 MXN.', $purchase->amount),
                ['event_id' => $event->id, 'plan_purchase_id' => $purchase->id],
            );
        } catch (Throwable $exception) {
            report($exception);
            $purchase->delete();

            return back()->withErrors(['subscribe' => 'No se pudo iniciar el pago de prueba. Inténtalo de nuevo.']);
        }

        $purchase->update(['mercadopago_preference_id' => $preference['id']]);

        return Inertia::location($preference['url']);
    }
}
