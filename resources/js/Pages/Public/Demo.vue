<script setup>
/**
 * @empresa Bigbitbyte
 * @autor Carlos González Laines
 * @asistencia Claude (IA)
 * @creado 05/diciembre/2026
 * @modificado 05/diciembre/2026
 * @descripción Demostración interactiva con datos ficticios que solo viven en el navegador.
 */

import { computed, ref } from 'vue';
import { Head, Link } from '@inertiajs/vue3';
import AppIcon from '../../Components/AppIcon.vue';
import PublicShell from '../../Components/PublicShell.vue';

const SEATS_PER_TABLE = 8;
const statusLabels = { pending: 'Pendiente', accepted: 'Confirmado', rejected: 'No asistirá' };
const statusClasses = { pending: 'bg-amber-50 text-amber-800', accepted: 'bg-emerald-50 text-emerald-800', rejected: 'bg-rose-50 text-rose-800' };
const tabs = [
    { id: 'guests', label: 'Invitados', icon: 'users' },
    { id: 'room', label: 'Salón', icon: 'layout-grid' },
    { id: 'pass', label: 'Invitación', icon: 'qr-code' },
];

function sampleGuests() {
    return [
        ['Mariana Soto', 'Familia', 'accepted', 1],
        ['Pablo Rivas', 'Familia', 'accepted', 1],
        ['Elena Duarte', 'Amigos', 'pending', 2],
        ['Tomás Luna', 'Amigos', 'accepted', null],
        ['Lucía Ferrer', 'Trabajo', 'pending', null],
        ['Andrés Mora', 'Trabajo', 'rejected', null],
    ].map(([name, category, status, table], id) => ({ id, name, category, status, table }));
}

const activeTab = ref('guests');
const guests = ref(sampleGuests());
const selectedId = ref(0);
const newName = ref('');
const tables = [1, 2, 3, 4];

const selected = computed(() => guests.value.find((guest) => guest.id === selectedId.value) ?? guests.value[0]);
const totals = computed(() => Object.keys(statusLabels).map((status) => ({
    status,
    label: statusLabels[status],
    count: guests.value.filter((guest) => guest.status === status).length,
})));
const unseated = computed(() => guests.value.filter((guest) => !guest.table && guest.status !== 'rejected'));
const seatedAt = (table) => guests.value.filter((guest) => guest.table === table);

function addGuest() {
    const name = newName.value.trim();

    if (!name || guests.value.length >= 20) {
        return;
    }

    guests.value.push({ id: Date.now(), name, category: 'General', status: 'pending', table: null });
    newName.value = '';
}

function respond(guest, status) {
    guest.status = status;

    if (status === 'rejected') {
        guest.table = null;
    }
}

function seat(table) {
    const guest = unseated.value.find((item) => item.id === selectedId.value) ?? unseated.value[0];

    if (guest && seatedAt(table).length < SEATS_PER_TABLE) {
        guest.table = table;
    }
}

function reset() {
    guests.value = sampleGuests();
    selectedId.value = 0;
}
</script>

