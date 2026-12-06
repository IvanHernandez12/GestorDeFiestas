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
 * @descripción Recibe los mensajes del formulario público de contacto.
 */

namespace App\Http\Controllers;

use App\Models\ContactMessage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class ContactController extends Controller
{
    /**
     * Guarda el mensaje. El campo oculto "website" solo lo llenan los robots: se descarta sin avisar.
     */
    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'string', 'email', 'max:255'],
            'message' => ['required', 'string', 'min:10', 'max:2000'],
            'website' => ['nullable', 'string', 'max:255'],
        ], [], ['name' => 'nombre', 'email' => 'correo', 'message' => 'mensaje']);

        if (blank($data['website'] ?? null)) {
            ContactMessage::query()->create($data);
        }

        return back();
    }
}
