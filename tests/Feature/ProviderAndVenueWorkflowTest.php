<?php

/**
 * @empresa Bigbitbyte
 *
 * @autor Antigravity
 *
 * @creado 08/diciembre/2026
 *
 * @descripción Prueba el flujo completo entre organizador, proveedor (servicios, chat, entrega, pago previo y QR) y dueño de salón.
 */

use App\Enums\UserRole;
use App\Models\Event;
use App\Models\EventProviderBooking;
use App\Models\Plan;
use App\Models\Provider;
use App\Models\ProviderService;
use App\Models\User;
use App\Models\Venue;
use App\Services\TableDistributionService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * @return array{organizer: User, providerUser: User, provider: Provider, service: ProviderService, venueUser: User, venue: Venue, event: Event}
 */
function setupProviderVenueScenario(string $eventDate = '2026-12-20'): array
{
    $plan = Plan::fromCatalog('advanced');

    $organizer = User::factory()->create([
        'plan_id' => $plan->id,
        'role' => UserRole::Organizer,
    ]);

    $providerUser = User::factory()->create([
        'plan_id' => Plan::free()->id,
        'role' => UserRole::Provider,
        'password' => 'Secret-12345',
    ]);
    $provider = Provider::query()->create([
        'user_id' => $providerUser->id,
        'name' => 'Banquetes Imperial',
        'category' => 'Banquete',
        'price' => 10000,
        'capacity' => 200,
        'contact_info' => '722-111-2233',
        'description' => 'Banquetes de gala.',
        'is_active' => true,
    ]);
    $service = $provider->services()->create([
        'name' => 'Menú 3 tiempos',
        'category' => 'Banquete',
        'description' => 'Entrada, plato fuerte y postre.',
        'price' => 10000,
        'is_active' => true,
    ]);

    $venueUser = User::factory()->create([
        'plan_id' => Plan::free()->id,
        'role' => UserRole::VenueOwner,
        'password' => 'Secret-12345',
    ]);
    $venue = Venue::query()->create([
        'user_id' => $venueUser->id,
        'name' => 'Salón Real Metepec',
        'address' => 'Av. Tecnológico 500, Metepec',
        'lat' => 19.26,
        'lng' => -99.60,
        'capacity' => 150,
        'layout_preset' => 'two_floors',
        'min_price' => 15000,
        'max_price' => 15000,
    ]);

    $event = $organizer->events()->create([
        'plan_id' => $plan->id,
        'venue_id' => $venue->id,
        'name' => 'Boda Imperial',
        'category' => 'Boda',
        'event_date' => $eventDate,
        'event_time' => '19:30',
        'guest_count' => 40,
        'total_budget' => 120000,
        'public_uuid' => (string) Str::uuid(),
        'date_confirmed_at' => now(),
    ]);
    app(TableDistributionService::class)->distribute($event);

    return compact('organizer', 'providerUser', 'provider', 'service', 'venueUser', 'venue', 'event');
}

test('mobile login returns role and linked provider or venue profile', function (): void {
    $ctx = setupProviderVenueScenario();

    $this->postJson('/api/auth/login', [
        'email' => $ctx['providerUser']->email,
        'password' => 'Secret-12345',
    ])->assertOk()
        ->assertJsonPath('user.role', 'provider')
        ->assertJsonPath('user.provider.id', $ctx['provider']->id);

    $this->postJson('/api/auth/login', [
        'email' => $ctx['venueUser']->email,
        'password' => 'Secret-12345',
    ])->assertOk()
        ->assertJsonPath('user.role', 'venue_owner')
        ->assertJsonPath('user.venue.id', $ctx['venue']->id);
});

test('provider manages multiple services and prices via mobile api', function (): void {
    $ctx = setupProviderVenueScenario();

    $created = $this->actingAs($ctx['providerUser'], 'sanctum')
        ->postJson('/api/provider/services', [
            'name' => 'Barra de postres',
            'category' => 'Repostería',
            'price' => 4500,
        ])
        ->assertCreated()
        ->json('service');

    expect((float) $ctx['provider']->fresh()->price)->toBe(4500.0);

    $this->actingAs($ctx['providerUser'], 'sanctum')
        ->patchJson("/api/provider/services/{$created['id']}", ['price' => 5200])
        ->assertOk()
        ->assertJsonPath('service.price', '5200.00');

    $this->actingAs($ctx['providerUser'], 'sanctum')
        ->deleteJson("/api/provider/services/{$created['id']}")
        ->assertOk();

    // No puede borrar el último servicio restante
    $this->actingAs($ctx['providerUser'], 'sanctum')
        ->deleteJson("/api/provider/services/{$ctx['service']->id}")
        ->assertStatus(422);
});