<template>
    <Head title="Demostración" />

    <PublicShell>
        <div class="flex flex-wrap items-end justify-between gap-4">
            <div>
                <h1 class="text-3xl font-bold tracking-tight text-slate-950">Prueba sin registrarte</h1>
                <p class="mt-3 max-w-2xl text-base">Versión simplificada con datos ficticios. Nada se guarda ni se envía.</p>
            </div>
            <button type="button" class="inline-flex min-h-11 items-center gap-2 rounded-xl border border-slate-200 bg-white px-4 text-sm font-semibold text-slate-700 hover:border-blue-300" @click="reset">
                <AppIcon name="restore" :size="16" /> Reiniciar
            </button>
        </div>

        <div class="mt-6 flex flex-wrap gap-2" role="tablist" aria-label="Partes de la demostración">
            <button
                v-for="tab in tabs"
                :id="`demo-tab-${tab.id}`"
                :key="tab.id"
                type="button"
                role="tab"
                :aria-selected="activeTab === tab.id"
                aria-controls="demo-panel"
                class="inline-flex min-h-11 items-center gap-2 rounded-xl border px-4 text-sm font-semibold transition-colors"
                :class="activeTab === tab.id ? 'border-blue-600 bg-blue-600 text-white' : 'border-slate-200 bg-white hover:border-blue-200 hover:text-blue-700'"
                @click="activeTab = tab.id"
            >
                <AppIcon :name="tab.icon" :size="16" /> {{ tab.label }}
            </button>
        </div>

        <section id="demo-panel" role="tabpanel" :aria-labelledby="`demo-tab-${activeTab}`" class="mt-4 rounded-3xl border border-slate-200 bg-white p-5 shadow-sm sm:p-7">
            <template v-if="activeTab === 'guests'">
                <dl class="grid grid-cols-3 gap-3" aria-live="polite">
                    <div v-for="total in totals" :key="total.status" class="rounded-2xl p-3 text-center" :class="statusClasses[total.status]">
                        <dt class="text-xs font-semibold">{{ total.label }}</dt>
                        <dd class="text-2xl font-bold">{{ total.count }}</dd>
                    </div>
                </dl>
                <form class="mt-5 flex flex-wrap gap-2" @submit.prevent="addGuest">
                    <input v-model="newName" type="text" maxlength="60" placeholder="Nombre ficticio" aria-label="Nombre del invitado" class="min-h-11 min-w-48 flex-1 rounded-xl border border-slate-200 px-3 text-sm outline-none focus:border-blue-400 focus:ring-4 focus:ring-blue-50">
                    <button type="submit" class="inline-flex min-h-11 items-center gap-2 rounded-xl bg-blue-600 px-4 text-sm font-bold text-white hover:bg-blue-700"><AppIcon name="plus" :size="16" /> Agregar</button>
                </form>
                <ul class="mt-4 divide-y divide-slate-100">
                    <li v-for="guest in guests" :key="guest.id" class="flex flex-wrap items-center justify-between gap-3 py-3">
                        <span><span class="block text-sm font-semibold text-slate-900">{{ guest.name }}</span><span class="text-xs text-slate-500">{{ guest.category }}</span></span>
                        <select :value="guest.status" :aria-label="`Respuesta de ${guest.name}`" class="min-h-11 rounded-xl border border-slate-200 bg-white px-3 text-sm font-semibold" @change="respond(guest, $event.target.value)">
                            <option v-for="(label, value) in statusLabels" :key="value" :value="value">{{ label }}</option>
                        </select>
                    </li>
                </ul>
            </template>

            <template v-else-if="activeTab === 'room'">
                <p class="text-sm">Elige a una persona sin mesa y toca una mesa para sentarla. Máximo {{ SEATS_PER_TABLE }} por mesa.</p>
                <div class="mt-4 flex flex-wrap gap-2">
                    <button v-for="guest in unseated" :key="guest.id" type="button" class="min-h-11 rounded-full border px-4 text-sm font-semibold" :class="selectedId === guest.id ? 'border-blue-600 bg-blue-50 text-blue-800' : 'border-slate-200'" :aria-pressed="selectedId === guest.id" @click="selectedId = guest.id">{{ guest.name }}</button>
                    <p v-if="!unseated.length" class="text-sm font-semibold text-emerald-700" role="status">Todas las personas tienen mesa.</p>
                </div>
                <p class="mt-6 rounded-xl bg-slate-900 py-3 text-center text-xs font-bold uppercase tracking-widest text-white">Escenario</p>
                <div class="mt-6 grid grid-cols-2 gap-5 sm:grid-cols-4">
                    <button v-for="table in tables" :key="table" type="button" class="mx-auto grid aspect-square w-full max-w-36 place-content-center rounded-full border-2 border-dashed border-blue-200 bg-blue-50 p-3 text-center transition hover:border-blue-500" @click="seat(table)">
                        <span class="text-sm font-bold text-slate-950">Mesa {{ table }}</span>
                        <span class="text-xs text-slate-600">{{ seatedAt(table).length }}/{{ SEATS_PER_TABLE }}</span>
                        <span class="mt-1 line-clamp-3 text-[11px] text-slate-500">{{ seatedAt(table).map((guest) => guest.name.split(' ')[0]).join(', ') }}</span>
                    </button>
                </div>
            </template>

            <template v-else>
                <label class="block max-w-xs text-sm font-semibold text-slate-700">Ver la invitación de
                    <select v-model="selectedId" class="mt-1 min-h-11 w-full rounded-xl border border-slate-200 bg-white px-3 text-sm">
                        <option v-for="guest in guests" :key="guest.id" :value="guest.id">{{ guest.name }}</option>
                    </select>
                </label>
                <div class="mx-auto mt-6 max-w-xs rounded-3xl border border-slate-200 p-6 text-center shadow-loom">
                    <p class="text-xs font-bold uppercase tracking-widest text-blue-700">Invitación de ejemplo</p>
                    <h2 class="mt-2 text-xl font-bold text-slate-950">{{ selected.name }}</h2>
                    <p class="mt-1 text-sm">Boda de demostración · {{ selected.table ? `Mesa ${selected.table}` : 'Mesa por asignar' }}</p>
                    <span class="mx-auto mt-5 grid size-32 place-items-center rounded-2xl bg-slate-900 text-white"><AppIcon name="qr-code" :size="88" /></span>
                    <p class="mt-2 text-xs text-slate-500">Dibujo ilustrativo. En el sistema cada persona recibe su propio código.</p>
                    <p class="mt-4 rounded-full px-3 py-1.5 text-sm font-bold" :class="statusClasses[selected.status]" role="status">{{ statusLabels[selected.status] }}</p>
                    <div class="mt-4 grid grid-cols-2 gap-2">
                        <button type="button" class="min-h-11 rounded-xl bg-emerald-700 text-sm font-bold text-white hover:bg-emerald-800" @click="respond(selected, 'accepted')">Asistiré</button>
                        <button type="button" class="min-h-11 rounded-xl border border-slate-200 text-sm font-bold text-slate-700 hover:bg-slate-50" @click="respond(selected, 'rejected')">No podré</button>
                    </div>
                </div>
            </template>
        </section>

        <p class="mt-8 text-center">
            <Link :href="$page.props.auth?.user ? '/events' : '/register'" class="inline-flex min-h-12 items-center rounded-full bg-blue-600 px-7 text-sm font-bold text-white hover:bg-blue-700">{{ $page.props.auth?.user ? 'Ir a mis eventos' : 'Crear mi cuenta gratis' }}</Link>
        </p>
    </PublicShell>
</template>
