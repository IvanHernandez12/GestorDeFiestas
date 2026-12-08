<?php

/**
 * @empresa Bigbitbyte
 *
 * @autor Carlos González Laines
 *
 * @creado 02/diciembre/2026
 *
 * @modificado 08/diciembre/2026
 *
 * @descripción Verifica las etapas del evento, los permisos por plan y la subida de plan.
 */

use App\Enums\EventPhase;
use App\Models\Event;
use App\Models\Guest;
use App\Models\Package;
use App\Models\Plan;
use App\Models\User;
use App\Models\Venue;
use App\Services\BudgetService;
use App\Services\EventLifecycle;
use App\Services\PlanUpgradeService;
use App\Services\TableDistributionService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

function lifecycleEvent(User $user, string $planSlug, string $date = '2027-03-10', int $guests = 10): Event
{
    $event = $user->events()->create([
        'plan_id' => Plan::fromCatalog($planSlug)->id,
        'name' => 'Evento de ciclo',
        'category' => 'Boda',
        'event_date' => $date,
        'guest_count' => $guests,
        'total_budget' => 100000,
        'public_uuid' => (string) Str::uuid(),
        'date_confirmed_at' => now(),
    ]);
    app(TableDistributionService::class)->distribute($event);

    return $event->fresh();
}

function lifecycleVenue(int $capacity): Venue
{
    return Venue::query()->create([
        'name' => "Salón {$capacity}",
        'address' => 'Toluca',
        'lat' => 19.29,
        'lng' => -99.65,
        'capacity' => $capacity,
        'min_price' => 1000,
        'max_price' => 2000,
    ]);
}

function lifecycleGuest(Event $event, string $name = 'Ana'): Guest
{
    return $event->guests()->create([
        'name' => $name,
        'category_id' => $event->guestCategories()->firstOrFail()->id,
        'qr_token' => (string) Str::uuid(),
    ]);
}

test('assigns the phase from the days elapsed since the event date', function (string $date, EventPhase $phase): void {
    $event = lifecycleEvent(User::factory()->create(), 'free', $date);

    expect(app(EventLifecycle::class)->phaseFor($event))->toBe($phase);
})->with([
    'day -1' => ['2026-12-03', EventPhase::Planning],
    'day 0' => ['2026-12-02', EventPhase::EventDay],
    'day +1' => ['2026-12-01', EventPhase::Summary],
    'day +2' => ['2026-11-30', EventPhase::Past],
    'day +16' => ['2026-11-16', EventPhase::Past],
    'day +17' => ['2026-11-15', EventPhase::Expired],
]);

test('changes the day at midnight of the business timezone', function (string $utcNow, EventPhase $phase): void {
    $event = lifecycleEvent(User::factory()->create(), 'free', '2026-12-10');
    $this->travelTo($utcNow);

    expect(app(EventLifecycle::class)->phaseFor($event))->toBe($phase);
})->with([
    '23:59 in Mexico City' => ['2026-12-10 05:59:00', EventPhase::Planning],
    '00:00 in Mexico City' => ['2026-12-10 06:00:00', EventPhase::EventDay],
]);

test('never lets a confirmed date change', function (): void {
    $event = lifecycleEvent(User::factory()->create(), 'free');

    expect(fn () => $event->update(['event_date' => '2027-04-01']))->toThrow(LogicException::class);
});

test('offers no way to delete an event', function (): void {
    $user = User::factory()->create();
    $event = lifecycleEvent($user, 'free');

    $this->actingAs($user)->delete("/events/{$event->id}")->assertMethodNotAllowed();
    $this->assertModelExists($event);
});

test('forbids layout changes on the free plan and on the event day', function (string $planSlug, string $date): void {
    $user = User::factory()->create();
    $event = lifecycleEvent($user, $planSlug, $date);

    $this->actingAs($user)->postJson("/events/{$event->id}/tables", [])->assertForbidden();
})->with([
    'free plan' => ['free', '2027-03-10'],
    'event day' => ['basic', '2026-12-02'],
]);

