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
 * @descripción Comprueba los documentos legales públicos y los casos de éxito autorizados.
 */

use Inertia\Testing\AssertableInertia;

test('guests can read each legal document', function (string $slug, string $title): void {
    $this->get("/{$slug}")
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page
            ->component('Public/LegalDocument')
            ->where('document.title', $title));
})->with([
    ['privacidad', 'Aviso de privacidad'],
    ['terminos', 'Términos de servicio'],
    ['nivel-de-servicio', 'Nivel de servicio'],
    ['seguridad', 'Seguridad de la información'],
]);

test('a document stays a draft until the data is complete and approved', function (?string $address, bool $approved, bool $isDraft): void {
    config(['legal.responsible' => 'Equipo de prueba', 'legal.address' => $address, 'legal.email' => 'datos@example.test', 'legal.approved' => $approved]);

    $this->get('/privacidad')
        ->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page
            ->where('isDraft', $isDraft)
            ->where('document.sections.0.paragraphs.0', fn (string $text): bool => str_contains($text, $address ?? '[por definir]') && str_contains($text, 'datos@example.test')));
})->with([
    'missing address' => [null, true, true],
    'not approved' => ['Calle de prueba 1', false, true],
    'complete and approved' => ['Calle de prueba 1', true, false],
]);

test('only success cases with consent are published', function (): void {
    config(['legal.cases' => [
        ['name' => 'Autorizado', 'event' => 'Boda', 'quote' => 'Bien', 'result' => 'A tiempo', 'consent' => true],
        ['name' => 'Sin permiso', 'event' => 'Boda', 'quote' => 'Bien', 'result' => 'A tiempo', 'consent' => false],
    ]]);

    $this->get('/')
        ->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page
            ->has('cases', 1)
            ->where('cases.0.name', 'Autorizado'));
});
