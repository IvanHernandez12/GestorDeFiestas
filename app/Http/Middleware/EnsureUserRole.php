<?php

/**
 * @empresa Bigbitbyte
 *
 * @autor Carlos González Laines
 *
 * @asistencia Claude (IA)
 *
 * @creado 03/diciembre/2026
 *
 * @modificado 05/diciembre/2026
 *
 * @descripción Restringe rutas por tipo de cuenta y expulsa cuentas desactivadas.
 */

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserRole
{
    public const INACTIVE_MESSAGE = 'Tu cuenta está desactivada. Contacta al administrador.';

    /**
     * Permite el paso solo a cuentas activas con alguno de los tipos indicados.
     */
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();
        abort_unless($user instanceof User, 401);

        if (! $user->is_active) {
            return $this->rejectInactive($request);
        }

        if (in_array($user->role->value, $roles, true)) {
            return $next($request);
        }

        if ($request->expectsJson() || $request->is('api/*')) {
            abort(403, 'Tu tipo de cuenta no tiene acceso a esta sección.');
        }

        return redirect($user->role->homePath());
    }

    /**
     * Cierra el acceso de una cuenta desactivada.
     */
    private function rejectInactive(Request $request): Response
    {
        if ($request->expectsJson() || $request->is('api/*')) {
            abort(403, self::INACTIVE_MESSAGE);
        }

        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')->withErrors(['email' => self::INACTIVE_MESSAGE]);
    }
}
