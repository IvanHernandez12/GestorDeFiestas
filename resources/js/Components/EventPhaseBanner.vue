<script setup>
/**
 * @empresa Bigbitbyte
 * @autor Carlos González Laines
 * @asistencia Claude (IA)
 * @creado 02/diciembre/2026
 * @modificado 05/diciembre/2026
 * @descripción Explica la etapa del evento, su plan y qué se puede hacer.
 */

import { computed } from 'vue';
import { Link } from '@inertiajs/vue3';
import AppIcon from './AppIcon.vue';
import { plural } from '../composables/text';

const props = defineProps({
    event: { type: Object, required: true },
    guests: { type: Array, default: () => [] },
});

const messages = {
    planning: ['Planeación', 'Puedes editar el evento según tu plan. La fecha ya está confirmada.'],
    event_day: ['Hoy es el evento · solo lectura', 'Consulta invitados y ubicaciones. Lo único que puedes registrar es la asistencia.'],
    summary: ['Resumen del evento', 'Tu evento terminó ayer. A partir de mañana deja de ocupar un lugar entre tus eventos en curso.'],
    past: ['Evento pasado · solo consulta', 'Disponible durante 15 días para revisar quién asistió y quién faltó.'],
};
const message = computed(() => messages[props.event.phase] ?? messages.planning);
const confirmed = computed(() => props.guests.filter((guest) => guest.invitation_status === 'confirmed').length);
const attended = computed(() => props.guests.filter((guest) => guest.attended_at).length);
const showsResults = computed(() => ['event_day', 'summary', 'past'].includes(props.event.phase));
const canUpgrade = computed(() => props.event.permissions.upgrade && props.event.plan.slug !== 'advanced');
</script>

<template>
    <section class="flex flex-col gap-4 rounded-2xl border p-5 sm:flex-row sm:items-center sm:justify-between" :class="event.phase === 'planning' ? 'border-blue-100 bg-blue-50/70' : 'border-amber-200 bg-amber-50'" aria-label="Etapa del evento">
        <div class="flex items-start gap-3">
            <span class="grid size-10 shrink-0 place-items-center rounded-xl bg-white shadow-sm" :class="event.phase === 'planning' ? 'text-blue-600' : 'text-amber-600'">
                <AppIcon :name="event.phase === 'planning' ? 'calendar' : 'lock'" :size="18" />
            </span>
            <div>
                <p class="text-sm font-bold text-slate-950">{{ message[0] }}</p>
                <p class="mt-0.5 text-sm text-slate-600">{{ message[1] }}</p>
                <p v-if="showsResults" class="mt-2 text-sm font-semibold tabular-nums text-slate-800">
                    {{ plural(confirmed, 'confirmado') }} · {{ plural(attended, 'asistió', 'asistieron') }} · {{ guests.length - attended }} sin asistencia registrada
                </p>
            </div>
        </div>
        <div class="flex shrink-0 flex-wrap items-center gap-2">
            <span class="rounded-full bg-white px-3 py-1.5 text-xs font-bold text-slate-700 shadow-sm">Plan {{ event.plan.name }} · hasta {{ event.plan.max_guests }}</span>
            <a v-if="event.permissions.downloadReport" :href="`/events/${event.id}/report`" class="inline-flex min-h-10 items-center gap-2 rounded-xl border border-slate-200 bg-white px-4 text-sm font-bold text-slate-700 hover:border-blue-200 hover:text-blue-700">
                <AppIcon name="archive" :size="15" /> Reporte
            </a>
            <Link v-if="canUpgrade" href="/plans" class="btn-sheen inline-flex min-h-10 items-center gap-2 rounded-xl bg-blue-600 px-4 text-sm font-bold text-white shadow-pill hover:bg-blue-700">
                <AppIcon name="sparkles" :size="15" /> Ampliar plan
            </Link>
        </div>
    </section>
</template>
