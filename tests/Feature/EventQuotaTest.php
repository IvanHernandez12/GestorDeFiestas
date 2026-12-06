<?php

/**
 * @empresa Bigbitbyte
 *
 * @autor Claude AI
 *
 * @creado 05/diciembre/2026
 *
 * @modificado 05/diciembre/2026
 *
 * @descripción Comprueba cuántos eventos a la vez permite cada plan.
 */

use App\Models\Event;
use App\Models\Plan;
use App\Models\User;
use App\Services\PlanLimitService;
use App\Services\PlanUpgradeService;
use Illuminate\Support\Str;

function quotaEvent(User $user, string $date = '2027-03-10'): Event
{
    return $user->events()->create([
        'plan_id' => Plan::free()->id,
        'name' => 'Evento con cupo',
        'category' => 'Boda',
        'event_date' => $date,
        'guest_count' => 10,
        'total_budget' => 10000,
        'public_uuid' => (string) Str::uuid(),
        'date_confirmed_at' => now(),
    ]);
}

function quotaPayload(int $guests = 10): array
{
    return ['name' => 'Otro evento', 'category' => 'Boda', 'event_date' => '2027-04-10', 'date_confirmed' => true, 'guest_count' => $guests];
}

function quotaUpgrade(User $user, Event $event, string $plan): void
{
    app(PlanUpgradeService::class)->upgrade($user, $event, Plan::fromCatalog($plan));
}

test('each plan allows its number of events at once and new events inherit it', function (string $slug, int $limit): void {
    $user = User::factory()->create();
    $first = quotaEvent($user);

    if ($slug !== 'free') {
        quotaUpgrade($user, $first, $slug);
    }

    for ($created = 1; $created < $limit; $created++) {
        $this->actingAs($user)->postJson('/api/events', quotaPayload())->assertCreated()->assertJsonPath('plan.slug', $slug);
    }

    $this->actingAs($user)->postJson('/api/events', quotaPayload())->assertForbidden();

    expect($user->events()->count())->toBe($limit);
})->with([
    'free' => ['free', 1],
    'basic' => ['basic', 3],
    'intermediate' => ['intermediate', 5],
    'advanced' => ['advanced', 8],
]);

test('upgrading applies the plan to every event in progress', function (): void {
    $user = User::factory()->create();
    $first = quotaEvent($user);
    quotaUpgrade($user, $first, 'basic');
    $second = quotaEvent($user, '2027-04-10');

    quotaUpgrade($user, $first->fresh(), 'advanced');

    expect($second->fresh()->plan->slug)->toBe('advanced');
});

test('inherited events do not extend the coverage once the paid event ends', function (): void {
    $user = User::factory()->create();
    $paid = quotaEvent($user, '2027-01-10');
    quotaUpgrade($user, $paid, 'basic');
    $this->actingAs($user)->postJson('/api/events', quotaPayload(50))->assertCreated();

    $this->travelTo('2027-01-13 12:00:00');

    expect(app(PlanLimitService::class)->eventQuota($user))->toBe(['plan' => 'Gratuito', 'used' => 1, 'limit' => 1, 'canCreate' => false]);
});

test('a cancelled paid event stops covering the account', function (): void {
    $user = User::factory()->create();
    $paid = quotaEvent($user);
    quotaUpgrade($user, $paid, 'basic');

    $paid->update(['cancelled_at' => now()]);

    expect(app(PlanLimitService::class)->accountPlan($user)->slug)->toBe('free');
});
