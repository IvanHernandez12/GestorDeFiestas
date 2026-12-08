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
    /**
     * Valor de un filtro de la dirección si es una de las opciones; si no, se ignora.
     *
     * @param  list<string>  $options
     */
    protected function queryChoice(Request $request, string $key, array $options): ?string
    {
        $value = $request->query($key);

        return is_string($value) && in_array($value, $options, true) ? $value : null;
    }

    /**
     * Texto de búsqueda de la dirección, recortado; cualquier otro tipo se ignora.
     */
    protected function searchTerm(Request $request, string $key): ?string
    {
        $value = $request->query($key);

        return is_string($value) && trim($value) !== '' ? mb_substr(trim($value), 0, 100) : null;
    }

    /**
     * Quita espacios repetidos para que «Ana  López» y «Ana López» sean el mismo nombre.
     */
    protected function cleanName(string $name): string
    {
        return trim((string) preg_replace('/\s+/u', ' ', $name));
    }

    protected function lowercaseEmail(Request $request): void
    {
        if (is_string($email = $request->input('email'))) {
            $request->merge(['email' => mb_strtolower(trim($email))]);
        }
    }
}
