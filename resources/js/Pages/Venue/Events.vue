<script setup>
/**
 * @empresa Bigbitbyte
 * @autor Antigravity
 * @creado 08/diciembre/2026
 * @descripción Vista de tarjetas de eventos programados en el salón del dueño autenticado.
 */

import { Head, Link } from '@inertiajs/vue3';
import AppIcon from '../../Components/AppIcon.vue';
import AuthenticatedLayout from '../../Layouts/AuthenticatedLayout.vue';
import StatusBadge from '../../Components/StatusBadge.vue';

defineProps({
    venue: { type: Object, required: true },
    events: { type: Array, default: () => [] },
});
</script>

<template>
    <Head :title="`Eventos · ${venue.name}`" />

    <AuthenticatedLayout>
        <div class="mx-auto max-w-5xl space-y-6">
            <header class="rounded-3xl border border-slate-200 bg-white p-6 shadow-sm">
                <p class="text-xs font-bold uppercase tracking-[0.16em] text-blue-600">Panel de salón</p>
                <h1 class="mt-1 text-3xl font-bold tracking-tight text-slate-950">{{ venue.name }}</h1>
                <p class="mt-1 text-sm text-slate-600">{{ venue.address }} · Capacidad hasta {{ venue.capacity }} personas.</p>
            </header>

            <div v-if="!events.length" class="rounded-3xl border border-dashed border-slate-300 bg-white px-6 py-14 text-center">
                <p class="text-base font-bold text-slate-950">No hay eventos próximos programados en tu salón</p>
                <p class="mt-1 text-sm text-slate-500">Cuando un organizador elija tu salón para su evento, aparecerá aquí con su fecha y hora.</p>
            </div>

            <div v-else class="grid gap-4 md:grid-cols-2">
                <article
                    v-for="event in events"
                    :key="event.id"
                    class="flex flex-col justify-between rounded-3xl border border-slate-200 bg-white p-5 shadow-sm transition hover:border-blue-300 hover:shadow-md"
                >
                    <div>
                        <div class="flex items-start justify-between gap-3">
                            <div>
                                <p class="text-xs font-bold uppercase tracking-wide text-blue-600">{{ event.category }}</p>
                                <h2 class="mt-1 text-xl font-bold text-slate-950">{{ event.name }}</h2>
                            </div>
                            <StatusBadge
                                :status="event.details_available ? 'success' : 'neutral'"
                                :label="event.details_available ? 'Operación activa' : `Disponible el ${event.details_available_from}`"
                            />
                        </div>

                        <dl class="mt-4 space-y-1.5 text-sm text-slate-600">
                            <div class="flex justify-between"><dt class="text-slate-500">Fecha y hora:</dt><dd class="font-bold text-slate-900">{{ event.event_date }} · {{ event.event_time }} hrs</dd></div>
                            <div class="flex justify-between"><dt class="text-slate-500">Organizador:</dt><dd class="font-semibold text-slate-900">{{ event.organizer_name }}</dd></div>
                            <div class="flex justify-between"><dt class="text-slate-500">Invitados:</dt><dd class="font-semibold text-slate-900">{{ event.guest_count }} personas</dd></div>
                            <div class="flex justify-between"><dt class="text-slate-500">Proveedores programados:</dt><dd class="font-semibold text-slate-900">{{ event.scheduled_deliveries_count }}</dd></div>
                        </dl>
                    </div>

                    <div class="mt-5 border-t border-slate-100 pt-4">
                        <Link
                            :href="`/venue/events/${event.id}`"
                            class="inline-flex min-h-11 w-full items-center justify-center gap-2 rounded-xl bg-blue-600 px-4 text-xs font-bold text-white transition hover:bg-blue-700"
                        >
                            Extender detalles del evento
                            <AppIcon name="arrow-right" :size="15" />
                        </Link>
                    </div>
                </article>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
