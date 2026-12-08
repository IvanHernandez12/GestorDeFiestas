<?php

/**
 * @empresa Bigbitbyte
 *
 * @autor Carlos González Laines
 *
 * @asistencia Claude (IA)
 *
 * @creado 05/diciembre/2026
 *
 * @modificado 05/diciembre/2026
 *
 * @descripción Comprueba la edición y eliminación de categorías y las sillas de quienes rechazan.
 */

use App\Models\Event;
use App\Models\Guest;
use App\Models\GuestCategory;
use App\Models\Plan;
use App\Models\User;
use App\Services\TableDistributionService;
use Illuminate\Support\Str;

function managedEvent(): Event
{
    $event = User::factory()->create()->events()->create([
        'plan_id' => Plan::fromCatalog('basic')->id,
        'name' => 'Evento con categorías',
        'category' => 'Boda',
        'event_date' => now()->addDays(40)->toDateString(),
        'guest_count' => 24,
        'total_budget' => 10000,
        'public_uuid' => (string) Str::uuid(),
    ]);
    $event->guestCategories()->create(['name' => 'Familia', 'guest_count' => 10, 'priority' => 1, 'color' => GuestCategory::COLORS[0], 'public_uuid' => (string) Str::uuid()]);
    app(TableDistributionService::class)->distribute($event);

    return $event;
}

function categoryOf(Event $event, string $name = 'Familia'): GuestCategory
{
    return $event->guestCategories()->where('name', $name)->firstOrFail();
}

function seatedGuest(Event $event, int $seat = 1, string $name = 'Ana'): Guest
{
    $category = categoryOf($event);

    return $event->guests()->create([
        'name' => $name,
        'category_id' => $category->id,
        'qr_token' => (string) Str::uuid(),
        'table_id' => $category->tables()->orderBy('table_number')->value('id'),
        'seat_number' => $seat,
    ]);
}

test('a category can change its name and quota', function (int $quota): void {
    $event = managedEvent();
    $category = categoryOf($event);
    seatedGuest($event);

    $this->actingAs($event->user)
        ->patchJson("/api/events/{$event->id}/categories/{$category->id}", ['name' => 'Parientes', 'guest_count' => $quota])
        ->assertOk()
        ->assertJsonPath('name', 'Parientes');

    expect($category->refresh()->guest_count)->toBe($quota)
        ->and(categoryOf($event, 'Categoría General')->guest_count)->toBe(24 - $quota)
        ->and((int) $category->tables()->sum('capacity'))->toBeGreaterThanOrEqual($quota)
        ->and((int) categoryOf($event, 'Categoría General')->tables()->sum('capacity'))->toBeGreaterThanOrEqual(24 - $quota)
        ->and($event->guests()->whereNotNull('table_id')->count())->toBe(1);
})->with(['larger' => 18, 'smaller' => 4]);

test('a category quota cannot drop below its guests or exceed the free places', function (int $quota): void {
    $event = managedEvent();
    $category = categoryOf($event);
    seatedGuest($event, 1, 'Ana');
    seatedGuest($event, 2, 'Beto');

    $this->actingAs($event->user)
        ->patchJson("/api/events/{$event->id}/categories/{$category->id}", ['name' => 'Familia', 'guest_count' => $quota])
        ->assertJsonValidationErrors('guest_count');

    expect($category->refresh()->guest_count)->toBe(10);
})->with(['below registered' => 1, 'over the total' => 25]);

test('deleting a category moves its guests, quota and tables to the general one', function (): void {
    $event = managedEvent();
    $category = categoryOf($event);
    $guest = seatedGuest($event);
    $seats = (int) $event->tables()->sum('capacity');

    $this->actingAs($event->user)
        ->deleteJson("/api/events/{$event->id}/categories/{$category->id}")
        ->assertOk();

    $general = categoryOf($event, 'Categoría General');
    $this->assertModelMissing($category);
    expect($general->guest_count)->toBe(24)
        ->and($guest->refresh()->category_id)->toBe($general->id)
        ->and($guest->table_id)->not->toBeNull()
        ->and((int) $general->tables()->sum('capacity'))->toBe($seats);
});

test('the general category cannot be edited or deleted', function (string $method): void {
    $event = managedEvent();
    $general = categoryOf($event, 'Categoría General');

    $this->actingAs($event->user)
        ->json($method, "/api/events/{$event->id}/categories/{$general->id}", ['name' => 'Otra', 'guest_count' => 3])
        ->assertJsonValidationErrors('category');

    $this->assertModelExists($general);
})->with(['PATCH', 'DELETE']);

test('another organizer cannot touch the categories of an event', function (string $method): void {
    $event = managedEvent();
    $category = categoryOf($event);

    $this->actingAs(User::factory()->create())
        ->json($method, "/api/events/{$event->id}/categories/{$category->id}", ['name' => 'Ajena', 'guest_count' => 3])
        ->assertNotFound();

    expect($category->refresh()->name)->toBe('Familia');
})->with(['PATCH', 'DELETE']);

test('a guest who declines gives up the seat', function (string $channel): void {
    $event = managedEvent();
    $guest = seatedGuest($event);

    $channel === 'personal'
        ? $this->patchJson("/api/public/guest/{$guest->qr_token}/status", ['status' => 'rejected'])->assertOk()
        : $this->postJson('/api/public/categories/'.categoryOf($event)->public_uuid.'/responses', ['guest_id' => $guest->id, 'status' => 'rejected'])->assertOk();

    expect($guest->refresh()->table_id)->toBeNull()
        ->and($guest->seat_number)->toBeNull()
        ->and($guest->invitation_status)->toBe('rejected');
})->with(['personal', 'group']);

test('a seat cannot be given to a guest who declined', function (): void {
    $event = managedEvent();
    $guest = seatedGuest($event);
    $tableId = $guest->table_id;
    $guest->update(['invitation_status' => Guest::STATUS_REJECTED]);

    $this->actingAs($event->user)
        ->patchJson("/api/events/{$event->id}/guests/{$guest->id}/seat", ['table_id' => $tableId, 'seat_number' => 1])
        ->assertJsonValidationErrors('table_id');

    expect($guest->refresh()->table_id)->toBeNull();
});

test('the reserved name cannot be sneaked in with extra spaces', function (): void {
    $event = managedEvent();
    $category = categoryOf($event);

    $this->actingAs($event->user)
        ->patchJson("/api/events/{$event->id}/categories/{$category->id}", ['name' => 'Categoría   General', 'guest_count' => 10])
        ->assertJsonValidationErrors('name');
});

test('changing a quota back and forth does not split tables into small pieces', function (): void {
    $event = managedEvent();
    $category = categoryOf($event);

    foreach ([1, 24, 3, 20, 2, 10] as $quota) {
        $this->actingAs($event->user)
            ->patchJson("/api/events/{$event->id}/categories/{$category->id}", ['name' => 'Familia', 'guest_count' => $quota])
            ->assertOk();
    }

    expect((int) $event->tables()->sum('capacity'))->toBe(24)
        ->and($event->tables()->count())->toBeLessThanOrEqual(5);
});

test('the same person cannot register twice by changing spaces or capitals', function (): void {
    $event = managedEvent();
    $uuid = categoryOf($event)->public_uuid;

    $this->postJson("/api/public/category/{$uuid}/register", ['name' => 'José Pérez', 'email' => 'jose@example.test'])->assertCreated();
    $this->postJson("/api/public/category/{$uuid}/register", ['name' => 'JOSÉ   PÉREZ', 'email' => 'JOSE@example.test'])->assertJsonValidationErrors('name');
});
