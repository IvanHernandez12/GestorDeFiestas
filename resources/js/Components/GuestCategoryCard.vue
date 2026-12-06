<script setup>
/**
 * @empresa Bigbitbyte
 * @autor Carlos González Laines
 * @asistencia Claude (IA)
 * @creado 05/diciembre/2026
 * @modificado 05/diciembre/2026
 * @descripción Tarjeta de una categoría: QR de grupo, avance de respuestas, edición y eliminación.
 */

import { computed, ref } from 'vue';
import QrcodeVue from 'qrcode.vue';
import AppIcon from './AppIcon.vue';
import ConfirmDialog from './ConfirmDialog.vue';
import LoadingSpinner from './LoadingSpinner.vue';
import StatusBadge from './StatusBadge.vue';
import { plural } from '../composables/text';
import { requestApi } from '../composables/useApi';
import { notify } from '../composables/useToast';

const props = defineProps({
    eventId: { type: Number, required: true },
    category: { type: Object, required: true },
    guests: { type: Array, required: true },
    freeQuota: { type: Number, required: true },
    url: { type: String, default: '' },
});

const emit = defineEmits(['changed']);

const isGeneral = computed(() => props.category.name === 'Categoría General');
const registered = computed(() => props.guests.length);
const count = (status) => props.guests.filter((guest) => (guest.invitation_status ?? 'pending') === status).length;
const maxQuota = computed(() => Number(props.category.guest_count) + props.freeQuota);

const isEditing = ref(false);
const isConfirmingDeletion = ref(false);
const isSaving = ref(false);
const error = ref('');
const form = ref({ name: '', guest_count: 1 });

function startEditing() {
    form.value = { name: props.category.name, guest_count: Number(props.category.guest_count) };
    error.value = '';
    isEditing.value = true;
}

async function save() {
    isSaving.value = true;
    error.value = '';

    try {
        await requestApi(`/api/events/${props.eventId}/categories/${props.category.id}`, {
            method: 'PATCH',
            body: { name: form.value.name.trim(), guest_count: Number(form.value.guest_count) },
        });
        isEditing.value = false;
        notify.success('Categoría actualizada', form.value.name);
        emit('changed');
    } catch (failure) {
        error.value = failure.message;
    } finally {
        isSaving.value = false;
    }
}

async function destroy() {
    isSaving.value = true;

    try {
        await requestApi(`/api/events/${props.eventId}/categories/${props.category.id}`, { method: 'DELETE' });
        notify.success('Categoría eliminada', 'Sus invitados pasaron a la Categoría General.');
        emit('changed');
    } catch (failure) {
        notify.error('No fue posible eliminar la categoría', failure.message);
    } finally {
        isSaving.value = false;
        isConfirmingDeletion.value = false;
    }
}

const inputClass = 'mt-1 min-h-11 w-full rounded-lg border border-slate-200 bg-white px-3 text-sm font-normal outline-none focus:border-blue-400 focus:ring-4 focus:ring-blue-50';
</script>

<template>
    <article class="flex flex-col gap-4 rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
        <div class="flex flex-col items-center gap-4 sm:flex-row sm:items-start">
            <div v-if="url" class="shrink-0 rounded-lg border border-slate-200 bg-white p-2"><QrcodeVue :value="url" :size="112" level="M" render-as="svg" /></div>
            <div v-else class="flex size-32 shrink-0 items-center justify-center rounded-lg bg-slate-100 px-3 text-center text-[11px] text-slate-500">QR no disponible</div>
            <div class="min-w-0 flex-1">
                <p class="flex items-center gap-2 font-bold text-slate-900">
                    <span class="size-2.5 shrink-0 rounded-full" :style="{ backgroundColor: category.color || '#64748b' }"></span>
                    {{ category.name }}
                </p>
                <p class="mt-1 text-xs text-slate-500">{{ plural(registered, 'invitado registrado', 'invitados registrados') }} · cupo {{ category.guest_count }}</p>
                <div class="mt-2.5 flex flex-wrap gap-1.5">
                    <StatusBadge status="pending" :label="plural(count('pending'), 'pendiente')" />
                    <StatusBadge status="confirmed" :label="plural(count('confirmed'), 'confirmado')" />
                    <StatusBadge status="rejected" :label="plural(count('rejected'), 'rechazado')" />
                </div>
                <a v-if="url" :href="url" target="_blank" rel="noopener" class="mt-3 inline-block text-xs font-bold text-blue-600 hover:text-blue-700">Abrir invitación grupal</a>
            </div>
        </div>

        <form v-if="isEditing" class="space-y-3 border-t border-slate-100 pt-3" @submit.prevent="save">
            <label class="block text-sm font-semibold text-slate-700">Nombre
                <input v-model="form.name" type="text" required maxlength="100" :class="inputClass">
            </label>
            <label class="block text-sm font-semibold text-slate-700">Cupo (de {{ Math.max(1, registered) }} a {{ maxQuota }})
                <input v-model="form.guest_count" type="number" required :min="Math.max(1, registered)" :max="maxQuota" :class="inputClass">
            </label>
            <p v-if="error" class="text-sm font-semibold text-rose-700" role="alert">{{ error }}</p>
            <div class="flex gap-2">
                <button type="submit" :disabled="isSaving" class="inline-flex min-h-11 items-center gap-2 rounded-lg bg-blue-600 px-4 text-sm font-bold text-white hover:bg-blue-700 disabled:opacity-60"><LoadingSpinner v-if="isSaving" :size="14" label="Guardando" />Guardar</button>
                <button type="button" :disabled="isSaving" class="min-h-11 rounded-lg border border-slate-200 px-4 text-sm font-semibold text-slate-600 hover:bg-slate-50" @click="isEditing = false">Cancelar</button>
            </div>
        </form>
        <div v-else-if="!isGeneral" class="flex justify-end gap-2 border-t border-slate-100 pt-3">
            <button type="button" class="inline-flex min-h-11 items-center gap-1.5 rounded-lg border border-slate-200 px-3 text-xs font-bold text-slate-700 hover:border-blue-300 hover:text-blue-700" :aria-label="`Editar la categoría ${category.name}`" @click="startEditing"><AppIcon name="edit" :size="14" />Editar</button>
            <button type="button" class="inline-flex min-h-11 items-center gap-1.5 rounded-lg border border-slate-200 px-3 text-xs font-bold text-slate-700 hover:border-rose-300 hover:text-rose-700" :aria-label="`Eliminar la categoría ${category.name}`" @click="isConfirmingDeletion = true"><AppIcon name="trash" :size="14" />Eliminar</button>
        </div>

        <ConfirmDialog
            :open="isConfirmingDeletion"
            title="Eliminar categoría"
            :message="`Se eliminará «${category.name}». Sus invitados, mesas y cupo pasan a la Categoría General y su QR de grupo deja de funcionar.`"
            :loading="isSaving"
            @confirm="destroy"
            @cancel="isConfirmingDeletion = false"
        />
    </article>
</template>
