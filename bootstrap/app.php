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
 * @descripción Configura el arranque, las rutas y los alias de middleware.
 */

use App\Http\Middleware\CheckPlanLimits;
use App\Http\Middleware\EnsureUserRole;
use App\Http\Middleware\HandleInertiaRequests;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->statefulApi();
        $middleware->web(append: [
            HandleInertiaRequests::class,
        ]);
        $middleware->alias([
            'check.plan.limits' => CheckPlanLimits::class,
            'role' => EnsureUserRole::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // Los mensajes del framework para estos casos llegan en inglés.
        $messages = [
            404 => 'No encontramos lo que buscas.',
            419 => 'Tu sesión expiró. Recarga la página e inténtalo de nuevo.',
            429 => 'Demasiados intentos. Espera un minuto e inténtalo de nuevo.',
        ];

        $exceptions->render(function (HttpExceptionInterface $exception, Request $request) use ($messages) {
            $message = $messages[$exception->getStatusCode()] ?? null;

            if ($message === null) {
                return null;
            }

            if ($request->is('api/*') || ($request->expectsJson() && ! $request->header('X-Inertia'))) {
                return response()->json(['message' => $message], $exception->getStatusCode(), $exception->getHeaders());
            }

            // En un formulario de Inertia el aviso se muestra junto a los campos en lugar de una página de error.
            if ($request->header('X-Inertia') && $exception->getStatusCode() !== 404) {
                return back(303)->withErrors(['email' => $message, 'subscribe' => $message]);
            }

            return null;
        });

        $exceptions->render(function (AuthenticationException $exception, Request $request) {
            return $request->is('api/*')
                ? response()->json(['message' => 'Tu sesión no está activa. Inicia sesión de nuevo.'], 401)
                : null;
        });

        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
