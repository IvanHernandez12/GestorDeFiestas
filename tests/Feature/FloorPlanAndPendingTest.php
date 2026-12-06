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
 * @descripción Comprueba colisiones del plano, edición de invitados y conciliación de planes.
 */

use App\Models\Event;
use App\Models\Plan;
use App\Models\PlanPurchase;
use App\Models\User;
use App\Services\FloorPlanService;
use App\Services\PlanUpgradeService;
use App\Services\TableDistributionService;
use Illuminate\Support\Str;

function floorEvent(User $user, string $plan = 'basic', int $guests = 16): Event
{
    return $user->events()->create([
        'plan_id' => Plan::fromCatalog($plan)->id,
        'name' => 'Evento con plano',
        'category' => 'Boda',
        'event_date' => '2027-03-10',
        'guest_count' => $guests,
        'total_budget' => 25000,
        'public_uuid' => (string) Str::uuid(),
    ]);
}

function overlappingPairs(Event $event): int
{
    $boxes = collect([
        ...$event->tables()->get()->map(fn ($table): array => [(float) $table->position_x, (float) $table->position_y, $table->width / 2 + 29, $table->height / 2 + 29])->all(),
        ...$event->eventSpaces()->get()->map(fn ($space): array => [(float) $space->position_x, (float) $space->position_y, $space->width / 2, $space->height / 2])->all(),
    ])->values();

    return $boxes->map(fn (array $first, int $index): int => $boxes->slice($index + 1)->filter(
        fn (array $second): bool => abs($first[0] - $second[0]) < $first[2] + $second[2]
            && abs($first[1] - $second[1]) < $first[3] + $second[3],
    )->count())->sum();
}

test('distributed tables of the largest plan never overlap', function (): void {
    $event = floorEvent(User::factory()->create(), 'advanced', 250);

    app(TableDistributionService::class)->distribute($event);

    expect($event->tables()->where('position_x', 0)->count())->toBe(0)
        ->and(overlappingPairs($event))->toBe(0)
        ->and((float) $event->tables()->max('position_y'))->toBeLessThan(FloorPlanService::MAX_HEIGHT);
});

test('rejects moving or growing a table onto another element', function (): void {
    $user = User::factory()->create();
    $event = floorEvent($user);
    $event->tables()->create(['table_number' => 1, 'capacity' => 8, 'position_x' => 200, 'position_y' => 300]);
    $table = $event->tables()->create(['table_number' => 2, 'capacity' => 8, 'position_x' => 380, 'position_y' => 300]);

    $this->actingAs($user)
        ->patchJson("/events/{$event->id}/tables/{$table->id}/position", ['position_x' => 260, 'position_y' => 300])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['position' => 'la mesa 1']);

    $this->actingAs($user)
        ->patchJson("/events/{$event->id}/tables/{$table->id}", ['width' => 200])
        ->assertUnprocessable();

    expect((float) $table->refresh()->position_x)->toBe(380.0)->and($table->width)->toBe(76);
});

test('rejects dropping a space on a table and relocates new elements', function (): void {
    $user = User::factory()->create();
    $event = floorEvent($user);
    $event->tables()->create(['table_number' => 1, 'capacity' => 8, 'position_x' => 200, 'position_y' => 300]);

    $spaceId = $this->actingAs($user)
        ->postJson("/events/{$event->id}/spaces", ['name' => 'Bar', 'type' => 'bar', 'position_x' => 200, 'position_y' => 300])
        ->assertCreated()
        ->json('id');

    expect(overlappingPairs($event))->toBe(0);

    $this->actingAs($user)
        ->patchJson("/events/{$event->id}/spaces/{$spaceId}", ['position_x' => 210, 'position_y' => 310])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('position');
});

test('arranging separates stacked elements and keeps the ones already free', function (): void {
    $user = User::factory()->create();
    $event = floorEvent($user);
    $kept = $event->tables()->create(['table_number' => 1, 'capacity' => 8, 'position_x' => 500, 'position_y' => 400]);
    $event->tables()->create(['table_number' => 2, 'capacity' => 8, 'position_x' => 520, 'position_y' => 410]);
    $event->tables()->create(['table_number' => 3, 'capacity' => 8]);

    $this->actingAs($user)
        ->postJson("/events/{$event->id}/layout/arrange")
        ->assertOk()
        ->assertJsonPath('moved', 2);

    expect(overlappingPairs($event))->toBe(0)->and((float) $kept->refresh()->position_x)->toBe(500.0);
});

