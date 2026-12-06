<?php

/**
 * @empresa Bigbitbyte
 *
 * @autor Ivan Hernandez Hinojosa
 *
 * @asistencia Claude (IA)
 *
 * @creado 13/noviembre/2026
 *
 * @modificado 05/diciembre/2026
 *
 * @descripción Comparte datos globales y configura las respuestas Inertia.
 */

namespace App\Http\Middleware;

use App\Services\EventLifecycle;
use App\Services\PlanLimitService;
use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    /**
     * The root template that's loaded on the first page visit.
     *
     * @see https://inertiajs.com/server-side-setup#root-template
     *
     * @var string
     */
    protected $rootView = 'app';

    /**
     * Determines the current asset version.
     *
     * @see https://inertiajs.com/asset-versioning
     */
    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Define the props that are shared by default.
     *
     * @see https://inertiajs.com/shared-data
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        return [
            ...parent::share($request),
            'publicUrl' => rtrim((string) config('app.public_url'), '/') ?: null,
            'legal' => fn (): array => [
                'responsible' => config('legal.responsible'),
                'address' => config('legal.address'),
                'email' => config('legal.email'),
            ],
            'auth' => [
                'user' => $request->user()?->only('id', 'name', 'email', 'role'),
            ],
            'flash' => fn (): array => ['status' => $request->session()->get('status')],
            'activeEvent' => function () use ($request): ?array {
                $user = $request->user();

                return $user === null ? null : app(EventLifecycle::class)->activeEventFor($user)?->only('id', 'name');
            },
            'eventQuota' => function () use ($request): ?array {
                $user = $request->user();

                return $user === null ? null : app(PlanLimitService::class)->eventQuota($user);
            },
        ];
    }
}