test('completes full provider booking, chat, extra package, delivery confirmation, prior payment, venue 7-day gate, and qr scan', function (): void {
    // Hoy es 2026-12-02 (18 días antes del evento 2026-12-20)
    $this->travelTo('2026-12-02 18:00:00');
    $ctx = setupProviderVenueScenario('2026-12-20');

    // 1. Organizador solicita servicio sin pagar aún
    $bookingId = $this->actingAs($ctx['organizer'], 'sanctum')
        ->postJson("/api/events/{$ctx['event']->id}/bookings", [
            'provider_service_ids' => [$ctx['service']->id],
        ])
        ->assertCreated()
        ->assertJsonPath('bookings.0.status', EventProviderBooking::STATUS_REQUESTED)
        ->assertJsonPath('bookings.0.qr_enabled', false)
        ->json('bookings.0.id');

    // 2. Proveedor ve la tarjeta en su bandeja móvil y chatea con el organizador
    $this->actingAs($ctx['providerUser'], 'sanctum')
        ->getJson('/api/provider/bookings')
        ->assertOk()
        ->assertJsonPath('bookings.0.event.name', 'Boda Imperial')
        ->assertJsonPath('bookings.0.event.event_time', '19:30')
        ->assertJsonPath('bookings.0.qr_token', null);

    $this->actingAs($ctx['organizer'], 'sanctum')
        ->postJson("/api/events/{$ctx['event']->id}/bookings/{$bookingId}/messages", [
            'body' => 'Hola, ¿pueden entregar un día antes e incluir tornaboda?',
        ])
        ->assertCreated();

    $this->actingAs($ctx['providerUser'], 'sanctum')
        ->postJson("/api/provider/bookings/{$bookingId}/messages", [
            'body' => 'Claro, agrego tornaboda y entregamos el 19 de diciembre a las 11:00.',
        ])
        ->assertCreated();

    // 3. Proveedor agrega paquete extra cotizado por chat
    $this->actingAs($ctx['providerUser'], 'sanctum')
        ->postJson("/api/provider/bookings/{$bookingId}/items", [
            'name' => 'Tornaboda chilaquiles',
            'unit_price' => 3500,
            'quantity' => 1,
        ])
        ->assertCreated()
        ->assertJsonPath('booking.total_amount', 12500); // 9000 (con 10% dto plan avanzado) + 3500

    // 4. Rechaza entrega más de 1 semana antes del evento (ej. 2026-12-10)
    $this->actingAs($ctx['providerUser'], 'sanctum')
        ->patchJson("/api/provider/bookings/{$bookingId}/confirm", [
            'delivery_date' => '2026-12-10',
            'delivery_time' => '11:00',
        ])
        ->assertStatus(422);

    // 5. Confirma entrega válida (un día antes: 2026-12-19 a las 11:00), cumpliendo aviso >= 7 días antes
    $this->actingAs($ctx['providerUser'], 'sanctum')
        ->patchJson("/api/provider/bookings/{$bookingId}/confirm", [
            'delivery_date' => '2026-12-19',
            'delivery_time' => '11:00',
            'delivery_notes' => 'Camión refrigerado',
        ])
        ->assertOk()
        ->assertJsonPath('booking.status', EventProviderBooking::STATUS_CONFIRMED)
        ->assertJsonPath('booking.qr_enabled', false);

    // 6. Más de 7 días antes (2026-12-10), el dueño del salón aún NO puede ver entregas ni croquis 2D
    $this->travelTo('2026-12-10 18:00:00');
    $this->actingAs($ctx['venueUser'], 'sanctum')
        ->getJson("/api/venue/events/{$ctx['event']->id}")
        ->assertOk()
        ->assertJsonPath('details_available', false)
        ->assertJsonPath('deliveries', [])
        ->assertJsonPath('layout', null);

    // 7. El organizador realiza el pago al menos 1 día antes de la entrega (el 2026-12-15)
    $this->travelTo('2026-12-15 18:00:00');
    config(['services.payments.simulation' => true]);

    $payResponse = $this->actingAs($ctx['organizer'], 'sanctum')
        ->postJson("/api/events/{$ctx['event']->id}/bookings/{$bookingId}/pay")
        ->assertOk()
        ->json();

    $booking = EventProviderBooking::query()->findOrFail($bookingId);
    $simPage = $this->actingAs($ctx['organizer'])
        ->get("/simulate-payment?type=package&id={$booking->package_id}")
        ->assertOk();
    $token = session('payment_simulation_intent.token');

    $this->actingAs($ctx['organizer'])
        ->post('/simulate-payment/confirm', [
            'type' => 'package',
            'id' => $booking->package_id,
            'token' => $token,
        ])
        ->assertRedirect("/events/{$ctx['event']->id}");

    expect($payResponse['init_point'])->toContain('/simulate-payment')
        ->and($booking->fresh()->status)->toBe(EventProviderBooking::STATUS_PAID);

    // 8. Ahora al proveedor SÍ se le habilita mostrar su QR
    $qrToken = $this->actingAs($ctx['providerUser'], 'sanctum')
        ->getJson("/api/provider/bookings/{$bookingId}")
        ->assertOk()
        ->assertJsonPath('booking.qr_enabled', true)
        ->json('booking.qr_token');

    expect($qrToken)->toBeString()->not->toBeEmpty();

    // 9. Dentro de la semana previa (2026-12-15), el dueño del salón YA ve proveedores/horas y el acomodo 2D,
    // pero aún no puede escanear el QR porque la entrega es el 2026-12-19
    $this->actingAs($ctx['venueUser'], 'sanctum')
        ->getJson("/api/venue/events/{$ctx['event']->id}")
        ->assertOk()
        ->assertJsonPath('details_available', true)
        ->assertJsonPath('deliveries.0.provider_name', 'Banquetes Imperial')
        ->assertJsonPath('deliveries.0.delivery_time', '11:00')
        ->assertJsonPath('layout.is_two_floors', true);

    $this->actingAs($ctx['venueUser'], 'sanctum')
        ->postJson("/api/venue/events/{$ctx['event']->id}/scan-provider-qr", ['qr_token' => $qrToken])
        ->assertStatus(422);

    // 10. Llega el día de entrega (2026-12-19): el salón escanea el QR y valida la entrega
    $this->travelTo('2026-12-19 17:00:00');
    $this->actingAs($ctx['venueUser'], 'sanctum')
        ->postJson("/api/venue/events/{$ctx['event']->id}/scan-provider-qr", ['qr_token' => $qrToken])
        ->assertOk()
        ->assertJsonPath('delivery.status', EventProviderBooking::STATUS_DELIVERED);

    // Escaneo duplicado se rechaza
    $this->actingAs($ctx['venueUser'], 'sanctum')
        ->postJson("/api/venue/events/{$ctx['event']->id}/scan-provider-qr", ['qr_token' => $qrToken])
        ->assertStatus(422);
});

