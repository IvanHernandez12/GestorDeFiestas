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
 * @descripción Sirve las páginas públicas de presentación, demostración, ayuda, novedades y los archivos para buscadores.
 */

namespace App\Http\Controllers;

use Illuminate\Http\Response as HttpResponse;
use Inertia\Inertia;
use Inertia\Response;

class LandingController extends Controller
{
    /**
     * Página de presentación con el catálogo de planes y el contenido configurable.
     */
    public function index(): Response
    {
        $plans = collect(config('business.plans'))->map(fn (array $plan, string $slug): array => [
            'slug' => $slug,
            ...collect($plan)->only('name', 'price', 'max_guests', 'max_events', 'modules', 'features')->all(),
        ])->values();

        return $this->page('Landing', 'Gestor de eventos: invitados con QR, plano 2D del salón, presupuesto y proveedores en un solo lugar.', [
            'plans' => $plans,
            'cases' => collect(config('legal.cases'))->where('consent', true)->values(),
            'eventTypes' => config('landing.event_types'),
            'team' => config('landing.team'),
            'videoUrl' => config('landing.video_url'),
            'whatsapp' => preg_replace('/\D/', '', (string) config('landing.whatsapp')) ?: null,
            'paymentSimulation' => (bool) config('services.payment.simulation'),
        ], [
            '@context' => 'https://schema.org',
            '@type' => 'SoftwareApplication',
            'name' => 'Gestor de eventos Bigbitbyte',
            'applicationCategory' => 'BusinessApplication',
            'operatingSystem' => 'Web',
            'offers' => $plans->map(fn (array $plan): array => [
                '@type' => 'Offer',
                'name' => $plan['name'],
                'price' => $plan['price'],
                'priceCurrency' => 'MXN',
            ])->all(),
        ]);
    }

    /**
     * Demostración interactiva con datos ficticios que no se guardan.
     */
    public function demo(): Response
    {
        return $this->page('Public/Demo', 'Prueba el gestor de eventos con datos ficticios, sin crear una cuenta.');
    }

    /**
     * Centro de ayuda con la guía de uso.
     */
    public function help(): Response
    {
        return $this->page('Public/Help', 'Guía de inicio y respuestas sobre el Gestor de eventos Bigbitbyte.', [
            'topics' => config('landing.help'),
        ]);
    }

    /**
     * Historial público de cambios del sistema.
     */
    public function news(): Response
    {
        return $this->page('Public/News', 'Novedades y mejoras del Gestor de eventos Bigbitbyte.', [
            'releases' => config('landing.news'),
        ]);
    }

    /**
     * Mapa del sitio. Los documentos legales se incluyen solo cuando están vigentes.
     */
    public function sitemap(): HttpResponse
    {
        $paths = ['/', '/demo', '/ayuda', '/novedades'];

        if (LegalController::isPublished()) {
            $paths = [...$paths, ...array_map(fn (string $slug): string => "/{$slug}", array_keys(config('legal.documents')))];
        }

        $urls = implode('', array_map(fn (string $path): string => '<url><loc>'.e(url($path)).'</loc></url>', $paths));

        return response('<?xml version="1.0" encoding="UTF-8"?><urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">'.$urls.'</urlset>')
            ->header('Content-Type', 'application/xml; charset=UTF-8');
    }

    /**
     * Indicaciones para los buscadores.
     */
    public function robots(): HttpResponse
    {
        $lines = ['User-agent: *', 'Disallow: /admin', 'Disallow: /invitacion', 'Sitemap: '.url('/sitemap.xml')];

        return response(implode("\n", $lines)."\n")->header('Content-Type', 'text/plain; charset=UTF-8');
    }

    /**
     * Renderiza una página pública con sus datos para buscadores y redes sociales.
     *
     * @param  array<string, mixed>  $props
     * @param  array<string, mixed>|null  $structuredData
     */
    private function page(string $component, string $description, array $props = [], ?array $structuredData = null): Response
    {
        return Inertia::render($component, $props)->withViewData(['meta' => [
            'description' => $description,
            'url' => url()->current(),
            'image' => asset('images/landing/compartir.jpg'),
            'structuredData' => $structuredData,
        ]]);
    }
}
