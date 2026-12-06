<script setup>
/**
 * @empresa Bigbitbyte
 * @autor Carlos González Laines
 * @asistencia Claude (IA)
 * @creado 05/diciembre/2026
 * @modificado 05/diciembre/2026
 * @descripción Centro de ayuda con guías paso a paso y buscador.
 */

import { computed, ref } from 'vue';
import { Head, Link } from '@inertiajs/vue3';
import AppIcon from '../../Components/AppIcon.vue';
import PublicShell from '../../Components/PublicShell.vue';

const props = defineProps({
    topics: { type: Array, required: true },
});

const search = ref('');
const normalize = (text) => text.normalize('NFD').replace(/\p{Diacritic}/gu, '').toLowerCase();
const results = computed(() => props.topics.filter((topic) => normalize([topic.title, ...topic.steps].join(' ')).includes(normalize(search.value.trim()))));
</script>

<template>
    <Head title="Centro de ayuda" />

    <PublicShell>
        <h1 class="text-3xl font-bold tracking-tight text-slate-950">Centro de ayuda</h1>
        <p class="mt-3 text-base">Guías cortas para organizar tu evento.</p>

        <label class="relative mt-6 block">
            <span class="sr-only">Buscar en la ayuda</span>
            <AppIcon name="search" :size="18" class="pointer-events-none absolute left-4 top-1/2 -translate-y-1/2 text-slate-400" />
            <input v-model="search" type="search" placeholder="Buscar: invitados, plan, fecha…" class="min-h-12 w-full rounded-2xl border border-slate-200 bg-white pl-11 pr-4 text-base outline-none focus:border-blue-400 focus:ring-4 focus:ring-blue-50">
        </label>

        <p v-if="!results.length" class="mt-8 rounded-2xl border border-slate-200 bg-white p-6 text-sm" role="status">No encontramos ese tema. Escríbenos desde el formulario de contacto.</p>

        <div class="mt-8 grid gap-4 md:grid-cols-2">
            <article v-for="topic in results" :key="topic.title" class="rounded-3xl border border-slate-200 bg-white p-6 shadow-sm">
                <h2 class="text-xl font-bold text-slate-950">{{ topic.title }}</h2>
                <ol class="mt-4 list-decimal space-y-2 pl-5 text-sm leading-6">
                    <li v-for="step in topic.steps" :key="step">{{ step }}</li>
                </ol>
            </article>
        </div>

        <p class="mt-8 text-sm">¿Sigues con dudas? <Link href="/#contacto" class="font-semibold text-blue-700 underline">Contáctanos</Link>.</p>
    </PublicShell>
</template>