test('enforces 7-day notice deadline on advance bookings but allows immediate confirmation on same-week events', function (): void {
    // Caso A: Evento contratado con >= 7 días de anticipación (hoy 2 dic, evento 20 dic) pero el proveedor intenta avisar tarde (15 dic)
    $this->travelTo('2026-12-02 18:00:00');
    $ctx = setupProviderVenueScenario('2026-12-20');

    $bookingId = $this->actingAs($ctx['organizer'], 'sanctum')
        ->postJson("/api/events/{$ctx['event']->id}/bookings", [
            'provider_service_ids' => [$ctx['service']->id],
        ])
        ->assertCreated()
        ->json('bookings.0.id');

    $this->travelTo('2026-12-15 18:00:00');
    $this->actingAs($ctx['providerUser'], 'sanctum')
        ->patchJson("/api/provider/bookings/{$bookingId}/confirm", [
            'delivery_date' => '2026-12-19',
            'delivery_time' => '10:00',
        ])
        ->assertStatus(422);

    // Caso B: Evento creado/contratado entre semana para el fin de semana de esa misma semana (< 7 días)
    $this->travelTo('2026-12-09 18:00:00'); // Miércoles -> evento Sábado 12 dic (faltan 3 días)
    $shortCtx = setupProviderVenueScenario('2026-12-12');

    $shortBookingId = $this->actingAs($shortCtx['organizer'], 'sanctum')
        ->postJson("/api/events/{$shortCtx['event']->id}/bookings", [
            'provider_service_ids' => [$shortCtx['service']->id],
        ])
        ->assertCreated()
        ->json('bookings.0.id');

    $this->actingAs($shortCtx['providerUser'], 'sanctum')
        ->patchJson("/api/provider/bookings/{$shortBookingId}/confirm", [
            'delivery_date' => '2026-12-11',
            'delivery_time' => '09:00',
        ])
        ->assertOk()
        ->assertJsonPath('booking.status', EventProviderBooking::STATUS_CONFIRMED);

    // Y si el organizador intenta pagar el mismo día de la entrega (11 dic, aún en planeación), se bloquea con 422 por no ser >= 1 día antes
    $this->travelTo('2026-12-11 14:00:00');
    $this->actingAs($shortCtx['organizer'], 'sanctum')
        ->postJson("/api/events/{$shortCtx['event']->id}/bookings/{$shortBookingId}/pay")
        ->assertStatus(422);
});

