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
 * @descripción Comprueba los filtros de cuentas y las vistas de detalle del superadministrador.
 */

use App\Enums\UserRole;
use App\Models\Event;
use App\Models\Plan;
use App\Models\User;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia;

function superAdmin(): User
{
    return User::factory()->create(['role' => UserRole::SuperAdmin, 'name' => 'Zoe Admin']);
}

function eventOf(User $user, string $name = 'Boda consultada'): Event
{
    $event = $user->events()->create([
        'plan_id' => Plan::fromCatalog('basic')->id,
        'name' => $name,
        'category' => 'Boda',
        'event_date' => now()->addDays(40)->toDateString(),
        'guest_count' => 20,
        'total_budget' => 10000,
        'public_uuid' => (string) Str::uuid(),
    ]);
    $event->guestCategories()->create(['name' => 'Familia', 'guest_count' => 20, 'priority' => 1, 'public_uuid' => (string) Str::uuid()]);

    return $event;
}

test('the account list filters by status and events and sorts by events', function (): void {
    $busy = User::factory()->create(['name' => 'Beto']);
    eventOf($busy);
    User::factory()->create(['name' => 'Ana']);
    User::factory()->create(['name' => 'Carla', 'is_active' => false]);
    $admin = superAdmin();

    $this->actingAs($admin)->get('/admin/users?status=inactive')
        ->assertInertia(fn (AssertableInertia $page) => $page->has('users.data', 1)->where('users.data.0.name', 'Carla'));
    $this->actingAs($admin)->get('/admin/users?events=with')
        ->assertInertia(fn (AssertableInertia $page) => $page->has('users.data', 1)->where('users.data.0.name', 'Beto'));
    $this->actingAs($admin)->get('/admin/users?sort=events&per_page=25')
        ->assertInertia(fn (AssertableInertia $page) => $page->where('users.data.0.name', 'Beto')->where('users.per_page', 25));
});

test('unknown list filters are ignored instead of redirecting', function (string $query): void {
    $admin = superAdmin();
    $this->actingAs($admin)->get("/admin/users?{$query}");

    $this->actingAs($admin)->get("/admin/users?{$query}")
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page) => $page->where('users.per_page', 10)->where('filters.role', ''));
})->with(['per_page=5000', 'role=root&sort=x', 'search[]=a&status[]=b']);

test('unknown guest filters on the event detail are ignored', function (): void {
    $event = eventOf(User::factory()->create());

    $this->actingAs(superAdmin())->get("/admin/users/{$event->user_id}/events/{$event->id}?guest_status=x&guest_search[]=y")->assertOk();
});

test('a superadmin sees an account with its events', function (): void {
    $organizer = User::factory()->create();
    $event = eventOf($organizer);
    $event->guests()->create(['name' => 'Invitada', 'category_id' => $event->guestCategories()->value('id'), 'qr_token' => (string) Str::uuid(), 'invitation_status' => 'confirmed']);

    $this->actingAs(superAdmin())->get("/admin/users/{$organizer->id}")
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->component('Admin/UserDetail')
            ->where('account.email', $organizer->email)
            ->missing('account.password')
            ->where('events.0.name', 'Boda consultada')
            ->where('totals.guests', 1)
            ->where('totals.confirmed', 1));
});

test('the event detail lists guests without their email or personal link', function (): void {
    $organizer = User::factory()->create();
    $event = eventOf($organizer);
    $event->guests()->create(['name' => 'Invitada', 'category_id' => $event->guestCategories()->value('id'), 'email' => 'invitada@example.test', 'qr_token' => (string) Str::uuid()]);
    $event->guests()->create(['name' => 'Otra', 'category_id' => $event->guestCategories()->value('id'), 'qr_token' => (string) Str::uuid(), 'invitation_status' => 'rejected']);

    $this->actingAs(superAdmin())->get("/admin/users/{$organizer->id}/events/{$event->id}?guest_status=pending")
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->component('Admin/EventDetail')
            ->where('summary.registered', 2)
            ->has('guests.data', 1)
            ->where('guests.data.0.name', 'Invitada')
            ->missing('guests.data.0.email')
            ->missing('guests.data.0.qr_token'));
});

test('an event is only shown under the account that owns it', function (): void {
    $event = eventOf(User::factory()->create());
    $other = User::factory()->create();

    $this->actingAs(superAdmin())->get("/admin/users/{$other->id}/events/{$event->id}")->assertNotFound();
});

test('organizers are redirected away from account and event details', function (string $path): void {
    $organizer = User::factory()->create();
    $event = eventOf($organizer);

    $this->actingAs($organizer)
        ->get(str_replace(['{user}', '{event}'], [$organizer->id, $event->id], $path))
        ->assertRedirect();
})->with(['/admin/users/{user}', '/admin/users/{user}/events/{event}']);
