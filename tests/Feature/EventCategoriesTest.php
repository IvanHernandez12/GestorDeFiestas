<?php

/**
 * @empresa Bigbitbyte
 *
 * @autor Ivan Hernandez Hinojosa
 *
 * @asistencia Claude (IA)
 *
 * @creado 14/noviembre/2026
 *
 * @modificado 08/diciembre/2026
 *
 * @descripción Comprueba el reglamento y la distribución por categorías al crear eventos.
 */

namespace Tests\Feature;

use App\Models\Event;
use App\Models\Plan;
use App\Models\User;
use App\Models\Venue;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EventCategoriesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config(['business.plans.free.max_guests' => 100]);
    }

    public function test_valid_priorities_are_saved_with_event_categories(): void
    {
        $plan = Plan::query()->create([
            'name' => 'Gratuito',
            'slug' => 'free',
            'price' => 0,
            'modules' => ['guests', 'layout', 'budget', 'providers'],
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

        $response = $this->actingAs($user, 'sanctum')->postJson('/api/events', [
            'date_confirmed' => true,
            'name' => 'Evento con prioridades',
            'category' => 'Boda',
            'event_date' => '2027-05-10',
            'guest_count' => 10,
            'total_budget' => 40000,
            'venue_id' => $venue->id,
            'rules' => 'Confirmar asistencia.',
            'guest_categories' => [
                ['name' => 'Familia', 'guest_count' => 5, 'priority' => 4],
                ['name' => 'Amistades', 'guest_count' => 5, 'priority' => 2],
            ],
        ]);

        $response->assertCreated()
            ->assertJsonPath('rules', 'Confirmar asistencia.')
            ->assertJsonPath('guest_categories.0.priority', 4)
            ->assertJsonPath('guest_categories.1.priority', 2);

        $eventId = $response->json('id');
        $this->assertDatabaseHas('events', ['id' => $eventId, 'venue_id' => $venue->id]);
        $this->assertDatabaseHas('event_spaces', [
            'event_id' => $eventId,
            'name' => 'ESCENARIO',
            'type' => 'main_stage',
            'width' => 300,
            'height' => 54,
        ]);
        $this->assertDatabaseHas('guest_categories', [
            'event_id' => $eventId,
            'name' => 'Familia',
            'guest_count' => 5,
            'priority' => 4,
        ]);
        $this->assertDatabaseHas('guest_categories', [
            'event_id' => $eventId,
            'name' => 'Amistades',
            'guest_count' => 5,
            'priority' => 2,
        ]);
    }

    public function test_valid_payload_saves_rules_categories_and_distributed_tables(): void
    {
        $plan = Plan::query()->create([
            'name' => 'Gratuito',
            'slug' => 'free',
            'price' => 0,
            'modules' => ['guests', 'layout', 'budget', 'providers'],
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

        $response = $this->actingAs($user, 'sanctum')->postJson('/api/events', [
            'date_confirmed' => true,
            'name' => 'Boda de Prueba',
            'category' => 'Boda',
            'event_date' => '2027-05-10',
            'guest_count' => 6,
            'total_budget' => 40000,
            'venue_id' => $venue->id,
            'rules' => 'No se admiten niños.',
            'guest_categories' => [
                ['name' => 'Categoría 1', 'guest_count' => 4],
                ['name' => 'Categoría 2', 'guest_count' => 2],
            ],
        ]);

        $response->assertCreated()
            ->assertJsonPath('rules', 'No se admiten niños.')
            ->assertJsonPath('guest_categories.0.priority', 1)
            ->assertJsonPath('guest_categories.0.guest_count', 4)
            ->assertJsonPath('guest_categories.1.priority', 2)
            ->assertJsonCount(2, 'tables');

        $eventId = $response->json('id');
        $this->assertDatabaseHas('events', [
            'id' => $eventId,
            'rules' => 'No se admiten niños.',
        ]);
        $this->assertDatabaseHas('guest_categories', [
            'event_id' => $eventId,
            'name' => 'Categoría 2',
            'guest_count' => 2,
            'priority' => 2,
        ]);
    }

    public function test_category_guest_counts_are_completed_by_a_general_category(): void
    {
        $plan = Plan::query()->create([
            'name' => 'Gratuito',
            'slug' => 'free',
            'price' => 0,
            'modules' => ['guests', 'layout', 'budget', 'providers'],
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

        $response = $this->actingAs($user, 'sanctum')
            ->postJson('/api/events', [
                'date_confirmed' => true,
                'name' => 'Boda de Prueba',
                'category' => 'Boda',
                'event_date' => '2027-05-10',
                'guest_count' => 6,
                'total_budget' => 40000,
                'venue_id' => $venue->id,
                'guest_categories' => [
                    ['name' => 'Categoría 1', 'guest_count' => 4],
                    ['name' => 'Categoría 2', 'guest_count' => 1],
                ],
            ]);

        $response->assertCreated()
            ->assertJsonPath('guest_categories.2.name', 'Categoría General')
            ->assertJsonPath('guest_categories.2.guest_count', 1)
            ->assertJsonCount(3, 'tables');

        $this->assertDatabaseCount('events', 1);
        $this->assertDatabaseHas('guest_categories', [
            'event_id' => $response->json('id'),
            'name' => 'Categoría General',
            'guest_count' => 1,
        ]);
    }

    public function test_saves_selected_category_color(): void
    {
        $user = User::factory()->create();
        $venue = Venue::query()->create([
            'name' => 'Jardín de Prueba',
            'address' => 'Toluca, Estado de México',
            'lat' => 19.2826,
            'lng' => -99.6557,
            'capacity' => 100,
            'min_price' => 7000,
            'max_price' => 25000,
        ]);

        $coloredResponse = $this->actingAs($user, 'sanctum')->postJson('/api/events', [
            'date_confirmed' => true,
            'name' => 'Evento con color',
            'category' => 'Boda',
            'event_date' => '2027-05-10',
            'guest_count' => 12,
            'total_budget' => 40000,
            'venue_id' => $venue->id,
            'guest_categories' => [
                ['name' => 'VIP', 'guest_count' => 12, 'priority' => 1, 'color' => '#10B981'],
            ],
        ]);

        $coloredResponse->assertCreated()
            ->assertJsonPath('guest_categories.0.color', '#10B981');
    }

    public function test_allows_empty_categories_list_assigning_general_category(): void
    {
        $user = User::factory()->create();
        $venue = Venue::query()->create([
            'name' => 'Jardín de Prueba',
            'address' => 'Toluca, Estado de México',
            'lat' => 19.2826,
            'lng' => -99.6557,
            'capacity' => 100,
            'min_price' => 7000,
            'max_price' => 25000,
        ]);

        $standardResponse = $this->actingAs($user, 'sanctum')->postJson('/api/events', [
            'date_confirmed' => true,
            'name' => 'Evento sin categorías personalizadas',
            'category' => 'Cumpleaños',
            'event_date' => '2027-05-15',
            'guest_count' => 15,
            'total_budget' => 30000,
            'venue_id' => $venue->id,
            'guest_categories' => [],
        ]);

        $standardResponse->assertCreated()
            ->assertJsonPath('guest_categories.0.name', 'Categoría General')
            ->assertJsonPath('guest_categories.0.guest_count', 15);
    }

    public function test_rejects_more_than_five_categories_invalid_colors_and_empty_categories(): void
    {
        $plan = Plan::query()->create([
            'name' => 'Premium',
            'slug' => 'premium',
            'price' => 699,
            'modules' => ['guests', 'layout', 'budget', 'providers'],
            'max_guests' => 1000,
            'is_free' => false,
        ]);
        $user = User::factory()->for($plan)->create();
        $venue = Venue::query()->create([
            'name' => 'Jardín Grande',
            'address' => 'Toluca, Estado de México',
            'lat' => 19.2826,
            'lng' => -99.6557,
            'capacity' => 200,
            'min_price' => 7000,
            'max_price' => 25000,
        ]);

        $this->actingAs($user, 'sanctum')->postJson('/api/events', [
            'date_confirmed' => true,
            'name' => 'Demasiadas categorías',
            'category' => 'Boda',
            'event_date' => '2027-05-10',
            'guest_count' => 60,
            'total_budget' => 50000,
            'venue_id' => $venue->id,
            'guest_categories' => [
                ['name' => 'Cat 1', 'guest_count' => 10, 'priority' => 1],
                ['name' => 'Cat 2', 'guest_count' => 10, 'priority' => 2],
                ['name' => 'Cat 3', 'guest_count' => 10, 'priority' => 3],
                ['name' => 'Cat 4', 'guest_count' => 10, 'priority' => 4],
                ['name' => 'Cat 5', 'guest_count' => 10, 'priority' => 5],
                ['name' => 'Cat 6', 'guest_count' => 10, 'priority' => 6],
            ],
        ])->assertUnprocessable()
            ->assertJsonValidationErrors('guest_categories');

        $this->actingAs($user, 'sanctum')->postJson('/api/events', [
            'date_confirmed' => true,
            'name' => 'Color inválido',
            'category' => 'Boda',
            'event_date' => '2027-05-10',
            'guest_count' => 10,
            'total_budget' => 50000,
            'venue_id' => $venue->id,
            'guest_categories' => [
                ['name' => 'Cat 1', 'guest_count' => 10, 'color' => '#000000'],
            ],
        ])->assertUnprocessable()
            ->assertJsonValidationErrors('guest_categories.0.color');

        $this->actingAs($user, 'sanctum')->postJson('/api/events', [
            'date_confirmed' => true,
            'name' => 'Categoría vacía',
            'category' => 'Boda',
            'event_date' => '2027-05-10',
            'guest_count' => 10,
            'total_budget' => 50000,
            'venue_id' => $venue->id,
            'guest_categories' => [
                ['name' => 'Cat 1', 'guest_count' => 0],
            ],
        ])->assertUnprocessable()
            ->assertJsonValidationErrors('guest_categories.0.guest_count');

        $this->actingAs($user, 'sanctum')->postJson('/api/events', [
            'date_confirmed' => true,
            'name' => 'Nombres repetidos',
            'category' => 'Boda',
            'event_date' => '2027-05-10',
            'guest_count' => 10,
            'total_budget' => 50000,
            'venue_id' => $venue->id,
            'guest_categories' => [
                ['name' => 'Familia', 'guest_count' => 5, 'priority' => 1],
                ['name' => 'familia', 'guest_count' => 5, 'priority' => 2],
            ],
        ])->assertUnprocessable()
            ->assertJsonValidationErrors('guest_categories.1.name');

        $this->actingAs($user, 'sanctum')->postJson('/api/events', [
            'date_confirmed' => true,
            'name' => 'Colores repetidos',
            'category' => 'Boda',
            'event_date' => '2027-05-10',
            'guest_count' => 10,
            'total_budget' => 50000,
            'venue_id' => $venue->id,
            'guest_categories' => [
                ['name' => 'Familia', 'guest_count' => 5, 'priority' => 1, 'color' => '#3B82F6'],
                ['name' => 'Amigos', 'guest_count' => 5, 'priority' => 2, 'color' => '#3B82F6'],
            ],
        ])->assertUnprocessable()
            ->assertJsonValidationErrors('guest_categories.1.color');

        $this->actingAs($user, 'sanctum')->postJson('/api/events', [
            'date_confirmed' => true,
            'name' => 'Nombre reservado con espacios',
            'category' => 'Boda',
            'event_date' => '2027-05-10',
            'guest_count' => 10,
            'total_budget' => 50000,
            'venue_id' => $venue->id,
            'guest_categories' => [
                ['name' => '  Categoria   general ', 'guest_count' => 5, 'priority' => 1],
            ],
        ])->assertUnprocessable()
            ->assertJsonValidationErrors('guest_categories.0.name');
    }

    public function test_assigns_non_repeating_fallback_colors_when_partially_omitted(): void
    {
        $user = User::factory()->create();
        $venue = Venue::query()->create([
            'name' => 'Jardín de Prueba',
            'address' => 'Toluca, Estado de México',
            'lat' => 19.2826,
            'lng' => -99.6557,
            'capacity' => 100,
            'min_price' => 7000,
            'max_price' => 25000,
        ]);

        $response = $this->actingAs($user, 'sanctum')->postJson('/api/events', [
            'date_confirmed' => true,
            'name' => 'Evento colores únicos',
            'category' => 'Boda',
            'event_date' => '2027-05-10',
            'guest_count' => 10,
            'total_budget' => 40000,
            'venue_id' => $venue->id,
            'guest_categories' => [
                ['name' => 'Familia', 'guest_count' => 5, 'priority' => 1, 'color' => '#8B5CF6'],
                ['name' => 'Amigos', 'guest_count' => 5, 'priority' => 2],
            ],
        ]);

        $response->assertCreated();
        $colors = array_column($response->json('guest_categories'), 'color');
        expect($colors)->toHaveCount(2);
        expect(array_unique($colors))->toHaveCount(2);
    }

    public function test_event_show_page_includes_guest_categories_and_event_spaces(): void
    {
        $user = User::factory()->create();
        $venue = Venue::query()->create([
            'name' => 'Jardín de Prueba',
            'address' => 'Toluca, Estado de México',
            'lat' => 19.2826,
            'lng' => -99.6557,
            'capacity' => 100,
            'min_price' => 7000,
            'max_price' => 25000,
        ]);

        $createResponse = $this->actingAs($user, 'sanctum')->postJson('/api/events', [
            'date_confirmed' => true,
            'name' => 'Evento con Categoría General',
            'category' => 'Boda',
            'event_date' => '2027-05-10',
            'guest_count' => 20,
            'total_budget' => 40000,
            'venue_id' => $venue->id,
            'guest_categories' => [],
        ])->assertCreated();

        $eventId = $createResponse->json('id');
        Event::query()->findOrFail($eventId)->update(['plan_id' => Plan::fromCatalog('basic')->id]);

        $this->actingAs($user)
            ->get("/events/{$eventId}")
            ->assertOk()
            ->assertSee('Categor\u00eda General', false)
            ->assertSee('guest_categories')
            ->assertSee('event_spaces');
    }
}
