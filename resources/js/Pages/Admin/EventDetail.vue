<script setup>
/**
 * @empresa Bigbitbyte
 * @autor Carlos González Laines
 * @asistencia Claude (IA)
 * @creado 05/diciembre/2026
 * @modificado 05/diciembre/2026
 * @descripción Detalle de solo lectura de un evento para el superadministrador.
 */

import { computed, onBeforeUnmount, ref } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import AppIcon from '../../Components/AppIcon.vue';
import AuthenticatedLayout from '../../Layouts/AuthenticatedLayout.vue';
import PageLinks from '../../Components/PageLinks.vue';
import StatusBadge from '../../Components/StatusBadge.vue';
import { phaseBadges } from '../../composables/adminView';
import { longDate, money, plural } from '../../composables/text';

const props = defineProps({
    owner: { type: Object, required: true },
    event: { type: Object, required: true },
    summary: { type: Object, required: true },
    categories: { type: Array, required: true },
    packages: { type: Array, required: true },
    purchases: { type: Array, required: true },
    activities: { type: Array, required: true },
    guests: { type: Object, required: true },
    filters: { type: Object, required: true },
});

const form = ref({ ...props.filters });
let searchTimer = null;

const stats = computed(() => [
    { label: 'Invitados', value: `${props.summary.registered} de ${props.event.guest_count}`, detail: plural(props.summary.attended, 'asistencia registrada', 'asistencias registradas') },
    { label: 'Respuestas', value: plural(props.summary.confirmed, 'confirmado'), detail: `${plural(props.summary.pending, 'pendiente')} · ${plural(props.summary.rejected, 'rechazado')}` },
    { label: 'Salón', value: plural(props.summary.tables, 'mesa'), detail: `${plural(props.summary.seated, 'sentado')} en ${plural(props.summary.seats, 'silla')}` },
    { label: 'Presupuesto', value: money(props.event.total_budget), detail: `${money(props.event.paid_total)} contratado · ${plural(props.summary.photos, 'foto')}` },
]);

onBeforeUnmount(() => window.clearTimeout(searchTimer));

function applyFilters() {
    window.clearTimeout(searchTimer);
    const query = Object.fromEntries(Object.entries(form.value).filter(([, value]) => value !== ''));

    router.get(`/admin/users/${props.owner.id}/events/${props.event.id}`, query, { preserveState: true, preserveScroll: true, replace: true });
}

function searchSoon() {
    window.clearTimeout(searchTimer);
    searchTimer = window.setTimeout(applyFilters, 450);
}

const cardClass = 'rounded-3xl border border-slate-200 bg-white p-5 shadow-sm';
const controlClass = 'min-h-11 rounded-xl border border-slate-200 px-3 text-sm outline-none focus:border-blue-400 focus:ring-4 focus:ring-blue-50';
</script>

