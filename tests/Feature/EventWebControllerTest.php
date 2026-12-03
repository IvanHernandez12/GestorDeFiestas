<?php

namespace Tests\Feature;

use App\Models\Plan;
use App\Models\User;
use App\Models\Venue;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class EventWebControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_created_custom_guest_categories_are_available_on_the_inertia_event_page(): void
    {
        $plan = Plan::query()->create([
            'name' => 'Gratuito',
            'slug' => 'free',
            'price' => 0,
            'max_events' => 1,
            'max_guests' => 50,
            'is_free' => true,
        ]);
        $user = User::factory()->for($plan)->create();
        $venue = Venue::query()->create([
            'name' => 'Jardín de Prueba',
            'address' => 'Toluca, Estado de México',
            'lat' => 19.2826,
            'lng' => -99.6557,
            'capacity' => 100,
            'min_price' => 7000,
            'max_price' => 25000,
        ]);

        $creationResponse = $this->actingAs($user, 'sanctum')->postJson('/api/events', [
            'name' => 'Evento de prueba de categorías',
            'category' => 'Boda',
            'event_date' => '2027-05-10',
            'guest_count' => 10,
            'total_budget' => 40000,
            'venue_id' => $venue->id,
            'guest_categories' => [
                ['name' => 'Familia', 'guest_count' => 6],
                ['name' => 'Amigos', 'guest_count' => 4],
            ],
        ]);

        $creationResponse->assertCreated()
            ->assertJsonPath('guest_categories.0.name', 'Familia')
            ->assertJsonPath('guest_categories.1.name', 'Amigos');

        $eventId = $creationResponse->json('id');

        $this->actingAs($user)->get("/events/{$eventId}")
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Events/Show')
                ->has('event.guest_categories', 2)
                ->where('event.guest_categories.0.name', 'Familia')
                ->where('event.guest_categories.1.name', 'Amigos'));
    }
}