test('renders web views for provider, venue owner, and superadmin venue owner creation', function (): void {
    $this->travelTo('2026-12-15 18:00:00');
    $ctx = setupProviderVenueScenario('2026-12-20');
    $freeVenue = Venue::query()->create([
        'name' => 'Jardín Las Palmas',
        'address' => 'Toluca',
        'lat' => 19.28,
        'lng' => -99.65,
        'capacity' => 80,
        'min_price' => 9000,
        'max_price' => 9000,
    ]);
    $admin = User::factory()->create(['role' => UserRole::SuperAdmin]);

    $this->actingAs($ctx['providerUser'])->get('/provider/profile')->assertOk();
    $this->actingAs($ctx['providerUser'])->get('/provider/bookings')->assertOk();
    $this->actingAs($ctx['venueUser'])->get('/venue/events')->assertOk();
    $this->actingAs($ctx['venueUser'])->get("/venue/events/{$ctx['event']->id}")->assertOk();

    $this->actingAs($admin)->post('/admin/users', [
        'name' => 'Dueño Las Palmas',
        'email' => 'palmas@salon.test',
        'password' => 'Secret-12345',
        'role' => 'venue_owner',
        'is_active' => true,
        'venue_id' => $freeVenue->id,
    ])->assertRedirect();

    expect($freeVenue->fresh()->user?->email)->toBe('palmas@salon.test');
});

test('provider can upload, replace, serve, and remove a brand image with catalog exposure and authorization', function (): void {
    Storage::fake('local');
    $ctx = setupProviderVenueScenario();
    $provider = $ctx['provider'];
    $makePng = fn (string $name): UploadedFile => UploadedFile::fake()->createWithContent(
        $name,
        base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg=='),
    );

    // Sin imagen cargada: el catálogo devuelve null y la ruta de imagen responde 404
    $this->get("/providers/{$provider->id}/image")->assertNotFound();
    $this->actingAs($ctx['organizer'], 'sanctum')
        ->getJson("/api/events/{$ctx['event']->id}/packages")
        ->assertOk()
        ->assertJsonPath('providers.0.id', $provider->id)
        ->assertJsonPath('providers.0.image_url', null);

    // Un organizador no puede subir imagen a la ficha de proveedor (ni por web ni por API)
    $this->actingAs($ctx['organizer'])
        ->post('/provider/profile/image', [
            'image' => $makePng('intruso.png'),
        ])
        ->assertRedirect('/events');
    $this->actingAs($ctx['organizer'], 'sanctum')
        ->postJson('/api/provider/profile/image', [
            'image' => $makePng('intruso-api.png'),
        ])
        ->assertForbidden();
    expect($provider->fresh()->image_path)->toBeNull();

    // Rechaza archivos que no son imagen válida
    $this->actingAs($ctx['providerUser'])
        ->post('/provider/profile/image', [
            'image' => UploadedFile::fake()->create('documento.pdf', 50, 'application/pdf'),
        ])
        ->assertSessionHasErrors('image');

    // El proveedor sube su imagen de marca en web
    $this->actingAs($ctx['providerUser'])
        ->post('/provider/profile/image', [
            'image' => $makePng('marca-inicial.png'),
        ])
        ->assertRedirect();

    $firstPath = $provider->fresh()->image_path;
    expect($firstPath)->not->toBeNull();
    Storage::disk('local')->assertExists($firstPath);

    // La imagen se sirve correctamente y aparece en el catálogo del organizador (ocultando image_path)
    $this->get("/providers/{$provider->id}/image")->assertOk();
    $catalogResponse = $this->actingAs($ctx['organizer'], 'sanctum')
        ->getJson("/api/events/{$ctx['event']->id}/packages")
        ->assertOk();

    $listedProvider = collect($catalogResponse->json('providers'))->firstWhere('id', $provider->id);
    expect($listedProvider)
        ->not->toHaveKey('image_path')
        ->and($listedProvider['image_url'])->toContain("/providers/{$provider->id}/image");

    // Reemplazar vía API elimina el archivo anterior del disco y conserva el nuevo
    $this->actingAs($ctx['providerUser'], 'sanctum')
        ->postJson('/api/provider/profile/image', [
            'image' => $makePng('marca-nueva.png'),
        ])
        ->assertOk();

    $secondPath = $provider->fresh()->image_path;
    expect($secondPath)->not->toBe($firstPath);
    Storage::disk('local')->assertMissing($firstPath);
    Storage::disk('local')->assertExists($secondPath);

    // Eliminar la imagen revierte a null para mostrar el icono representativo del servicio
    $this->actingAs($ctx['providerUser'])
        ->delete('/provider/profile/image')
        ->assertRedirect();

    expect($provider->fresh()->image_path)->toBeNull();
    expect($provider->fresh()->image_url)->toBeNull();
    Storage::disk('local')->assertMissing($secondPath);
    $this->get("/providers/{$provider->id}/image")->assertNotFound();
});