test('is read only for guests on the event day but accepts attendance', function (): void {
    $user = User::factory()->create();
    $event = lifecycleEvent($user, 'basic', '2026-12-02');
    $guest = lifecycleGuest($event);

    $this->actingAs($user, 'sanctum')
        ->postJson("/api/events/{$event->id}/guests", ['name' => 'Luis', 'category_id' => $guest->category_id])
        ->assertForbidden();
    $this->actingAs($user, 'sanctum')
        ->patchJson("/api/events/{$event->id}/guests/{$guest->id}/attendance", ['attended' => true])
        ->assertOk();

    expect($guest->fresh()->attended_at)->not->toBeNull();
});

test('closes public confirmations from the event day', function (): void {
    $event = lifecycleEvent(User::factory()->create(), 'free', '2026-12-02');
    $guest = lifecycleGuest($event);

    $this->postJson("/api/public/categories/{$guest->category->public_uuid}/responses", ['guest_id' => $guest->id, 'status' => 'confirmed'])
        ->assertForbidden();

    expect($guest->fresh()->invitation_status)->toBe('pending');
});

test('shows past events with free plan visibility and hides expired ones', function (): void {
    $user = User::factory()->create();
    $past = lifecycleEvent($user, 'advanced', '2026-11-30');
    $expired = lifecycleEvent($user, 'advanced', '2026-11-15');

    $this->actingAs($user, 'sanctum')
        ->getJson("/api/events/{$past->id}")
        ->assertOk()
        ->assertJsonPath('phase', 'past')
        ->assertJsonPath('total_budget', null)
        ->assertJsonMissingPath('tables')
        ->assertJsonPath('permissions.viewPhotos', true);
    $this->actingAs($user, 'sanctum')->getJson("/api/events/{$expired->id}")->assertNotFound();
});

test('upgrading raises the plan limit without changing guests, tables or seats', function (): void {
    $user = User::factory()->create();
    $event = lifecycleEvent($user, 'free');
    $guest = lifecycleGuest($event);
    $table = $event->tables()->firstOrFail();
    $guest->update(['table_id' => $table->id, 'seat_number' => 1]);

    app(PlanUpgradeService::class)->upgrade($user, $event, Plan::fromCatalog('basic'));

    expect($event->fresh()->guest_count)->toBe(10)
        ->and($event->fresh()->effectivePlan()->max_guests)->toBe(50)
        ->and((int) $event->tables()->sum('capacity'))->toBe(10)
        ->and($guest->fresh()->only('table_id', 'seat_number'))->toBe(['table_id' => $table->id, 'seat_number' => 1]);
});

test('never lets the guest total exceed the venue capacity', function (): void {
    $user = User::factory()->create();
    $event = lifecycleEvent($user, 'intermediate', guests: 100);
    $event->update(['venue_id' => lifecycleVenue(120)->id]);

    app(PlanUpgradeService::class)->upgrade($user, $event, Plan::fromCatalog('advanced'));

    expect((int) $event->tables()->sum('capacity'))->toBe(100);
    $this->actingAs($user)
        ->patchJson("/events/{$event->id}", ['guest_count' => 250])
        ->assertJsonValidationErrors('guest_count');
    $this->actingAs($user)
        ->patchJson("/events/{$event->id}", ['guest_count' => 120])
        ->assertOk();
    $this->actingAs($user)
        ->patchJson("/events/{$event->id}", ['venue_id' => lifecycleVenue(30)->id])
        ->assertJsonValidationErrors('venue_id');

    expect($event->fresh()->guest_count)->toBe(120)
        ->and((int) $event->tables()->sum('capacity'))->toBe(120);
});

test('blocks seats beyond the venue capacity and allows removing tables', function (): void {
    $user = User::factory()->create();
    $event = lifecycleEvent($user, 'basic', guests: 16);
    $event->update(['venue_id' => lifecycleVenue(16)->id]);
    $table = $event->tables()->firstOrFail();

    $this->actingAs($user)
        ->postJson("/events/{$event->id}/tables", ['capacity' => 8])
        ->assertJsonValidationErrors('capacity');
    $this->actingAs($user)
        ->deleteJson("/events/{$event->id}/tables/{$table->id}")
        ->assertOk();
    $this->actingAs($user)
        ->postJson("/events/{$event->id}/tables", ['capacity' => 8])
        ->assertCreated();

    expect((int) $event->tables()->sum('capacity'))->toBe(16);
});

