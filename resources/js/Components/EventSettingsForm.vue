<script setup>
/**
 * @empresa Bigbitbyte
 * @autor Carlos González Laines
 
 * @creado 02/diciembre/2026
 * @modificado 05/diciembre/2026
 * @descripción Permite editar los datos del evento durante la planeación, excepto la fecha.
 */

import { computed, onMounted, reactive, ref } from 'vue';
import { router } from '@inertiajs/vue3';
import LoadingSpinner from './LoadingSpinner.vue';
import { requestApi } from '../composables/useApi';
import { notify } from '../composables/useToast';

const props = defineProps({
    event: { type: Object, required: true },
});

const form = reactive({
    name: props.event.name,
    event_time: props.event.event_time ?? '18:00',
    guest_count: props.event.guest_count,
    total_budget: Number(props.event.total_budget) || '',
    venue_id: props.event.venue_id ?? '',
    rules: props.event.rules ?? '',
});
const venues = ref([]);
const isSaving = ref(false);
const error = ref('');
const selectedVenue = computed(() => venues.value.find((venue) => venue.id === form.venue_id) ?? null);
/** Máximo contratable: el menor entre el plan y el cupo del salón elegido. */
const maxGuests = computed(() => Math.min(props.event.plan.max_guests, Number(selectedVenue.value?.capacity) || props.event.plan.max_guests));

async function save() {
    error.value = '';
    isSaving.value = true;
    const body = {
        name: form.name,
        event_time: form.event_time || '18:00',
        guest_count: Number(form.guest_count),
        venue_id: form.venue_id || null,
        rules: form.rules || null,
    };

    if (props.event.permissions.viewBudget && form.total_budget !== '') {
        body.total_budget = Number(form.total_budget);
    }

    try {
        await requestApi(`/events/${props.event.id}`, { method: 'PATCH', body });
        notify.success('Evento actualizado', form.name);
        router.reload();
    } catch (failure) {
        error.value = failure.message;
    } finally {
        isSaving.value = false;
    }
}

onMounted(async () => {
    try {
        venues.value = await requestApi('/api/venues/search');
    } catch {
        venues.value = props.event.venue ? [props.event.venue] : [];
    }
});

const field = 'mt-1.5 w-full rounded-xl border border-slate-200 bg-white px-3 py-2.5 font-normal outline-none focus:border-blue-400 focus:ring-4 focus:ring-blue-50';
</script>

<template>
    <form class="space-y-4 rounded-xl border border-slate-200 p-4 sm:p-5" @submit.prevent="save">
        <div>
            <h3 class="text-base font-bold text-slate-900">Editar evento</h3>
            <p class="mt-1 text-sm text-slate-500">La fecha está confirmada y no puede cambiar.</p>
        </div>
        <p v-if="error" class="rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800" role="alert">{{ error }}</p>
        <div class="grid gap-4 sm:grid-cols-2">
            <label class="text-sm font-semibold text-slate-700">Nombre<input v-model="form.name" required maxlength="255" :class="field"></label>
            <label class="text-sm font-semibold text-slate-700">Hora del evento<input v-model="form.event_time" type="time" required :class="field"></label>
            <label class="text-sm font-semibold text-slate-700">Invitados (máximo {{ maxGuests }})<input v-model="form.guest_count" type="number" required min="1" :max="maxGuests" :class="field"></label>
            <label class="text-sm font-semibold text-slate-700">Salón
                <select v-model="form.venue_id" :class="field">
                    <option value="">Por definir</option>
                    <option v-for="venue in venues" :key="venue.id" :value="venue.id">{{ venue.name }}{{ venue.capacity ? ` (cupo ${venue.capacity})` : '' }}</option>
                </select>
            </label>
            <label v-if="event.permissions.viewBudget" class="text-sm font-semibold text-slate-700">Presupuesto total (MXN)<input v-model="form.total_budget" type="number" min="5000" max="100000000" placeholder="Mínimo 5,000" :class="field"></label>
        </div>
        <label class="block text-sm font-semibold text-slate-700">Reglamento<textarea v-model="form.rules" rows="4" maxlength="5000" :class="field"></textarea></label>
        <button type="submit" :disabled="isSaving" class="inline-flex min-h-11 items-center gap-2 rounded-xl bg-blue-600 px-5 text-sm font-bold text-white hover:bg-blue-700 disabled:opacity-60">
            <LoadingSpinner v-if="isSaving" :size="15" label="Guardando" />{{ isSaving ? 'Guardando…' : 'Guardar cambios' }}
        </button>
    </form>
</template>
