<script setup>
/**
 * @empresa Bigbitbyte
 * @autor Carlos González Laines
 * @asistencia Claude (IA)
 * @creado 05/diciembre/2026
 * @modificado 05/diciembre/2026
 * @descripción Encabezado y pie compartidos por las páginas públicas secundarias.
 */

import { Link } from '@inertiajs/vue3';
import AppIcon from './AppIcon.vue';

const links = [
    { href: '/demo', label: 'Demo' },
    { href: '/ayuda', label: 'Ayuda' },
    { href: '/novedades', label: 'Novedades' },
];
</script>

<template>
    <div class="app-surface flex min-h-screen flex-col text-slate-600">
        <header class="border-b border-slate-200 bg-white">
            <div class="mx-auto flex max-w-5xl flex-wrap items-center justify-between gap-3 px-5 py-4">
                <Link href="/" class="flex items-center gap-3">
                    <img :src="'/references/LogoBigBitByte.png'" alt="Logo de Bigbitbyte" width="40" height="40" class="size-10 rounded-xl bg-slate-900 object-cover">
                    <span class="text-lg font-bold tracking-tight text-slate-950">Bigbitbyte</span>
                </Link>
                <nav class="flex flex-wrap items-center gap-1" aria-label="Páginas públicas">
                    <Link v-for="link in links" :key="link.href" :href="link.href" class="inline-flex min-h-11 items-center rounded-xl px-3 text-sm font-semibold hover:bg-slate-50 hover:text-blue-700" :class="$page.url.startsWith(link.href) ? 'text-blue-700' : 'text-slate-600'">{{ link.label }}</Link>
                    <Link href="/" class="inline-flex min-h-11 items-center gap-2 rounded-xl px-3 text-sm font-semibold text-blue-700 hover:bg-slate-50">
                        <AppIcon name="arrow-left" :size="16" /> Inicio
                    </Link>
                </nav>
            </div>
        </header>

        <main class="mx-auto w-full max-w-5xl grow px-5 py-10">
            <slot />
        </main>

        <footer class="px-5 pb-10 text-center text-xs text-slate-500">
            © 2026 Bigbitbyte · Gestor de eventos ·
            <Link href="/privacidad" class="underline">Privacidad</Link>
        </footer>
    </div>
</template>
