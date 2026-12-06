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
 * @descripción Comprueba las páginas públicas, los archivos para buscadores y el formulario de contacto.
 */

use App\Models\ContactMessage;
use App\Models\User;
use Inertia\Testing\AssertableInertia;

test('guests can open the public pages with a search description', function (string $path, string $component): void {
    $this->get($path)
        ->assertOk()
        ->assertSee('<meta name="description"', false)
        ->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page->component($component));
})->with([
    ['/', 'Landing'],
    ['/demo', 'Public/Demo'],
    ['/ayuda', 'Public/Help'],
    ['/novedades', 'Public/News'],
]);

test('the landing receives the plan limits and hides contact channels without data', function (): void {
    config(['landing.video_url' => null, 'landing.whatsapp' => null]);

    $this->get('/')
        ->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page
            ->where('plans.1.max_events', 3)
            ->where('plans.1.modules', ['guests', 'layout', 'budget', 'providers'])
            ->where('videoUrl', null)
            ->where('whatsapp', null));
});

test('the whatsapp number is reduced to digits', function (): void {
    config(['landing.whatsapp' => '+52 (55) 1234-5678']);

    $this->get('/')->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page->where('whatsapp', '525512345678'));
});

test('the sitemap lists legal documents only once they are published', function (bool $approved): void {
    config(['legal.responsible' => 'Equipo', 'legal.address' => 'Calle 1', 'legal.email' => 'datos@example.test', 'legal.approved' => $approved]);

    $response = $this->get('/sitemap.xml')->assertOk()->assertSee(url('/demo'), false);

    $approved ? $response->assertSee(url('/privacidad'), false) : $response->assertDontSee(url('/privacidad'), false);
})->with([true, false]);

test('robots points to the sitemap and excludes private paths', function (): void {
    $this->get('/robots.txt')
        ->assertOk()
        ->assertSee('Disallow: /invitacion')
        ->assertSee('Sitemap: '.url('/sitemap.xml'));
});

test('a visitor can send a contact message', function (): void {
    $this->from('/')
        ->post('/contacto', ['name' => 'Ana', 'email' => 'ana@example.test', 'message' => 'Quiero información del plan'])
        ->assertRedirect('/')
        ->assertSessionHasNoErrors();

    $this->assertDatabaseHas('contact_messages', ['email' => 'ana@example.test', 'attended_at' => null]);
});

test('invalid contact data is rejected', function (string $field, string $value): void {
    $this->post('/contacto', ['name' => 'Ana', 'email' => 'ana@example.test', 'message' => 'Quiero información del plan', $field => $value])
        ->assertSessionHasErrors($field);

    $this->assertDatabaseCount('contact_messages', 0);
})->with([
    'empty name' => ['name', ''],
    'bad email' => ['email', 'no-es-correo'],
    'short message' => ['message', 'hola'],
    'long message' => ['message', str_repeat('a', 2001)],
]);

test('messages filled in by robots are discarded', function (): void {
    $this->post('/contacto', ['name' => 'Bot', 'email' => 'bot@example.test', 'message' => 'Publicidad no deseada', 'website' => 'http://spam.test'])
        ->assertSessionHasNoErrors();

    $this->assertDatabaseCount('contact_messages', 0);
});

test('the contact form limits repeated submissions', function (): void {
    foreach (range(1, 3) as $attempt) {
        $this->post('/contacto', []);
    }

    $this->post('/contacto', [])->assertTooManyRequests();
});

test('only the superadmin manages contact messages', function (): void {
    $message = ContactMessage::factory()->create();

    $this->get('/admin/messages')->assertRedirect('/login');
    $this->actingAs(User::factory()->create())->get('/admin/messages')->assertRedirect('/events');
    $this->actingAs(User::factory()->create())->delete("/admin/messages/{$message->id}")->assertRedirect('/events');

    $this->assertModelExists($message);
});

test('the superadmin can attend and delete a message', function (): void {
    $this->actingAs(User::factory()->superAdmin()->create());
    $message = ContactMessage::factory()->create();

    $this->get('/admin/messages')
        ->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page->component('Admin/Messages')->where('pending', 1)->has('messages.data', 1));

    $this->patch("/admin/messages/{$message->id}")->assertRedirect();
    expect($message->refresh()->attended_at)->not->toBeNull();

    $this->delete("/admin/messages/{$message->id}")->assertRedirect();
    $this->assertModelMissing($message);
});
