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
 * @descripción Comprueba las respuestas y registros públicos de invitados, el acceso por correo y el presupuesto.
 */

use App\Models\Event;
use App\Models\Guest;
use App\Models\Plan;
use App\Models\User;
use Illuminate\Support\Str;

function responseEvent(array $attributes = []): Event
{
    $event = User::factory()->create()->events()->create([
        'plan_id' => Plan::fromCatalog('basic')->id,
        'name' => 'Boda de prueba',
        'category' => 'Boda',
        'event_date' => now()->addDays(30)->toDateString(),
        'guest_count' => 10,
        'total_budget' => 20000,
        'public_uuid' => (string) Str::uuid(),
        ...$attributes,
    ]);

    $event->guestCategories()->create(['name' => 'Familia', 'guest_count' => 5, 'priority' => 1, 'public_uuid' => (string) Str::uuid()]);

    return $event;
}

function responseGuest(Event $event, string $name = 'Ana Pérez'): Guest
{
    return $event->guests()->create(['name' => $name, 'category_id' => $event->guestCategories()->value('id'), 'qr_token' => (string) Str::uuid()]);
}

test('a response sent from the personal QR reaches the organizer', function (string $status): void {
    $event = responseEvent();
    $guest = responseGuest($event);

    $this->patchJson("/api/public/guest/{$guest->qr_token}/status", ['status' => $status])
        ->assertOk()
        ->assertJsonPath('guest.invitation_status', $status);

    $this->actingAs($event->user)
        ->getJson("/api/events/{$event->id}/guests")
        ->assertJsonPath('guests.0.invitation_status', $status)
        ->assertJsonPath('guests.0.status', $status);
})->with([Guest::STATUS_CONFIRMED, Guest::STATUS_REJECTED]);

test('public registration is only open while the event is being planned', function (): void {
    $event = responseEvent();
    $uuid = $event->guestCategories()->value('public_uuid');

    $this->travelTo($event->event_date->copy()->setTime(18, 0));

    $this->postJson("/api/public/category/{$uuid}/register", ['name' => 'Tarde'])->assertForbidden();
    $this->assertDatabaseCount('guests', 0);
});

test('public registration respects the total of the event', function (): void {
    $event = responseEvent(['guest_count' => 1]);
    responseGuest($event);

    $this->postJson('/api/public/category/'.$event->guestCategories()->value('public_uuid').'/register', ['name' => 'Beto'])
        ->assertUnprocessable();

    $this->assertDatabaseCount('guests', 1);
});

test('the same person cannot register twice in a category', function (): void {
    $event = responseEvent();
    $url = '/api/public/category/'.$event->guestCategories()->value('public_uuid').'/register';

    $this->postJson($url, ['name' => 'Ángela Ruiz', 'email' => 'angela@example.test'])->assertCreated();
    $this->postJson($url, ['name' => 'ángela ruiz', 'email' => 'Angela@example.test'])->assertUnprocessable()->assertJsonValidationErrors('name');
    $this->postJson($url, ['name' => 'Ángela Ruiz', 'email' => 'otra@example.test'])->assertCreated();

    $this->assertDatabaseCount('guests', 2);
});

test('the email is not case sensitive when registering or signing in', function (): void {
    $this->postJson('/api/register', ['name' => 'Ana', 'email' => 'Ana.Lopez@Example.test', 'password' => 'Secreto-123', 'password_confirmation' => 'Secreto-123'])
        ->assertCreated();

    $this->assertDatabaseHas('users', ['email' => 'ana.lopez@example.test']);

    $this->postJson('/api/register', ['name' => 'Ana', 'email' => 'ANA.LOPEZ@example.test', 'password' => 'Secreto-123', 'password_confirmation' => 'Secreto-123'])
        ->assertJsonValidationErrors('email');
    $this->postJson('/api/auth/login', ['email' => 'ANA.LOPEZ@EXAMPLE.TEST', 'password' => 'Secreto-123'])->assertOk();
    $this->post('/login', ['email' => 'Ana.Lopez@example.test', 'password' => 'Secreto-123'])->assertRedirect('/events');
});

test('framework errors reach people in Spanish', function (): void {
    foreach (range(1, 6) as $attempt) {
        $this->postJson('/api/auth/login', []);
    }

    $this->postJson('/api/auth/login', [])->assertTooManyRequests()->assertJsonPath('message', 'Demasiados intentos. Espera un minuto e inténtalo de nuevo.');
    $this->getJson('/api/user')->assertUnauthorized()->assertJsonPath('message', 'Tu sesión no está activa. Inicia sesión de nuevo.');
});

test('an inertia form that is sent too often shows the warning in place', function (): void {
    foreach (range(1, 3) as $attempt) {
        $this->post('/contacto', []);
    }

    $this->from('/')->post('/contacto', [], ['X-Inertia' => 'true'])
        ->assertRedirect('/')
        ->assertSessionHasErrors(['email' => 'Demasiados intentos. Espera un minuto e inténtalo de nuevo.']);
});

test('the budget cannot drop below what has already been paid', function (): void {
    $event = responseEvent();
    $event->packages()->create(['category' => 'Boda', 'name' => 'Pagado', 'estimated_price' => 12000, 'is_paid' => true]);

    $this->actingAs($event->user)
        ->patchJson("/events/{$event->id}", ['total_budget' => 8000])
        ->assertJsonValidationErrors(['total_budget' => 'pagado']);

    $this->actingAs($event->user)->patchJson("/events/{$event->id}", ['total_budget' => 15000])->assertOk();
});
