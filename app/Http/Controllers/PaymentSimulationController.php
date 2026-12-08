<?php

/**
 * @empresa Bigbitbyte
 *
 * @autor Ivan Hernandez Hinojosa
 *
 * @creado 24/noviembre/2026
 *
 * @modificado 05/diciembre/2026
 *
 * @descripción Muestra y confirma los pagos simulados de paquetes y planes.
 */

namespace App\Http\Controllers;

use App\Models\Event;
use App\Models\Package;
use App\Models\Plan;
use App\Models\User;
use App\Services\BudgetService;
use App\Services\EventActivityLogger;
use App\Services\PlanUpgradeService;
use App\Services\ProviderBookingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class PaymentSimulationController extends Controller
{
    /**
     * Presenta el pago de prueba para un paquete o plan.
     */
    public function show(Request $request, PlanUpgradeService $upgrades): Response|RedirectResponse
    {
        abort_unless(config('services.payments.simulation'), 404);

        $validated = $request->validate([
            'type' => ['required', Rule::in(['package', 'plan'])],
            'id' => ['required', 'integer', 'min:1'],
        ]);
        $user = $request->user();
        abort_unless($user instanceof User, 401);

        $intent = [
            'type' => $validated['type'],
            'id' => $validated['id'],
            'token' => (string) Str::uuid(),
        ];
        $request->session()->put('payment_simulation_intent', $intent);

        if ($validated['type'] === 'package') {
            $purchase = Package::query()
                ->whereKey($validated['id'])
                ->whereHas('event', fn ($query) => $query->where('user_id', $user->id))
                ->firstOrFail();
            Gate::authorize('managePackages', $purchase->event);

            return Inertia::render('Payments/SimulatePayment', [
                'type' => 'package',
                'id' => $purchase->id,
                'token' => $intent['token'],
                'title' => $purchase->name,
                'referenceAmount' => (float) $purchase->estimated_price,
                'chargeAmount' => 1.00,
            ]);
        }

        $plan = Plan::query()->whereKey($validated['id'])->where('is_free', false)->firstOrFail();
        $event = $upgrades->targetEventFor($user);
        $error = $event === null ? 'Crea un evento antes de ampliar su plan.' : $upgrades->upgradeError($event, $plan);

        if ($error !== null) {
            return to_route('plans.index')->withErrors(['subscribe' => $error]);
        }

        $request->session()->put('payment_simulation_intent', [...$intent, 'event_id' => $event->id]);

        return Inertia::render('Payments/SimulatePayment', [
            'type' => 'plan',
            'id' => $plan->id,
            'token' => $intent['token'],
            'title' => "Plan {$plan->name} · {$event->name}",
            'referenceAmount' => $upgrades->amountDue($event, $plan),
            'chargeAmount' => 1.00,
        ]);
    }

    /**
     * Confirma la compra de prueba y actualiza el recurso correspondiente.
     */
    public function confirm(
        Request $request,
        PlanUpgradeService $upgrades,
        EventActivityLogger $logger,
        BudgetService $budget,
        ProviderBookingService $bookings,
    ): RedirectResponse {
        abort_unless(config('services.payments.simulation'), 404);

        $validated = $request->validate([
            'type' => ['required', Rule::in(['package', 'plan'])],
            'id' => ['required', 'integer', 'min:1'],
            'token' => ['required', 'string'],
        ]);
        $user = $request->user();
        abort_unless($user instanceof User, 401);

        $intent = $request->session()->get('payment_simulation_intent');
        $matchesIntent = is_array($intent)
            && $intent['type'] === $validated['type']
            && (int) ($intent['id'] ?? 0) === (int) $validated['id']
            && hash_equals((string) ($intent['token'] ?? ''), $validated['token']);

        if (! $matchesIntent) {
            throw ValidationException::withMessages([
                'token' => 'Inicia el pago de prueba desde la página de confirmación.',
            ]);
        }

        $request->session()->forget('payment_simulation_intent');

        if ($validated['type'] === 'plan') {
            $plan = Plan::query()->whereKey($validated['id'])->where('is_free', false)->firstOrFail();
            $event = $user->events()->findOrFail((int) ($intent['event_id'] ?? 0));
            $upgrades->upgrade($user, $event, $plan);

            return to_route('web.events.show', ['eventId' => $event->id])->with('status', "Plan {$plan->name} activo: hasta {$plan->maxEvents()} eventos a la vez y {$plan->max_guests} invitados por evento. Ajusta el total en Info → Editar evento.");
        }

        $eventId = DB::transaction(function () use ($validated, $user, $logger, $budget, $bookings): int {
            $purchase = Package::query()
                ->whereKey($validated['id'])
                ->whereHas('event', fn ($query) => $query->where('user_id', $user->id))
                ->lockForUpdate()
                ->first();

            // Elegir otros proveedores descarta el intento anterior sin pagar.
            if (! $purchase instanceof Package) {
                throw ValidationException::withMessages([
                    'id' => 'Este intento de pago ya no es válido. Vuelve a elegir tus proveedores.',
                ]);
            }

            Gate::authorize('managePackages', $purchase->event);

            if ($purchase->is_paid) {
                throw ValidationException::withMessages([
                    'id' => 'Este paquete ya fue pagado.',
                ]);
            }

            $linkedBooking = $purchase->event->providerBookings()->where('package_id', $purchase->id)->first();

            if ($linkedBooking !== null) {
                $bookings->assertCanPay($linkedBooking);
            }

            $event = Event::query()->whereKey($purchase->event_id)->lockForUpdate()->firstOrFail();

            // Dos pagos iniciados antes de cobrar el primero no deben exceder el presupuesto.
            if ($event->packages()->where('is_paid', true)->exists()
                && (float) $purchase->estimated_price > $budget->calculateAvailableBudget($event)) {
                throw ValidationException::withMessages([
                    'id' => 'Este paquete supera el presupuesto disponible.',
                ]);
            }

            $purchase->update(['is_paid' => true]);
            $bookings->markPackageBookingsPaid($purchase);
            $logger->log($purchase->event, 'package_paid', "Pago de prueba confirmado del paquete {$purchase->name}.", $user);

            return $event->id;
        });

        return to_route('web.events.show', ['eventId' => $eventId])->with('status', 'Pago de prueba confirmado. Tus proveedores ya aparecen como contratados.');
    }
}
