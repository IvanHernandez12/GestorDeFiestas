<?php

/**
 * @empresa Bigbitbyte
 *
 * @autor Ivan Hernandez Hinojosa
 *
 * @creado 06/diciembre/2026
 *
 * @descripción Verifica reglas de check-in QR, captura de fotos, cooldown, cuotas y visibilidad del álbum.
 */

use App\Models\Guest;
use App\Models\Plan;
use App\Models\User;
use App\Services\EventPhotoStore;
use App\Services\TableDistributionService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

function photoTestPng(): UploadedFile
{
    $bytes = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==');

    return UploadedFile::fake()->createWithContent('recuerdo.png', $bytes);
}

function photoEvent(User $user, string $date, string $planSlug = 'advanced', int $guestCount = 20): array
{
    $event = $user->events()->create([
        'plan_id' => Plan::fromCatalog($planSlug)->id,
        'name' => 'Gala Bigbitbyte',
        'category' => 'Boda',
        'event_date' => $date,
        'guest_count' => $guestCount,
        'total_budget' => 120000,
        'public_uuid' => (string) Str::uuid(),
        'date_confirmed_at' => now(),
    ]);

    app(TableDistributionService::class)->distribute($event);
    $category = $event->guestCategories()->firstOrFail();

    $guest = $event->guests()->create([
        'name' => 'Carlos Invitado',
        'category_id' => $category->id,
        'qr_token' => (string) Str::uuid(),
        'status' => Guest::STATUS_CONFIRMED,
    ]);

    return [$event->fresh(), $guest->fresh()];
}

test('admin checks in guest by QR on event day and enables mobile photo upload', function (): void {
    $this->travelTo('2026-12-06 18:00:00');
    $owner = User::factory()->create();
    [$event, $guest] = photoEvent($owner, '2026-12-06');

    $this->getJson("/api/public/guest/{$guest->qr_token}")
        ->assertOk()
        ->assertJsonPath('checked_in', false)
        ->assertJsonPath('can_upload_photos', false)
        ->assertJsonPath('can_view_photos', false);

    $this->actingAs($owner, 'sanctum')
        ->postJson("/api/events/{$event->id}/check-in-qr", ['qr_token' => $guest->qr_token])
        ->assertOk()
        ->assertJsonPath('already_checked_in', false)
        ->assertJsonPath('guest.id', $guest->id);

    $this->getJson("/api/public/guest/{$guest->qr_token}")
        ->assertOk()
        ->assertJsonPath('checked_in', true)
        ->assertJsonPath('can_upload_photos', true)
        ->assertJsonPath('can_view_photos', false)
        ->assertJsonPath('photo_quota.limit_total', 200);
});

test('forbids web organizer photo uploads and un-scanned guest uploads', function (): void {
    $this->travelTo('2026-12-06 18:00:00');
    Storage::fake('local');
    $owner = User::factory()->create();
    [$event, $guest] = photoEvent($owner, '2026-12-06');

    $this->actingAs($owner, 'sanctum')
        ->postJson("/api/events/{$event->id}/photos", ['photo' => photoTestPng()])
        ->assertForbidden();

    $this->postJson("/api/public/guest/{$guest->qr_token}/photos", ['photo' => photoTestPng()])
        ->assertForbidden();
});

test('enforces cooldown and closes uploads at midnight', function (): void {
    // Freeze at 2026-12-06 18:00 Mexico City (2026-12-07 00:00 UTC)
    $this->travelTo('2026-12-07 00:00:00');
    Storage::fake('local');
    $owner = User::factory()->create();
    [$event, $guest] = photoEvent($owner, '2026-12-06');
    $guest->update(['attended_at' => now()]);

    $this->post("/api/public/guest/{$guest->qr_token}/photos", ['photo' => photoTestPng()])
        ->assertCreated();

    $this->post("/api/public/guest/{$guest->qr_token}/photos", ['photo' => photoTestPng()])
        ->assertStatus(429)
        ->assertJsonStructure(['message', 'retry_after_seconds']);

    // Advance 46 seconds past cooldown (still 2026-12-06 18:00:46 in Mexico City)
    $this->travel(46)->seconds();
    $this->post("/api/public/guest/{$guest->qr_token}/photos", ['photo' => photoTestPng()])
        ->assertCreated();

    // Advance to 00:00 Mexico City next day (2026-12-07 06:00:00 UTC -> Summary)
    $this->travelTo('2026-12-07 06:00:00');
    $this->postJson("/api/public/guest/{$guest->qr_token}/photos", ['photo' => photoTestPng()])
        ->assertForbidden();
});

