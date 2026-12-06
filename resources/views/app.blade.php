<?php

/**
 * @empresa Bigbitbyte
 * @autor Ivan Hernandez Hinojosa
 * @creado 13/noviembre/2026
 * @modificado 05/diciembre/2026
 * @descripción Plantilla raíz para montar la aplicación Inertia con Vue.
 */

?>
<!DOCTYPE html>
<html lang="es" class="scroll-smooth" inertia>
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">
        <link rel="icon" href="{{ asset('favicon.ico') }}" sizes="48x48">
        <link rel="icon" type="image/png" href="{{ asset('images/favicon-192.png') }}" sizes="192x192">
        <link rel="apple-touch-icon" href="{{ asset('images/apple-touch-icon.png') }}">
        <title inertia>{{ config('app.name', 'Bigbitbyte') }}</title>
        @fonts
        @vite(['resources/css/app.css', 'resources/js/app.js'])
        <x-inertia::head />
    </head>
    <body class="font-sans antialiased">
        <x-inertia::app />
    </body>
</html>
