<?php

/**
 * @empresa Bigbitbyte
 *
 * @autor Carlos González Laines
 *
 * @asistencia Claude (IA)
 *
 * @creado 03/diciembre/2026
 *
 * @modificado 05/diciembre/2026
 *
 * @descripción Comprueba cupos de categorías, mesas al cambiar invitados, pagos y límites del plano.
 */

use App\Models\Event;
use App\Models\Package;
use App\Models\Plan;
use App\Models\Provider;
use App\Models\User;
use App\Services\TableDistributionService;
use Illuminate\Support\Str;

function auditEvent(User $user, int $guests = 24, array $categories = []): Event
{
    $event = $user->events()->create([
        'plan_id' => Plan::fromCatalog('basic')->id,
        'name' => 'Evento auditado',
        'category' => 'Boda',
        'event_date' => '2027-03-10',
        'guest_count' => $guests,
        'total_budget' => 10000,
        'public_uuid' => (string) Str::uuid(),
    ]);

    foreach ($categories as $name => $quota) {
        $event->guestCategories()->create(['name' => $name, 'guest_count' => $quota, 'priority' => $event->guestCategories()->count() + 1, 'public_uuid' => (string) Str::uuid()]);
    }

    app(TableDistributionService::class)->distribute($event);

    return $event;
}

test('a new category takes its quota and seats from the general one', function (): void {
    $user = User::factory()->create();
    $event = auditEvent($user, 24, ['Familia' => 8]);

    $this->actingAs($user)
        ->postJson("/api/events/{$event->id}/categories", ['name' => 'Padrinos', 'guest_count' => 10])
        ->assertCreated()
        ->assertJsonPath('guest_count', 10);

    $categories = $event->guestCategories()->get()->keyBy('name');
    expect((int) $categories->sum('guest_count'))->toBe(24)
        ->and($categories['Categoría General']->guest_count)->toBe(6)
        ->and($categories['Categoría General']->priority)->toBeGreaterThan($categories['Padrinos']->priority)
        ->and($categories['Padrinos']->color)->not->toBeNull()
        ->and((int) $categories['Padrinos']->tables()->sum('capacity'))->toBe(10)
        ->and((int) $event->tables()->sum('capacity'))->toBe(24)
        ->and(overlappingPairs($event))->toBe(0);
});

test('a new category cannot exceed the free quota', function (array $payload, string $field): void {
    $user = User::factory()->create();
    $event = auditEvent($user, 24, ['Familia' => 20]);

    $this->actingAs($user)
        ->postJson("/api/events/{$event->id}/categories", $payload)
        ->assertJsonValidationErrors($field);

    expect((int) $event->guestCategories()->sum('guest_count'))->toBe(24);
})->with([
    'too many guests' => [['name' => 'Padrinos', 'guest_count' => 5], 'guest_count'],
    'reserved name' => [['name' => 'categoria general', 'guest_count' => 1], 'name'],
    'same name in another case' => [['name' => 'FAMILIA', 'guest_count' => 1], 'name'],
]);

test('growing again after shrinking does not duplicate tables', function (): void {
    $event = auditEvent(User::factory()->create(), 24);
    $service = app(TableDistributionService::class);

    $service->resize($event, 8);
    $service->resize($event->fresh(), 24);

    expect((int) $event->tables()->sum('capacity'))->toBe(24);
});

test('a second simulated payment cannot exceed the budget', function (): void {
    config(['services.payments.simulation' => true]);
    $user = User::factory()->create();
    $event = auditEvent($user);
    [$first, $second] = collect([1, 2])->map(fn () => $event->packages()->create(['category' => 'Boda', 'name' => 'Clásico', 'estimated_price' => 6000]))->all();

    foreach ([$first, $second] as $package) {
        $token = (string) Str::uuid();
        $response = $this->actingAs($user)
            ->withSession(['payment_simulation_intent' => ['type' => 'package', 'id' => $package->id, 'token' => $token]])
            ->post('/simulate-payment/confirm', ['type' => 'package', 'id' => $package->id, 'token' => $token]);
    }

    $response->assertSessionHasErrors('id');
    expect($first->fresh()->is_paid)->toBeTrue()
        ->and($second->fresh()->is_paid)->toBeFalse();
});

test('a table center cannot be placed beyond the floor plan width', function (): void {
    $user = User::factory()->create();
    $event = auditEvent($user, 8);
    $table = $event->tables()->firstOrFail();

    $this->actingAs($user)
        ->patchJson("/events/{$event->id}/tables/{$table->id}/position", ['position_x' => 950, 'position_y' => 600])
        ->assertJsonValidationErrors('position_x');
});

test('a table cannot be left partly outside the floor plan', function (int $x, int $y): void {
    $user = User::factory()->create();
    $event = auditEvent($user, 8);
    $table = $event->tables()->firstOrFail();

    $this->actingAs($user)
        ->patchJson("/events/{$event->id}/tables/{$table->id}/position", ['position_x' => $x, 'position_y' => $y])
        ->assertJsonValidationErrors('position');
})->with([
    'left' => [20, 600],
    'top' => [450, 20],
    'right' => [880, 600],
    'bottom' => [450, 2990],
]);

test('a new space requested partly outside is placed inside', function (): void {
    $user = User::factory()->create();
    $event = auditEvent($user, 8);

    $response = $this->actingAs($user)
        ->postJson("/events/{$event->id}/spaces", ['name' => 'Barra', 'type' => 'bar', 'width' => 200, 'height' => 100, 'position_x' => 10, 'position_y' => 600])
        ->assertCreated();

    expect((float) $response->json('position_x'))->toBeGreaterThanOrEqual(100.0);
});

test('a table that becomes round gets equal width and height', function (): void {
    $user = User::factory()->create();
    $event = auditEvent($user, 8);
    $table = $event->tables()->firstOrFail();
    $table->update(['shape' => 'rectangle', 'width' => 100, 'height' => 60, 'position_x' => 450, 'position_y' => 600]);

    $this->actingAs($user)->patchJson("/events/{$event->id}/tables/{$table->id}", ['shape' => 'round'])->assertOk();

    expect($table->fresh()->height)->toEqual($table->fresh()->width);
});

test('catalog packages without any available provider are not suggested', function (): void {
    $user = User::factory()->create();
    $event = auditEvent($user);
    $provider = Provider::query()->create(['name' => 'Oculto', 'category' => 'Sonido', 'price' => 100, 'is_active' => false]);
    Package::query()->create(['category' => 'Boda', 'name' => 'Vacío', 'estimated_price' => 100])->providers()->attach($provider->id, ['price' => 100]);

    $this->actingAs($user)->getJson("/api/events/{$event->id}/packages")->assertOk()->assertJsonCount(0, 'packages');
});
