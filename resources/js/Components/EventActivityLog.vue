<script setup>
/**
 * @empresa Bigbitbyte
 * @autor Carlos González Laines
 * @asistencia Claude (IA)
 * @creado 02/diciembre/2026
 * @modificado 05/diciembre/2026
 * @descripción Muestra el folio y la bitácora de acciones del evento.
 */

import { onMounted, ref } from 'vue';
import { requestApi } from '../composables/useApi';

const props = defineProps({
    eventId: { type: Number, required: true },
});

const folio = ref('');
const activities = ref([]);
const error = ref('');

function formatMoment(value) {
    return new Intl.DateTimeFormat('es-MX', { dateStyle: 'medium', timeStyle: 'short' }).format(new Date(value));
}

onMounted(async () => {
    try {
        const data = await requestApi(`/api/events/${props.eventId}/activity`);
        folio.value = data.folio;
        activities.value = data.activities;
    } catch (failure) {
        error.value = failure.message;
    }
});
</script>

<template>
    <div class="rounded-xl border border-slate-200 p-4 sm:p-5">
        <h3 class="text-base font-bold text-slate-900">Bitácora · {{ folio }}</h3>
        <p v-if="error" class="mt-2 text-sm text-rose-700" role="alert">{{ error }}</p>
        <ol v-else-if="activities.length" class="mt-3 max-h-72 space-y-3 overflow-y-auto">
            <li v-for="activity in activities" :key="activity.id" class="border-l-2 border-blue-200 pl-3 text-sm">
                <p class="text-slate-800">{{ activity.description }}</p>
                <p class="text-xs text-slate-500">{{ formatMoment(activity.created_at) }}</p>
            </li>
        </ol>
        <p v-else class="mt-2 text-sm text-slate-500">Sin movimientos registrados.</p>
    </div>
</template>
