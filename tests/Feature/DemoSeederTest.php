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
 * @descripción Comprueba que los datos de demostración respetan las reglas y no tocan cuentas reales.
 */

use App\Models\Event;
use App\Models\Guest;
use App\Models\User;
use App\Services\EventLifecycle;
use Database\Seeders\DemoSeeder;
use Illuminate\Support\Facades\Storage;

test('the demo data can be rebuilt without duplicating or touching other accounts', function (): void {
    Storage::fake('local');
    config(['business.demo_password' => 'Clave-de-prueba-123']);
    $real = User::factory()->create(['email' => 'persona@example.test']);

    $this->seed(DemoSeeder::class);
    $counts = [User::query()->count(), Event::query()->count(), Guest::query()->count()];
    $this->seed(DemoSeeder::class);

    expect([User::query()->count(), Event::query()->count(), Guest::query()->count()])->toBe($counts);
    $this->assertModelExists($real);

    $organizer = User::query()->where('email', DemoSeeder::ORGANIZER_EMAIL)->firstOrFail();
    expect(app(EventLifecycle::class)->activeEventsFor($organizer))->toHaveCount(7)
        ->and($organizer->events()->withCount('guests')->get()->every(fn (Event $event): bool => $event->guests_count <= $event->guest_count))->toBeTrue();
});

test('the demo data is refused in production', function (): void {
    app()->detectEnvironment(fn (): string => 'production');

    expect(fn () => app()->call([app(DemoSeeder::class), 'run']))->toThrow(RuntimeException::class);

    $this->assertDatabaseCount('users', 0);
});
