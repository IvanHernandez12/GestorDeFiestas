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
        @isset($meta)
            <meta name="description" content="{{ $meta['description'] }}">
            <link rel="canonical" href="{{ $meta['url'] }}">
            <meta property="og:type" content="website">
            <meta property="og:locale" content="es_MX">
            <meta property="og:site_name" content="Bigbitbyte">
            <meta property="og:title" content="Gestor de eventos Bigbitbyte">
            <meta property="og:description" content="{{ $meta['description'] }}">
            <meta property="og:url" content="{{ $meta['url'] }}">
            <meta property="og:image" content="{{ $meta['image'] }}">
            <meta property="og:image:width" content="1200">
            <meta property="og:image:height" content="630">
            <meta name="twitter:card" content="summary_large_image">
            @if ($meta['structuredData'])
                <script type="application/ld+json">{!! json_encode($meta['structuredData'], JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) !!}</script>
            @endif
        @endisset
        @fonts
        @vite(['resources/css/app.css', 'resources/js/app.js'])
        <x-inertia::head />
    </head>
    <body class="font-sans antialiased">
        <x-inertia::app />
    </body>
</html>
