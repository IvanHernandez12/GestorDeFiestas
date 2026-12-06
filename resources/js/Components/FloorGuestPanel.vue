<script setup>
/**
 * @empresa Bigbitbyte
 * @autor Carlos González Laines
 * @asistencia Claude (IA)
 * @creado 03/diciembre/2026
 * @modificado 05/diciembre/2026
 * @descripción Lista lateral de invitados para buscarlos y arrastrarlos a una silla del plano.
 */

import { computed } from 'vue';
import AppIcon from './AppIcon.vue';
import { searchable } from '../composables/text';

const props = defineProps({
    guests: { type: Array, required: true },
    tableNumbers: { type: Object, required: true },
    selectedGuestId: { type: Number, default: null },
    search: { type: String, default: '' },
    readOnly: { type: Boolean, default: false },
});

const emit = defineEmits(['update:search', 'select', 'unseat', 'drag-start', 'drag-end']);

const matches = computed(() => {
    const query = searchable(props.search);

    return props.guests.filter((guest) => searchable(guest.name).includes(query));
});
const isSeated = (guest) => Boolean(props.tableNumbers[guest.table_id]);
const isRejected = (guest) => guest.invitation_status === 'rejected';
const groups = computed(() => [
    { title: 'Sin lugar', guests: matches.value.filter((guest) => !isSeated(guest) && !isRejected(guest)) },
    { title: 'Sentados', guests: matches.value.filter(isSeated) },
    { title: 'No asistirán', guests: matches.value.filter((guest) => !isSeated(guest) && isRejected(guest)) },
].filter((group) => group.guests.length));

function startDrag(guest, event) {
    event.dataTransfer.effectAllowed = 'move';
    event.dataTransfer.setData('text/plain', String(guest.id));
    emit('drag-start', guest.id);
}
</script>

<template>
    <aside class="flex min-h-0 flex-col rounded-2xl border border-slate-200 bg-white" aria-label="Invitados del plano">
        <div class="space-y-2 border-b border-slate-100 p-3">
            <label class="relative block">
                <span class="sr-only">Buscar invitado</span>
                <AppIcon name="search" :size="15" class="pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-slate-400" />
                <input
                    type="search"
                    :value="search"
                    placeholder="Buscar invitado…"
                    class="min-h-11 w-full rounded-xl border border-slate-200 bg-slate-50 pl-9 pr-3 text-sm outline-none focus:border-blue-400 focus:bg-white focus:ring-4 focus:ring-blue-50"
                    @input="emit('update:search', $event.target.value)"
                >
            </label>
            <p class="text-xs text-slate-500">{{ readOnly ? 'Toca un invitado para ubicar su mesa.' : 'Arrastra a una silla, o toca al invitado y luego la silla.' }}</p>
        </div>

        <div class="min-h-0 flex-1 overflow-y-auto p-2">
            <section v-for="group in groups" :key="group.title" class="mb-2">
                <h3 class="px-2 py-1 text-[11px] font-bold uppercase tracking-wide text-slate-400">{{ group.title }} · {{ group.guests.length }}</h3>
                <ul class="space-y-1">
                    <li v-for="guest in group.guests" :key="guest.id" class="flex items-center gap-1">
                        <button
                            type="button"
                            :draggable="!readOnly && !isRejected(guest)"
                            class="flex min-h-11 min-w-0 flex-1 items-center gap-2 rounded-xl border px-2.5 py-1.5 text-left transition"
                            :class="[selectedGuestId === guest.id ? 'border-blue-500 bg-blue-50 ring-2 ring-blue-100' : 'border-transparent hover:bg-slate-50', readOnly || isRejected(guest) ? 'cursor-pointer' : 'cursor-grab active:cursor-grabbing']"
                            :aria-pressed="selectedGuestId === guest.id"
                            @click="emit('select', guest.id)"
                            @dragstart="startDrag(guest, $event)"
                            @dragend="emit('drag-end')"
                        >
                            <span class="size-3 shrink-0 rounded-full ring-1 ring-black/10" :style="{ backgroundColor: guest.category?.color || '#64748b' }"></span>
                            <span class="min-w-0">
                                <span class="block truncate text-sm font-semibold text-slate-800">{{ guest.name }}</span>
                                <span class="block truncate text-xs text-slate-500">
                                    <strong v-if="isRejected(guest)" class="font-semibold text-rose-600">No asistirá · </strong>{{ guest.category?.name ?? 'Sin categoría' }}<template v-if="tableNumbers[guest.table_id]"> · Mesa {{ tableNumbers[guest.table_id] }}, silla {{ guest.seat_number }}</template>
                                </span>
                            </span>
                        </button>
                        <button v-if="!readOnly && tableNumbers[guest.table_id]" type="button" class="grid size-11 shrink-0 place-items-center rounded-xl text-slate-400 transition hover:bg-rose-50 hover:text-rose-600" :aria-label="`Quitar a ${guest.name} de su silla`" @click="emit('unseat', guest.id)">
                            <AppIcon name="x" :size="15" />
                        </button>
                    </li>
                </ul>
            </section>
            <p v-if="!matches.length" class="px-2 py-4 text-center text-sm text-slate-500">{{ guests.length ? 'Ningún invitado coincide.' : 'Aún no hay invitados.' }}</p>
        </div>
    </aside>
</template>
