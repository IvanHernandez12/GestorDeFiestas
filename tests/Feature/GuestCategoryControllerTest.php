<?php

/**
 * @empresa Bigbitbyte
 *
 * @autor Ivan Hernandez Hinojosa
 *
 * @creado 02/diciembre/2026
 *
 * @modificado 05/diciembre/2026
 *
 * @descripción Comprueba la administración de categorías de invitados.
 */

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class GuestCategoryControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_creating_a_category_returns_the_created_category_as_json(): void
    {
        $user = User::factory()->create();
        $event = $user->events()->create([
            'name' => 'Evento de prueba',
            'category' => 'Boda',
            'event_date' => '2027-05-10',
            'guest_count' => 12,
            'total_budget' => 40000,
            'public_uuid' => (string) Str::uuid(),
        ]);

        $response = $this->actingAs($user, 'sanctum')->postJson("/api/events/{$event->id}/categories", [
            'name' => 'Padrinos',
        ]);

        $response->assertCreated()
            ->assertJsonPath('name', 'Padrinos')
            ->assertJsonPath('guest_count', 12)
            ->assertJsonStructure(['id', 'event_id', 'name', 'guest_count', 'priority', 'public_uuid']);

        $this->assertDatabaseHas('guest_categories', [
            'event_id' => $event->id,
            'name' => 'Padrinos',
            'guest_count' => 12,
        ]);
    }
}