<template>
    <Head :title="event.name" />

    <AuthenticatedLayout>
        <div class="space-y-5">
            <Link :href="`/admin/users/${owner.id}`" class="inline-flex min-h-11 items-center gap-2 text-sm font-bold text-blue-700 hover:text-blue-900"><AppIcon name="arrow-left" :size="15" />Volver a {{ owner.name }}</Link>

            <header :class="cardClass" class="sm:p-7">
                <p class="text-xs font-bold uppercase tracking-[0.16em] text-blue-600">{{ event.category }} · {{ event.folio }}</p>
                <h1 class="mt-1 text-3xl font-bold tracking-tight text-slate-950">{{ event.name }}</h1>
                <div class="mt-3 flex flex-wrap items-center gap-3 text-xs text-slate-500">
                    <StatusBadge :status="phaseBadges[event.phase]" :label="event.phase_label" />
                    <span>Plan {{ event.plan }}</span>
                    <span>Creado el {{ event.created_at }}</span>
                    <StatusBadge status="info" label="Solo lectura" />
                </div>
                <dl class="mt-5 grid gap-4 text-sm sm:grid-cols-3">
                    <div><dt class="text-xs text-slate-500">Fecha</dt><dd class="font-semibold text-slate-900">{{ longDate(event.event_date) }}</dd></div>
                    <div>
                        <dt class="text-xs text-slate-500">Salón</dt>
                        <dd class="font-semibold text-slate-900">{{ event.venue?.name ?? 'Sin salón' }}</dd>
                        <dd v-if="event.venue" class="text-xs text-slate-500">{{ event.venue.address }}<template v-if="event.venue.capacity"> · aforo {{ event.venue.capacity }}</template><template v-if="event.venue.contact_info"> · {{ event.venue.contact_info }}</template></dd>
                    </div>
                    <div><dt class="text-xs text-slate-500">Organiza</dt><dd class="font-semibold text-slate-900">{{ owner.name }}</dd><dd class="break-all text-xs text-slate-500">{{ owner.email }}</dd></div>
                    <div v-if="event.rules" class="sm:col-span-3"><dt class="text-xs text-slate-500">Reglamento</dt><dd class="whitespace-pre-line text-slate-700">{{ event.rules }}</dd></div>
                </dl>
            </header>

            <dl class="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
                <div v-for="stat in stats" :key="stat.label" class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
                    <dt class="text-xs font-semibold text-slate-500">{{ stat.label }}</dt>
                    <dd class="mt-1 text-xl font-bold tabular-nums text-slate-950">{{ stat.value }}</dd>
                    <dd class="text-xs text-slate-500">{{ stat.detail }}</dd>
                </div>
            </dl>

            <div class="grid gap-5 lg:grid-cols-2">
                <section :class="cardClass" aria-labelledby="categories-title">
                    <h2 id="categories-title" class="text-lg font-bold text-slate-950">Categorías de invitados</h2>
                    <ul class="mt-3 divide-y divide-slate-100 text-sm">
                        <li v-for="category in categories" :key="category.id" class="flex flex-wrap items-center justify-between gap-2 py-2.5">
                            <span class="flex items-center gap-2 font-semibold text-slate-900"><span class="size-2.5 rounded-full" :style="{ backgroundColor: category.color || '#64748b' }"></span>{{ category.name }}</span>
                            <span class="text-xs text-slate-600">{{ category.guests_count }} de {{ category.guest_count }} · {{ plural(category.confirmed_count, 'confirmado') }}</span>
                        </li>
                    </ul>
                    <p v-if="!categories.length" class="mt-3 text-sm text-slate-500">Sin categorías.</p>
                </section>

                <section :class="cardClass" aria-labelledby="packages-title">
                    <h2 id="packages-title" class="text-lg font-bold text-slate-950">Paquetes y proveedores</h2>
                    <ul class="mt-3 space-y-3 text-sm">
                        <li v-for="item in packages" :key="item.id" class="rounded-2xl border border-slate-100 p-3">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <span class="font-semibold text-slate-900">{{ item.name }} · {{ money(item.price) }}</span>
                                <StatusBadge :status="item.is_paid ? 'paid' : 'pending'" />
                            </div>
                            <p class="mt-1 text-xs text-slate-500">{{ item.providers.map((provider) => `${provider.name} (${provider.category})`).join(', ') || 'Sin proveedores' }}</p>
                        </li>
                    </ul>
                    <p v-if="!packages.length" class="mt-3 text-sm text-slate-500">No ha elegido paquetes.</p>
                    <template v-if="purchases.length">
                        <h3 class="mt-5 text-sm font-bold text-slate-900">Compras de plan</h3>
                        <ul class="mt-2 space-y-1 text-xs text-slate-600">
                            <li v-for="purchase in purchases" :key="purchase.id">{{ purchase.date }} · {{ money(purchase.amount) }} · {{ purchase.is_paid ? 'pagada' : 'sin pagar' }}</li>
                        </ul>
                    </template>
                </section>
            </div>

            <section class="rounded-3xl border border-slate-200 bg-white shadow-sm" aria-labelledby="guests-title">
                <form class="flex flex-wrap items-center gap-3 border-b border-slate-100 p-4" role="search" @submit.prevent="applyFilters">
                    <h2 id="guests-title" class="mr-auto text-lg font-bold text-slate-950">Invitados · {{ summary.registered }}</h2>
                    <input v-model="form.guest_search" type="search" maxlength="100" placeholder="Buscar invitado…" aria-label="Buscar invitado" class="min-w-48 bg-slate-50" :class="controlClass" @input="searchSoon">
                    <select v-model="form.guest_status" aria-label="Filtrar por respuesta" class="bg-white font-semibold text-slate-700" :class="controlClass" @change="applyFilters">
                        <option value="">Todas las respuestas</option>
                        <option value="confirmed">Confirmados</option>
                        <option value="pending">Pendientes</option>
                        <option value="rejected">Rechazados</option>
                    </select>
                </form>
                <div class="overflow-x-auto">
                    <table class="w-full min-w-140 text-left text-sm">
                        <thead class="text-xs uppercase tracking-wide text-slate-500">
                            <tr><th class="px-4 py-3">Invitado</th><th class="px-4 py-3">Categoría</th><th class="px-4 py-3">Respuesta</th><th class="px-4 py-3">Lugar</th><th class="px-4 py-3">Asistió</th></tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            <tr v-for="guest in guests.data" :key="guest.id">
                                <td class="px-4 py-2.5 font-semibold text-slate-900">{{ guest.name }}</td>
                                <td class="px-4 py-2.5 text-slate-600">{{ guest.category ?? 'Sin categoría' }}</td>
                                <td class="px-4 py-2.5"><StatusBadge :status="guest.status" /></td>
                                <td class="px-4 py-2.5 text-slate-600">{{ guest.table ? `Mesa ${guest.table}, silla ${guest.seat}` : 'Sin lugar' }}</td>
                                <td class="px-4 py-2.5 text-slate-600">{{ guest.attended ? 'Sí' : 'No' }}</td>
                            </tr>
                            <tr v-if="!guests.data.length"><td colspan="5" class="px-4 py-8 text-center text-slate-500">{{ summary.registered ? 'Ningún invitado coincide con los filtros.' : 'Aún no hay invitados.' }}</td></tr>
                        </tbody>
                    </table>
                </div>
                <PageLinks :page="guests" label="Páginas de invitados" />
            </section>

            <section v-if="activities.length" :class="cardClass" aria-labelledby="activity-title">
                <h2 id="activity-title" class="text-lg font-bold text-slate-950">Actividad reciente</h2>
                <ul class="mt-3 divide-y divide-slate-100 text-sm">
                    <li v-for="activity in activities" :key="activity.id" class="flex flex-wrap justify-between gap-2 py-2">
                        <span class="text-slate-700">{{ activity.description }}</span>
                        <span class="text-xs tabular-nums text-slate-500">{{ activity.date }}</span>
                    </li>
                </ul>
            </section>
        </div>
    </AuthenticatedLayout>
</template>
