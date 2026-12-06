<?php

/**
 * @empresa Bigbitbyte
 *
 * @autor Ivan Hernandez Hinojosa
 *
 * @asistencia Claude (IA)
 *
 * @creado 24/noviembre/2026
 *
 * @modificado 05/diciembre/2026
 *
 * @descripción Gestiona las solicitudes atendidas por el controlador Controller.
 */

namespace App\Http\Controllers;

use Illuminate\Http\Request;

abstract class Controller
{
    /**
     * Normaliza el correo recibido para validarlo y buscarlo sin distinguir mayúsculas.
     */
    protected function lowercaseEmail(Request $request): void
    {
        if (is_string($email = $request->input('email'))) {
            $request->merge(['email' => mb_strtolower(trim($email))]);
        }
    }
}