test('charges only the difference between plans', function (): void {
    $user = User::factory()->create();
    $event = lifecycleEvent($user, 'basic', guests: 50);

    $purchase = app(PlanUpgradeService::class)->upgrade($user, $event, Plan::fromCatalog('intermediate'));

    expect((float) $purchase->amount)->toBe(150.0);
});

test('updates an event in planning but never its date', function (): void {
    $user = User::factory()->create();
    $event = lifecycleEvent($user, 'basic', guests: 20);

    $this->actingAs($user)
        ->patchJson("/events/{$event->id}", ['name' => 'Nombre nuevo', 'guest_count' => 30])
        ->assertOk();
    $this->actingAs($user)
        ->patchJson("/events/{$event->id}", ['event_date' => '2027-04-01'])
        ->assertJsonValidationErrors('event_date');
    $this->actingAs($user)
        ->patchJson("/events/{$event->id}", ['guest_count' => 51])
        ->assertJsonValidationErrors('guest_count');

    expect($event->fresh()->only('name', 'guest_count'))->toBe(['name' => 'Nombre nuevo', 'guest_count' => 30]);
});

test('suggests catalog packages only and applies the plan discount', function (): void {
    $user = User::factory()->create();
    $event = lifecycleEvent($user, 'intermediate');
    $other = lifecycleEvent(User::factory()->create(), 'basic');
    $catalog = Package::query()->create(['category' => 'Boda', 'name' => 'Catálogo', 'estimated_price' => 1000]);
    $other->packages()->create(['category' => 'Boda', 'name' => 'Contratado por otro', 'estimated_price' => 500]);

    $packages = app(BudgetService::class)->suggestPackage($event);

    expect($packages->pluck('id')->all())->toBe([$catalog->id])
        ->and((float) $packages->first()->estimated_price)->toBe(900.0);
});

test('seats unassigned guests with the assistant only on the advanced plan', function (): void {
    $user = User::factory()->create();
    $event = lifecycleEvent($user, 'advanced');
    $guest = lifecycleGuest($event);

    $this->actingAs($user, 'sanctum')
        ->postJson("/api/events/{$event->id}/seating-assistant")
        ->assertOk()
        ->assertJson(['assigned' => 1, 'unassigned' => 0]);

    expect($guest->fresh()->seat_number)->toBe(1);
});

test('exports the attendance report without executable spreadsheet cells', function (): void {
    $user = User::factory()->create();
    $event = lifecycleEvent($user, 'intermediate');
    lifecycleGuest($event, '=1+1');

    $content = $this->actingAs($user)->get("/events/{$event->id}/report.csv")->assertOk()->streamedContent();

    expect($content)->toContain("'=1+1");
});

test('accepts guest photos on the event day for plans with an album', function (): void {
    Storage::fake('local');
    $event = lifecycleEvent(User::factory()->create(), 'advanced', '2026-12-02');
    $guest = lifecycleGuest($event);
    $guest->update(['attended_at' => now()]);
    $png = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==');

    $this->post("/api/public/guest/{$guest->qr_token}/photos", ['photo' => UploadedFile::fake()->createWithContent('fiesta.png', $png)])
        ->assertCreated();

    Storage::disk('local')->assertExists($event->photos()->firstOrFail()->getAttribute('path'));
});

test('hides another users album', function (): void {
    $event = lifecycleEvent(User::factory()->create(), 'advanced');

    $this->actingAs(User::factory()->create(), 'sanctum')->getJson("/api/events/{$event->id}/photos")->assertNotFound();
});

test('serves album photos without letting the browser sniff another type', function (): void {
    Storage::fake('local');
    $user = User::factory()->create();
    $event = lifecycleEvent($user, 'advanced');
    Storage::disk('local')->put('event-photos/fiesta.png', 'png');
    $photo = $event->photos()->create(['path' => 'event-photos/fiesta.png', 'original_name' => 'fiesta.png', 'size' => 3]);

    $this->actingAs($user)->get("/events/{$event->id}/photos/{$photo->id}")
        ->assertOk()
        ->assertHeader('X-Content-Type-Options', 'nosniff');
});
