<script setup>
/**
 * @empresa Bigbitbyte
 * @autor Carlos González Laines
 * @asistencia Claude (IA)
 * @creado 05/diciembre/2026
 * @modificado 05/diciembre/2026
 * @descripción Historial público de novedades del sistema.
 */

import { Head } from '@inertiajs/vue3';
import PublicShell from '../../Components/PublicShell.vue';

defineProps({
    releases: { type: Array, required: true },
});
</script>

<template>
    <Head title="Novedades" />

    <PublicShell>
        <h1 class="text-3xl font-bold tracking-tight text-slate-950">Novedades</h1>
        <p class="mt-3 text-base">Lo que hemos mejorado en el Gestor de eventos.</p>

        <ol class="mt-8 space-y-4 border-l-2 border-blue-100 pl-6">
            <li v-for="release in releases" :key="release.title" class="relative rounded-3xl border border-slate-200 bg-white p-6 shadow-sm">
                <span class="absolute -left-[31px] top-8 size-3 rounded-full bg-blue-600" aria-hidden="true"></span>
                <p class="text-xs font-semibold uppercase tracking-wide text-blue-700">{{ release.date }}</p>
                <h2 class="mt-1 text-xl font-bold text-slate-950">{{ release.title }}</h2>
                <ul class="mt-3 list-disc space-y-1.5 pl-5 text-sm leading-6">
                    <li v-for="item in release.items" :key="item">{{ item }}</li>
                </ul>
            </li>
        </ol>
    </PublicShell>
</template>