test('enforces elastic per-guest limit without starving album for other guests', function (): void {
    $this->travelTo('2026-12-07 00:00:00');
    config()->set('business.photos.cooldown_seconds', 0);
    Storage::fake('local');
    $owner = User::factory()->create();
    [$event, $firstGuest] = photoEvent($owner, '2026-12-06', 'advanced', 50);
    $secondGuest = $event->guests()->create([
        'name' => 'María Segunda',
        'category_id' => $firstGuest->category_id,
        'qr_token' => (string) Str::uuid(),
        'status' => Guest::STATUS_CONFIRMED,
        'attended_at' => now(),
    ]);
    $firstGuest->update(['attended_at' => now()]);

    for ($extra = 3; $extra <= 12; $extra++) {
        $event->guests()->create([
            'name' => "Invitado {$extra}",
            'category_id' => $firstGuest->category_id,
            'qr_token' => (string) Str::uuid(),
            'status' => Guest::STATUS_CONFIRMED,
        ]);
    }

    $perGuestCap = app(EventPhotoStore::class)->perGuestLimit($event);

    for ($i = 0; $i < $perGuestCap; $i++) {
        $event->photos()->create([
            'guest_id' => $firstGuest->id,
            'path' => "event-photos/{$event->id}/seed-{$i}.png",
            'original_name' => "seed-{$i}.png",
            'size' => 120,
        ]);
    }

    $this->postJson("/api/public/guest/{$firstGuest->qr_token}/photos", ['photo' => photoTestPng()])
        ->assertJsonValidationErrors('photo');

    $this->post("/api/public/guest/{$secondGuest->qr_token}/photos", ['photo' => photoTestPng()])
        ->assertCreated();
});

test('exposes album with private metadata to admin and photo-only album to attended guests from next day', function (): void {
    $this->travelTo('2026-12-07 00:00:00'); // EventDay (Dec 6 18:00 Mexico City)
    Storage::fake('local');
    $owner = User::factory()->create();
    [$event, $attendedGuest] = photoEvent($owner, '2026-12-06');
    $absentGuest = $event->guests()->create([
        'name' => 'Pedro Ausente',
        'category_id' => $attendedGuest->category_id,
        'qr_token' => (string) Str::uuid(),
        'status' => Guest::STATUS_CONFIRMED,
    ]);
    $attendedGuest->update(['attended_at' => now()]);

    $this->post("/api/public/guest/{$attendedGuest->qr_token}/photos", ['photo' => photoTestPng()])
        ->assertCreated();

    // Hidden for both admin and guest during EventDay
    $this->actingAs($owner, 'sanctum')->getJson("/api/events/{$event->id}/photos")->assertForbidden();
    $this->getJson("/api/public/guest/{$attendedGuest->qr_token}/photos")->assertForbidden();

    // Visible from Summary (next day 00:00 Mexico City = 06:00 UTC)
    $this->travelTo('2026-12-07 06:00:00');

    $adminPhotos = $this->actingAs($owner, 'sanctum')
        ->getJson("/api/events/{$event->id}/photos")
        ->assertOk()
        ->assertJsonPath('photos.0.guest_name', 'Carlos Invitado')
        ->assertJsonStructure(['photos' => [['id', 'name', 'url', 'api_url', 'guest_name', 'category_name', 'taken_at']]])
        ->json('photos');

    $this->actingAs($owner, 'sanctum')->get($adminPhotos[0]['api_url'])->assertOk();

    $this->getJson("/api/public/guest/{$absentGuest->qr_token}/photos")->assertForbidden();

    $guestPhotos = $this->getJson("/api/public/guest/{$attendedGuest->qr_token}/photos")
        ->assertOk()
        ->assertJsonCount(1, 'photos')
        ->assertJsonMissingPath('photos.0.guest_name')
        ->assertJsonMissingPath('photos.0.category_name')
        ->assertJsonMissingPath('photos.0.taken_at')
        ->json('photos');

    $this->get($guestPhotos[0]['url'])->assertOk();
    $this->get("/api/public/guest/{$absentGuest->qr_token}/photos/{$guestPhotos[0]['id']}")->assertForbidden();
});
