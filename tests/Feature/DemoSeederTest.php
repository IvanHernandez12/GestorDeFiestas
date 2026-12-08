<?php

/**
 * @empresa Bigbitbyte
 *
 * @autor Carlos González Laines
 *
 * @creado 05/diciembre/2026
 *
 * @modificado 05/diciembre/2026
 *
 * @descripción Comprueba que los datos de demostración respetan las reglas y no tocan cuentas reales.
 */

use App\Models\Event;
use App\Models\EventProviderBooking;
use App\Models\Guest;
use App\Models\Provider;
use App\Models\User;
use App\Models\Venue;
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
    $providerOne = Provider::query()->whereHas('user', fn ($query) => $query->where('email', 'proveedor1'.DemoSeeder::DOMAIN))->firstOrFail();
    $providerThree = Provider::query()->whereHas('user', fn ($query) => $query->where('email', 'proveedor3'.DemoSeeder::DOMAIN))->firstOrFail();
    $todayEvent = $organizer->events()->where('name', 'Aniversario Familia Rivera')->firstOrFail();
    $venueTwo = Venue::query()->whereHas('user', fn ($query) => $query->where('email', 'salon2'.DemoSeeder::DOMAIN))->firstOrFail();

    expect(app(EventLifecycle::class)->activeEventsFor($organizer))->toHaveCount(7)
        ->and($organizer->events()->withCount('guests')->get()->every(fn (Event $event): bool => $event->guests_count <= $event->guest_count))->toBeTrue()
        ->and($providerOne->image_path)->not->toBeNull()
        ->and($providerOne->services()->where('is_active', true)->count())->toBe(2)
        ->and($providerThree->image_path)->toBeNull()
        ->and(Provider::query()->where('name', '100% Zana Catering')->firstOrFail()->services()->count())->toBe(1)
        ->and($todayEvent->photos()->count())->toBe(18)
        ->and($todayEvent->venue_id)->toBe($venueTwo->id)
        ->and(EventProviderBooking::query()->where('event_id', $todayEvent->id)->where('status', EventProviderBooking::STATUS_PAID)->count())->toBe(2);

    Storage::disk('local')->assertExists($providerOne->image_path);
});

test('the demo data is refused in production', function (): void {
    app()->detectEnvironment(fn (): string => 'production');

    expect(fn () => app()->call([app(DemoSeeder::class), 'run']))->toThrow(RuntimeException::class);

    $this->assertDatabaseCount('users', 0);
});
