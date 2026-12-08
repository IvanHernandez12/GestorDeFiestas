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
 * @descripción Comprueba el flujo de pago simulado.
 */

namespace Tests\Feature;

use App\Models\Event;
use App\Models\Plan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class PaymentSimulationControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_confirming_an_owned_package_marks_it_as_paid_and_redirects_to_its_event(): void
    {
        config()->set('services.payments.simulation', true);
        $user = User::factory()->create();
        $event = $user->events()->create([
            'plan_id' => Plan::fromCatalog('basic')->id,
            'name' => 'Boda de prueba',
            'category' => 'Boda',
            'event_date' => '2027-05-10',
            'guest_count' => 20,
            'total_budget' => 40000,
            'public_uuid' => (string) Str::uuid(),
        ]);
        $package = $event->packages()->create([
            'category' => 'Boda',
            'name' => 'Paquete Premium',
            'estimated_price' => 85000,
            'is_paid' => false,
            'payment_reference' => (string) Str::uuid(),
        ]);

        $this->actingAs($user)
            ->get("/simulate-payment?type=package&id={$package->id}")
            ->assertOk();
        $token = $this->app['session']->get('payment_simulation_intent.token');

        $response = $this->actingAs($user)
            ->post('/simulate-payment/confirm', [
                'type' => 'package',
                'id' => $package->id,
                'token' => $token,
            ]);

        $response->assertRedirect("/events/{$event->id}");
        $this->get("/events/{$event->id}")->assertInertia(fn ($page) => $page->where('flash.status', fn (string $status): bool => str_starts_with($status, 'Pago de prueba confirmado')));
        $this->assertDatabaseHas('packages', ['id' => $package->id, 'is_paid' => true]);
    }

    public function test_confirmation_returns_404_for_another_users_package_and_leaves_it_unpaid(): void
    {
        config()->set('services.payments.simulation', true);
        $owner = User::factory()->create();
        $anotherUser = User::factory()->create();
        $event = $owner->events()->create([
            'plan_id' => Plan::fromCatalog('basic')->id,
            'name' => 'Evento privado',
            'category' => 'Boda',
            'event_date' => '2027-05-10',
            'guest_count' => 20,
            'total_budget' => 40000,
            'public_uuid' => (string) Str::uuid(),
        ]);
        $package = $event->packages()->create([
            'category' => 'Boda',
            'name' => 'Paquete privado',
            'estimated_price' => 85000,
            'is_paid' => false,
            'payment_reference' => (string) Str::uuid(),
        ]);

        $this->actingAs($anotherUser)
            ->post('/simulate-payment/confirm', [
                'type' => 'package',
                'id' => $package->id,
                'token' => (string) Str::uuid(),
            ])
            ->assertRedirect()
            ->assertSessionHasErrors('token');

        $this->assertDatabaseHas('packages', ['id' => $package->id, 'is_paid' => false]);
    }

    public function test_confirming_a_paid_plan_upgrades_the_active_event(): void
    {
        config()->set('services.payments.simulation', true);
        $user = User::factory()->create();
        $event = $this->planningEvent($user, 'free');
        $plan = Plan::fromCatalog('basic');

        $this->actingAs($user)
            ->get("/simulate-payment?type=plan&id={$plan->id}")
            ->assertOk();
        $token = $this->app['session']->get('payment_simulation_intent.token');

        $this->actingAs($user)
            ->post('/simulate-payment/confirm', ['type' => 'plan', 'id' => $plan->id, 'token' => $token])
            ->assertRedirect("/events/{$event->id}");

        $this->assertDatabaseHas('events', ['id' => $event->id, 'plan_id' => $plan->id, 'guest_count' => 10]);
        $this->assertDatabaseHas('plan_purchases', ['event_id' => $event->id, 'to_plan_id' => $plan->id, 'amount' => 100]);
    }

    public function test_confirming_a_discarded_attempt_explains_what_to_do(): void
    {
        config()->set('services.payments.simulation', true);
        $user = User::factory()->create();
        $event = $this->planningEvent($user, 'basic');
        $package = $event->packages()->create([
            'category' => 'Boda',
            'name' => 'Paquete abandonado',
            'estimated_price' => 1000,
            'is_paid' => false,
            'payment_reference' => (string) Str::uuid(),
        ]);
        $this->actingAs($user)->get("/simulate-payment?type=package&id={$package->id}")->assertOk();
        $token = $this->app['session']->get('payment_simulation_intent.token');
        $package->delete();

        $this->actingAs($user)
            ->post('/simulate-payment/confirm', ['type' => 'package', 'id' => $package->id, 'token' => $token])
            ->assertSessionHasErrors('id');
    }

    public function test_confirmation_token_cannot_be_reused(): void
    {
        config()->set('services.payments.simulation', true);
        $user = User::factory()->create();
        $event = $user->events()->create([
            'plan_id' => Plan::fromCatalog('basic')->id,
            'name' => 'Boda de prueba',
            'category' => 'Boda',
            'event_date' => '2027-05-10',
            'guest_count' => 20,
            'total_budget' => 40000,
            'public_uuid' => (string) Str::uuid(),
        ]);
        $package = $event->packages()->create([
            'category' => 'Boda',
            'name' => 'Paquete Premium',
            'estimated_price' => 85000,
            'is_paid' => false,
            'payment_reference' => (string) Str::uuid(),
        ]);

        $this->actingAs($user)
            ->get("/simulate-payment?type=package&id={$package->id}")
            ->assertOk();
        $token = $this->app['session']->get('payment_simulation_intent.token');

        $this->actingAs($user)
            ->post('/simulate-payment/confirm', [
                'type' => 'package',
                'id' => $package->id,
                'token' => $token,
            ])
            ->assertRedirect("/events/{$event->id}");

        $this->actingAs($user)
            ->post('/simulate-payment/confirm', [
                'type' => 'package',
                'id' => $package->id,
                'token' => $token,
            ])
            ->assertRedirect()
            ->assertSessionHasErrors('token');

        $this->assertDatabaseHas('packages', ['id' => $package->id, 'is_paid' => true]);
    }

    public function test_cannot_downgrade_to_a_cheaper_plan(): void
    {
        config()->set('services.payments.simulation', true);
        $user = User::factory()->create();
        $event = $this->planningEvent($user, 'advanced');
        $basic = Plan::fromCatalog('basic');

        $this->actingAs($user)
            ->get("/simulate-payment?type=plan&id={$basic->id}")
            ->assertRedirect('/plans')
            ->assertSessionHasErrors('subscribe');

        $this->assertDatabaseHas('events', ['id' => $event->id, 'plan_id' => Plan::fromCatalog('advanced')->id]);
        $this->assertDatabaseCount('plan_purchases', 0);
    }

    public function test_payment_started_in_planning_is_rejected_once_the_event_day_arrives(): void
    {
        config()->set('services.payments.simulation', true);
        $user = User::factory()->create();
        $event = $this->planningEvent($user, 'free');
        $plan = Plan::fromCatalog('basic');
        $this->actingAs($user)->get("/simulate-payment?type=plan&id={$plan->id}")->assertOk();
        $token = $this->app['session']->get('payment_simulation_intent.token');
        $this->travelTo('2027-05-10 18:00:00');

        $this->actingAs($user)
            ->post('/simulate-payment/confirm', ['type' => 'plan', 'id' => $plan->id, 'token' => $token])
            ->assertSessionHasErrors('id');

        $this->assertDatabaseHas('events', ['id' => $event->id, 'plan_id' => Plan::free()->id]);
    }

    private function planningEvent(User $user, string $planSlug): Event
    {
        return $user->events()->create([
            'plan_id' => Plan::fromCatalog($planSlug)->id,
            'name' => 'Boda de prueba',
            'category' => 'Boda',
            'event_date' => '2027-05-10',
            'guest_count' => 10,
            'total_budget' => 0,
            'public_uuid' => (string) Str::uuid(),
        ]);
    }
}
