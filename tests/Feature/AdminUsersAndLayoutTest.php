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
 * @descripción Comprueba roles, administración de proveedores, guardado del plano y plantillas.
 */

use App\Enums\UserRole;
use App\Models\Event;
use App\Models\Package;
use App\Models\Plan;
use App\Models\Provider;
use App\Models\User;
use App\Services\FloorPlanService;
use App\Services\TableDistributionService;
use Illuminate\Support\Str;

function layoutEvent(User $user, int $guests = 24): Event
{
    $event = $user->events()->create([
        'plan_id' => Plan::fromCatalog('basic')->id,
        'name' => 'Evento con plano',
        'category' => 'Boda',
        'event_date' => '2027-03-10',
        'guest_count' => $guests,
        'total_budget' => 100000,
        'public_uuid' => (string) Str::uuid(),
    ]);
    app(TableDistributionService::class)->distribute($event);

    return $event;
}

/** @return array{tables: list<array<string, mixed>>, spaces: list<array<string, mixed>>} */
function layoutPayload(Event $event): array
{
    return [
        'tables' => $event->tables()->orderBy('table_number')->get()
            ->map->only('id', 'table_number', 'guest_category_id', 'capacity', 'shape', 'width', 'height', 'position_x', 'position_y')
            ->all(),
        'spaces' => $event->eventSpaces()->get()->map->only('id', 'name', 'type', 'width', 'height', 'position_x', 'position_y')->all(),
    ];
}

function providerPayload(array $overrides = []): array
{
    return [
        'name' => 'Lola Pérez',
        'email' => 'lola@example.test',
        'password' => 'Secreto-12345',
        'role' => 'provider',
        'is_active' => true,
        'business_name' => 'Banquetes Lola',
        'category' => 'Banquete',
        'price' => 12000,
        'capacity' => 100,
        'contact_info' => '722 000 0000',
        'description' => null,
        'is_listed' => true,
        ...$overrides,
    ];
}

function tableCoordinates(Event $event): array
{
    return $event->tables()->orderBy('table_number')->get()
        ->map(fn ($table): array => [(float) $table->position_x, (float) $table->position_y])
        ->all();
}

test('only a superadmin can open the user administration', function (string $role, int $status): void {
    $this->actingAs(User::factory()->create(['role' => $role]))->get('/admin/users')->assertStatus($status);
})->with([['organizer', 302], ['provider', 302], ['superadmin', 200]]);

test('superadmin creates a provider that organizers see among the available ones', function (): void {
    $this->actingAs(User::factory()->superAdmin()->create())
        ->post('/admin/users', providerPayload())
        ->assertSessionHasNoErrors();

    $account = User::query()->where('email', 'lola@example.test')->firstOrFail();
    $organizer = User::factory()->create();

    expect($account->role)->toBe(UserRole::Provider)
        ->and($account->provider->name)->toBe('Banquetes Lola');
    $this->actingAs($organizer)
        ->getJson('/api/events/'.layoutEvent($organizer)->id.'/packages')
        ->assertOk()
        ->assertJsonPath('providers.0.name', 'Banquetes Lola');
});

test('hidden or deactivated providers leave the available list', function (array $changes): void {
    $this->actingAs(User::factory()->superAdmin()->create())->post('/admin/users', providerPayload($changes));
    $organizer = User::factory()->create();

    $this->actingAs($organizer)
        ->getJson('/api/events/'.layoutEvent($organizer)->id.'/packages')
        ->assertOk()
        ->assertJsonCount(0, 'providers');
})->with([
    'unlisted' => [['is_listed' => false]],
    'inactive account' => [['is_active' => false]],
]);

test('superadmin links an account to a catalog provider and reprices its catalog packages', function (): void {
    $provider = Provider::query()->create(['name' => 'Casa', 'category' => 'Jardín', 'price' => 1000]);
    $package = Package::query()->create(['category' => 'Boda', 'name' => 'Clásico', 'estimated_price' => 1000]);
    $package->providers()->attach($provider->id, ['price' => 1000]);

    $this->actingAs(User::factory()->superAdmin()->create())
        ->post('/admin/users', providerPayload(['provider_id' => $provider->id, 'price' => 1500]))
        ->assertSessionHasNoErrors();

    expect(Provider::query()->count())->toBe(1)
        ->and($provider->fresh()->user_id)->not->toBeNull()
        ->and((float) $package->fresh()->estimated_price)->toBe(1500.0);
});

test('superadmin cannot remove their own access', function (): void {
    $admin = User::factory()->superAdmin()->create();

    $this->actingAs($admin)
        ->patch("/admin/users/{$admin->id}", ['name' => $admin->name, 'email' => $admin->email, 'role' => 'organizer', 'is_active' => true])
        ->assertSessionHasErrors('role');

    expect($admin->fresh()->isSuperAdmin())->toBeTrue();
});