test('edits and removes a guest during planning', function (): void {
    $user = User::factory()->create();
    $event = floorEvent($user);
    $full = $event->guestCategories()->create(['name' => 'Familia', 'guest_count' => 1, 'priority' => 1, 'public_uuid' => (string) Str::uuid()]);
    $open = $event->guestCategories()->create(['name' => 'Amigos', 'guest_count' => 5, 'priority' => 2, 'public_uuid' => (string) Str::uuid()]);
    $event->guests()->create(['name' => 'Titular', 'category_id' => $full->id, 'qr_token' => (string) Str::uuid()]);
    $guest = $event->guests()->create(['name' => 'Ana', 'category_id' => $open->id, 'qr_token' => (string) Str::uuid()]);
    $url = "/api/events/{$event->id}/guests/{$guest->id}";

    $this->actingAs($user)
        ->patchJson($url, ['name' => 'Ana', 'category_id' => $full->id])
        ->assertJsonValidationErrors('category_id');
    $this->actingAs($user)
        ->patchJson($url, ['name' => 'Ana López', 'email' => 'ana@example.test', 'category_id' => $open->id])
        ->assertOk()
        ->assertJsonPath('guest.name', 'Ana López')
        ->assertJsonPath('guest.qr_token', $guest->qr_token);
    $this->actingAs(User::factory()->create())->deleteJson($url)->assertNotFound();
    $this->actingAs($user)->deleteJson($url)->assertOk();

    $this->assertDatabaseMissing('guests', ['id' => $guest->id]);
});

test('guests cannot be edited or removed on the event day', function (): void {
    $user = User::factory()->create();
    $event = floorEvent($user);
    $category = $event->guestCategories()->create(['name' => 'Familia', 'guest_count' => 4, 'priority' => 1, 'public_uuid' => (string) Str::uuid()]);
    $guest = $event->guests()->create(['name' => 'Ana', 'category_id' => $category->id, 'qr_token' => (string) Str::uuid()]);
    $this->travelTo('2027-03-10 18:00:00');

    $this->actingAs($user)->deleteJson("/api/events/{$event->id}/guests/{$guest->id}")->assertForbidden();

    $this->assertDatabaseHas('guests', ['id' => $guest->id]);
});

test('a confirmed pending plan payment upgrades the event only once', function (): void {
    $user = User::factory()->create();
    $event = floorEvent($user);
    $upgrades = app(PlanUpgradeService::class);
    $purchase = $upgrades->createPending($user, $event, Plan::fromCatalog('intermediate'));

    expect($event->refresh()->effectivePlan()->slug)->toBe('basic')
        ->and($upgrades->confirmPending($purchase, '1001'))->toBeTrue()
        ->and($upgrades->confirmPending($purchase, '1001'))->toBeTrue()
        ->and($upgrades->confirmPending($purchase, '2002'))->toBeFalse()
        ->and($event->refresh()->effectivePlan()->slug)->toBe('intermediate')
        ->and($event->guest_count)->toBe(100);
});

test('a plan payment that arrives after planning is held for review', function (): void {
    $user = User::factory()->create();
    $event = floorEvent($user);
    $purchase = app(PlanUpgradeService::class)->createPending($user, $event, Plan::fromCatalog('advanced'));
    $this->travelTo('2027-03-10 18:00:00');

    app(PlanUpgradeService::class)->confirmPending($purchase, '1001');

    expect($purchase->refresh()->status)->toBe(PlanPurchase::STATUS_REVIEW)
        ->and($event->refresh()->effectivePlan()->slug)->toBe('basic');
});

test('real plan checkout reports missing sandbox configuration', function (): void {
    config(['services.payments.simulation' => false, 'services.mercadopago.webhook_url' => null]);
    $user = User::factory()->create();
    floorEvent($user);

    $this->actingAs($user)
        ->post('/plans/'.Plan::fromCatalog('advanced')->id.'/subscribe')
        ->assertSessionHasErrors('subscribe');

    expect(PlanPurchase::query()->count())->toBe(0);
});
