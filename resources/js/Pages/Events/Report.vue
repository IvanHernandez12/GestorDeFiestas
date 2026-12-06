<script setup>
/**
 * @empresa Bigbitbyte
 * @autor Carlos González Laines
 * @asistencia Claude (IA)
 * @creado 02/diciembre/2026
 * @modificado 05/diciembre/2026
 * @descripción Presenta el reporte imprimible de asistencia y mesas.
 */

import { Head, Link } from '@inertiajs/vue3';
import AppIcon from '../../Components/AppIcon.vue';
import AuthenticatedLayout from '../../Layouts/AuthenticatedLayout.vue';
import { plural } from '../../composables/text';

defineProps({
    event: { type: Object, required: true },
    rows: { type: Array, required: true },
});

function formatDate(value) {
    return new Intl.DateTimeFormat('es-MX', { day: 'numeric', month: 'long', year: 'numeric' }).format(new Date(`${value}T12:00:00`));
}

function print() {
    window.print();
}
</script>

<template>
    <Head :title="`Reporte · ${event.name}`" />

    <AuthenticatedLayout>
        <div class="space-y-5">
            <Link :href="`/events/${event.id}`" class="no-print inline-flex items-center gap-2 text-sm font-semibold text-slate-500 hover:text-blue-700"><AppIcon name="arrow-left" :size="16" /> Volver al evento</Link>
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h1 class="text-3xl font-bold text-slate-950">{{ event.name }}</h1>
                    <p class="text-sm text-slate-500">{{ event.category }} · {{ formatDate(event.event_date) }} · {{ plural(rows.length, 'invitado registrado', 'invitados registrados') }}</p>
                </div>
                <div class="no-print flex gap-2">
                    <a :href="`/events/${event.id}/report.csv`" class="inline-flex min-h-11 items-center rounded-xl border border-slate-200 bg-white px-4 text-sm font-bold text-slate-700 hover:text-blue-700">Descargar CSV</a>
                    <button type="button" class="inline-flex min-h-11 items-center rounded-xl bg-blue-600 px-4 text-sm font-bold text-white hover:bg-blue-700" @click="print">Imprimir o guardar PDF</button>
                </div>
            </div>
            <div class="overflow-x-auto rounded-xl border border-slate-200 bg-white">
                <table class="w-full min-w-[640px] text-left text-sm">
                    <thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-500"><tr><th class="px-4 py-3">Invitado</th><th class="px-4 py-3">Categoría</th><th class="px-4 py-3">Respuesta</th><th class="px-4 py-3">Asistió</th><th class="px-4 py-3">Mesa</th><th class="px-4 py-3">Silla</th></tr></thead>
                    <tbody class="divide-y divide-slate-100">
                        <tr v-for="(row, index) in rows" :key="index"><td class="px-4 py-2.5 font-semibold text-slate-800">{{ row.name }}</td><td class="px-4 py-2.5">{{ row.category }}</td><td class="px-4 py-2.5">{{ row.response }}</td><td class="px-4 py-2.5">{{ row.attended }}</td><td class="px-4 py-2.5">{{ row.table || '—' }}</td><td class="px-4 py-2.5">{{ row.seat || '—' }}</td></tr>
                        <tr v-if="!rows.length"><td colspan="6" class="px-4 py-8 text-center text-slate-500">Aún no hay invitados registrados.</td></tr>
                    </tbody>
                </table>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
