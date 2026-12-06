<?php

/**
 * @empresa Bigbitbyte
 *
 * @autor Ivan Hernandez Hinojosa
 *
 * @asistencia Claude (IA)
 *
 * @creado 02/diciembre/2026
 *
 * @modificado 05/diciembre/2026
 *
 * @descripción Verifica los límites de creación de eventos y el catálogo de planes.
 */

use App\Models\Event;
use App\Models\Plan;
use App\Models\User;
use Database\Seeders\PlanSeeder;
use Illuminate\Support\Str;

/**
 * @return array<string, mixed>
 */
function newEventPayload(array $overrides = []): array
{
    return [
        'name' => 'Evento nuevo',
        'category' => 'Boda',
        'event_date' => '2027-03-10',
        'date_confirmed' => true,
        'guest_count' => 10,
        ...$overrides,
    ];
}

function eventDated(User $user, string $date): Event
{
    return $user->events()->create([
        'name' => 'Evento previo',
        'category' => 'Boda',
        'event_date' => $date,
        'guest_count' => 10,
        'total_budget' => 0,
        'public_uuid' => (string) Str::uuid(),
        'date_confirmed_at' => now(),
    ]);
}

test('seeds the four plans of the business catalog and can run twice', function (): void {
    $this->seed(PlanSeeder::class);
    $this->seed(PlanSeeder::class);

    expect(Plan::query()->orderBy('price')->get()->map(fn (Plan $plan): array => [$plan->slug, (int) $plan->price, $plan->max_guests])->all())
        ->toBe([['free', 0, 10], ['basic', 100, 50], ['intermediate', 250, 100], ['advanced', 499, 250]]);
});

test('creates a free event with ten guests without venue or budget', function (): void {
    $user = User::factory()->create();

    $this->actingAs($user, 'sanctum')
        ->postJson('/api/events', newEventPayload())
        ->assertCreated()
        ->assertJsonPath('plan.slug', 'free')
        ->assertJsonPath('phase', 'planning')
        ->assertJsonMissingPath('tables');

    expect($user->events()->firstOrFail()->date_confirmed_at)->not->toBeNull();
});

test('forbids more than ten guests on a new event', function (): void {
    $user = User::factory()->create();

    $this->actingAs($user, 'sanctum')
        ->postJson('/api/events', newEventPayload(['guest_count' => 11]))
        ->assertForbidden();

    $this->assertDatabaseCount('events', 0);
});

test('requires the date confirmation and a date within six months', function (array $overrides, string $field): void {
    $this->actingAs(User::factory()->create(), 'sanctum')
        ->postJson('/api/events', newEventPayload($overrides))
        ->assertUnprocessable()
        ->assertJsonValidationErrors($field);
})->with([
    'unconfirmed' => [['date_confirmed' => false], 'date_confirmed'],
    'one day after six months' => [['event_date' => '2027-06-03'], 'event_date'],
]);

test('accepts a date exactly six months ahead', function (): void {
    $this->actingAs(User::factory()->create(), 'sanctum')
        ->postJson('/api/events', newEventPayload(['event_date' => '2027-06-02']))
        ->assertCreated();
});

test('blocks a second event until two days after the active one', function (string $date, int $status): void {
    $user = User::factory()->create();
    eventDated($user, $date);

    $this->actingAs($user, 'sanctum')
        ->postJson('/api/events', newEventPayload())
        ->assertStatus($status);
})->with([
    'planning' => ['2026-12-20', 403],
    'event day' => ['2026-12-02', 403],
    'day after' => ['2026-12-01', 403],
    'second day after' => ['2026-11-30', 201],
]);

test('lets support cancel an event so the user can create another', function (): void {
    $user = User::factory()->create();
    $event = eventDated($user, '2027-02-01');

    $this->artisan('events:cancel', ['event' => $event->id])->assertSuccessful();

    $this->actingAs($user, 'sanctum')->postJson('/api/events', newEventPayload())->assertCreated();
    $this->assertDatabaseCount('events', 2);
});

test('returns unauthorized when creating an event without a token', function (): void {
    $this->postJson('/api/events', ['guest_count' => 5])->assertUnauthorized();
});
