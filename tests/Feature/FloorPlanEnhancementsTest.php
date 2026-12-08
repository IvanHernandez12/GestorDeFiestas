<?php

/**
 * @empresa Bigbitbyte
 *
 * @autor Ivan Hernandez Hinojosa
 *
 * @creado 07/diciembre/2026
 *
 * @descripción Verifica escenario eliminable, área propia en metros, presets por salón y pisos P1/P2.
 */

use App\Models\Event;
use App\Models\Plan;
use App\Models\User;
use App\Models\Venue;
use App\Services\FloorPlanService;
use App\Services\TableDistributionService;
use Illuminate\Support\Str;

function enhancedFloorEvent(User $user, ?Venue $venue = null, int $guests = 24): Event
{
    $event = $user->events()->create([
        'plan_id' => Plan::fromCatalog('basic')->id,
        'venue_id' => $venue?->id,
        'name' => 'Evento Plano 2D',
        'category' => 'Boda',
        'event_date' => '2027-04-15',
        'guest_count' => $guests,
        'total_budget' => 50000,
        'public_uuid' => (string) Str::uuid(),
        'date_confirmed_at' => now(),
    ]);

    app(TableDistributionService::class)->distribute($event);
    app(FloorPlanService::class)->ensureStage($event->fresh());

    return $event->fresh();
}

test('allows deleting the main stage without auto-recreating it and allows re-adding it', function (): void {
    $user = User::factory()->create();
    $event = enhancedFloorEvent($user);
    $stage = $event->eventSpaces()->where('type', 'main_stage')->firstOrFail();

    $this->actingAs($user)->deleteJson("/events/{$event->id}/spaces/{$stage->id}")->assertOk();

    expect($event->fresh()->stage_removed)->toBeTrue()
        ->and($event->eventSpaces()->where('type', 'main_stage')->exists())->toBeFalse();

    $this->actingAs($user)->get("/events/{$event->id}")->assertOk();
    expect($event->eventSpaces()->where('type', 'main_stage')->exists())->toBeFalse();

    $this->actingAs($user)->postJson("/events/{$event->id}/spaces", [
        'name' => 'Escenario principal',
        'type' => 'main_stage',
        'width' => 300,
        'height' => 54,
    ])->assertCreated();

    expect($event->fresh()->stage_removed)->toBeFalse()
        ->and($event->eventSpaces()->where('type', 'main_stage')->exists())->toBeTrue();
});

test('saves custom area dimensions and applies distinct preset when requesting a venue', function (): void {
    $user = User::factory()->create();
    $event = enhancedFloorEvent($user, null, 24);
    $venue = Venue::query()->create([
        'name' => 'Salón Dos Plazas',
        'address' => 'Toluca',
        'lat' => 19.28,
        'lng' => -99.65,
        'capacity' => 120,
        'layout_preset' => 'two_plazas',
        'min_price' => 15000,
        'max_price' => 25000,
    ]);

    $this->actingAs($user)->patchJson("/events/{$event->id}", [
        'venue_id' => null,
        'custom_width_m' => 12,
        'custom_height_m' => 15,
    ])->assertOk()
        ->assertJsonPath('custom_width_m', 12)
        ->assertJsonPath('custom_height_m', 15);

    $this->actingAs($user)->patchJson("/events/{$event->id}", [
        'venue_id' => $venue->id,
    ])->assertOk()
        ->assertJsonPath('venue_id', $venue->id)
        ->assertJsonPath('custom_width_m', null);

    expect($event->fresh()->eventSpaces()->where('name', 'ESCENARIO CENTRAL')->exists())->toBeTrue();
});

test('splits tables across two floors, isolates collisions per floor, and moves tables between P1 and P2', function (): void {
    $user = User::factory()->create();
    $venue = Venue::query()->create([
        'name' => 'Salón Dos Pisos',
        'address' => 'Metepec',
        'lat' => 19.26,
        'lng' => -99.60,
        'capacity' => 180,
        'layout_preset' => 'two_floors',
        'min_price' => 25000,
        'max_price' => 35000,
    ]);

    $event = enhancedFloorEvent($user, $venue, 32);

    expect($event->tables()->where('floor', 1)->exists())->toBeTrue()
        ->and($event->tables()->where('floor', 2)->exists())->toBeTrue();

    $p1Table = $event->tables()->where('floor', 1)->firstOrFail();

    $this->actingAs($user)->patchJson("/events/{$event->id}/tables/{$p1Table->id}", [
        'floor' => 2,
    ])->assertOk()
        ->assertJsonPath('floor', 2);

    expect($p1Table->fresh()->floor)->toBe(2)
        ->and((int) $event->tables()->sum('capacity'))->toBe(32);
});
