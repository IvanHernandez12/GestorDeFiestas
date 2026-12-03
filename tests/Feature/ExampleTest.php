<?php

/**
 * @empresa Bigbitbyte
 *
 * @autor Ivan Hernandez Hinojosa
 *
 * @creado 13/noviembre/2026
 *
 * @modificado 29/noviembre/2026
 *
 * @descripción Verifica que la ruta raíz muestre la landing page pública para visitantes y usuarios autenticados.
 */

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_application_returns_the_landing_page_for_guests(): void
    {
        $response = $this->get('/');

        $response->assertOk()
            ->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page->component('Landing'));
    }

    public function test_the_application_returns_the_landing_page_for_authenticated_users(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->get('/');

        $response->assertOk()
            ->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page->component('Landing'));
    }
}