test('provider edits only their own listing and cannot manage events', function (): void {
    $account = User::factory()->provider()->create();
    $own = Provider::query()->create(['user_id' => $account->id, 'name' => 'Mío', 'category' => 'Sonido', 'price' => 100]);
    $other = Provider::query()->create(['name' => 'Ajeno', 'category' => 'Sonido', 'price' => 100]);

    $this->actingAs($account)->patch('/provider/profile', providerPayload(['price' => 900]))->assertSessionHasNoErrors();
    $this->actingAs($account)->get('/events')->assertRedirect('/provider/profile');
    $this->actingAs($account)->getJson('/api/events')->assertForbidden();
    $this->actingAs($account)->patch("/admin/providers/{$other->id}", providerPayload())->assertRedirect('/provider/profile');

    expect((float) $own->fresh()->price)->toBe(900.0)
        ->and($other->fresh()->name)->toBe('Ajeno');
});

test('a deactivated account cannot sign in', function (): void {
    $user = User::factory()->create(['is_active' => false]);

    $this->post('/login', ['email' => $user->email, 'password' => 'password'])->assertSessionHasErrors('email');
    $this->postJson('/api/auth/login', ['email' => $user->email, 'password' => 'password'])->assertForbidden();
    $this->assertGuest();
});

test('saving the whole layout restores a deleted table with its guests', function (): void {
    $user = User::factory()->create();
    $event = layoutEvent($user);
    $table = $event->tables()->where('table_number', 1)->firstOrFail();
    $category = $event->guestCategories()->create(['name' => 'Familia', 'guest_count' => 24, 'priority' => 1]);
    $guest = $event->guests()->create(['name' => 'Ana', 'category_id' => $category->id, 'qr_token' => (string) Str::uuid(), 'table_id' => $table->id, 'seat_number' => 2]);
    $payload = [...layoutPayload($event), 'guests' => [['id' => $guest->id, 'table_number' => 1, 'seat_number' => 2]]];
    $this->actingAs($user)->deleteJson("/events/{$event->id}/tables/{$table->id}")->assertOk();

    $this->actingAs($user)->putJson("/events/{$event->id}/layout", $payload)->assertOk();

    $restored = $event->tables()->where('table_number', 1)->firstOrFail();
    expect($event->tables()->count())->toBe(3)
        ->and($guest->fresh()->table_id)->toBe($restored->id)
        ->and($guest->fresh()->seat_number)->toBe(2);
});

test('saving the layout rejects overlapping tables and changes nothing', function (): void {
    $user = User::factory()->create();
    $event = layoutEvent($user);
    $before = tableCoordinates($event);
    $payload = layoutPayload($event);
    $payload['tables'][1]['position_x'] = $payload['tables'][0]['position_x'];
    $payload['tables'][1]['position_y'] = $payload['tables'][0]['position_y'];

    $this->actingAs($user)->putJson("/events/{$event->id}/layout", $payload)->assertJsonValidationErrors('position');

    expect(tableCoordinates($event))->toBe($before);
});

test('a layout cannot be saved on someone else\'s event', function (): void {
    $event = layoutEvent(User::factory()->create());

    $this->actingAs(User::factory()->create())->putJson("/events/{$event->id}/layout", layoutPayload($event))->assertNotFound();
});

test('every template places all tables without overlapping', function (string $template, int $guests): void {
    $user = User::factory()->create();
    $event = layoutEvent($user, $guests);
    $event->update(['plan_id' => Plan::fromCatalog('advanced')->id]);

    $this->actingAs($user)->postJson("/events/{$event->id}/layout/template", ['template' => $template])->assertOk();

    expect(overlappingPairs($event))->toBe(0)
        ->and($event->tables()->where('position_x', 0)->count())->toBe(0)
        ->and((float) $event->tables()->min('position_x'))->toBeGreaterThanOrEqual(67.0)
        ->and((float) $event->tables()->max('position_x'))->toBeLessThanOrEqual(FloorPlanService::CANVAS_WIDTH - 67.0);
})->with(FloorPlanService::TEMPLATES)->with([24, 250]);

test('the main stage can move but never be removed', function (): void {
    $user = User::factory()->create();
    $event = layoutEvent($user);
    app(FloorPlanService::class)->ensureStage($event);
    $stage = $event->eventSpaces()->where('type', 'main_stage')->firstOrFail();
    $payload = [...layoutPayload($event), 'spaces' => []];

    $this->actingAs($user)->putJson("/events/{$event->id}/layout", $payload)->assertJsonValidationErrors('spaces');
    $this->actingAs($user)->deleteJson("/events/{$event->id}/spaces/{$stage->id}")->assertUnprocessable();
    $this->actingAs($user)->patchJson("/events/{$event->id}/spaces/{$stage->id}", ['position_y' => 800])->assertOk();

    expect((float) $stage->fresh()->position_y)->toBe(800.0);
});

test('templates never place tables over the main stage', function (string $template): void {
    $user = User::factory()->create();
    $event = layoutEvent($user, 40);
    app(FloorPlanService::class)->ensureStage($event);

    $this->actingAs($user)->postJson("/events/{$event->id}/layout/template", ['template' => $template])->assertOk();

    expect(overlappingPairs($event))->toBe(0);
})->with(FloorPlanService::TEMPLATES);
