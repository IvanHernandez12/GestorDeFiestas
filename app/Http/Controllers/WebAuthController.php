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
 * @descripción Gestiona el inicio y cierre de sesión web.
 */

namespace App\Http\Controllers;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use Inertia\Response;

class WebAuthController extends Controller
{
    /**
     * Muestra el formulario de inicio de sesión.
     */
    public function create(): Response
    {
        return Inertia::render('Auth/Login');
    }

    /**
     * Muestra el formulario de registro.
     */
    public function createRegistration(): Response
    {
        return Inertia::render('Auth/Register');
    }

    /**
     * Verifica las credenciales e inicia una sesión web.
     */
    public function store(Request $request): RedirectResponse
    {
        $this->lowercaseEmail($request);

        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        if (! Auth::attempt([...$credentials, 'is_active' => true])) {
            return back()
                ->withErrors(['email' => 'Las credenciales no son válidas.'])
                ->onlyInput('email');
        }

        $request->session()->regenerate();

        $user = $request->user();
        abort_unless($user instanceof User, 401);

        if ($user->role !== UserRole::Organizer) {
            $request->session()->forget('url.intended');

            return redirect($user->role->homePath());
        }

        return redirect()->intended(route('web.events.index'));
    }

    /**
     * Cierra la sesión y regenera el token CSRF.
     */
    public function destroy(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return to_route('login');
    }
}
