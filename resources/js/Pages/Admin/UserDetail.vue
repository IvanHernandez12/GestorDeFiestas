<script setup>
/**
 * @empresa Bigbitbyte
 * @autor Carlos González Laines
 * @creado 05/diciembre/2026
 * @modificado 05/diciembre/2026
 * @descripción Ficha de una cuenta para el superadministrador: datos, cobertura, compras y eventos.
 */

import { computed, ref } from 'vue';
import { Head, Link } from '@inertiajs/vue3';
import AccountEditor from '../../Components/AccountEditor.vue';
import AppIcon from '../../Components/AppIcon.vue';
import AuthenticatedLayout from '../../Layouts/AuthenticatedLayout.vue';
import StatusBadge from '../../Components/StatusBadge.vue';
import { phaseBadges, roleLabels, userListUrl } from '../../composables/adminView';
import { longDate, money, plural, searchable } from '../../composables/text';

const props = defineProps({
    account: { type: Object, required: true },
    quota: { type: Object, default: null },
    events: { type: Array, required: true },
    purchases: { type: Array, required: true },
    totals: { type: Object, required: true },
    venues: { type: Array, default: () => [] },
});

const isEditing = ref(false);
const search = ref('');
const phase = ref('');
const listUrl = userListUrl();
const phases = computed(() => [...new Set(props.events.map((event) => event.phase_label))]);
const visibleEvents = computed(() => props.events.filter((event) => (!phase.value || event.phase_label === phase.value)
    && searchable(`${event.name} ${event.category}`).includes(searchable(search.value))));
const stats = computed(() => [
    { label: 'Eventos', value: props.totals.events, icon: 'calendar' },
    { label: 'Invitados', value: props.totals.guests, detail: plural(props.totals.confirmed, 'confirmado'), icon: 'users' },
    { label: 'Pagado en planes', value: money(props.totals.plans_paid), icon: 'credit-card' },
    { label: 'Contratado con proveedores', value: money(props.totals.providers_paid), icon: 'wallet' },
]);

const controlClass = 'min-h-11 rounded-xl border border-slate-200 px-3 text-sm outline-none focus:border-blue-400 focus:ring-4 focus:ring-blue-50';
</script>

<template>
    <Head :title="account.name" />

    <AuthenticatedLayout>
        <div class="space-y-5">
            <Link :href="listUrl" class="inline-flex min-h-11 items-center gap-2 text-sm font-bold text-blue-700 hover:text-blue-900"><AppIcon name="arrow-left" :size="15" />Volver a usuarios</Link>

            <header class="flex flex-wrap items-start justify-between gap-4 rounded-3xl border border-slate-200 bg-white p-5 shadow-sm sm:p-7">
                <div class="min-w-0">
                    <p class="text-xs font-bold uppercase tracking-[0.16em] text-blue-600">{{ roleLabels[account.role] }}</p>
                    <h1 class="mt-1 text-3xl font-bold tracking-tight text-slate-950">{{ account.name }}</h1>
                    <p class="mt-2 break-all text-sm text-slate-600">{{ account.email }}</p>
                    <div class="mt-3 flex flex-wrap items-center gap-3 text-xs text-slate-500">
                        <StatusBadge :status="account.is_active ? 'success' : 'warning'" :label="account.is_active ? 'Activa' : 'Desactivada'" />
                        <span v-if="account.created_at">Registrada el {{ account.created_at }}</span>
                        <span v-if="quota">Plan {{ quota.plan }} · {{ quota.used }} de {{ quota.limit }} eventos en curso</span>
                    </div>
                </div>
                <button type="button" class="inline-flex min-h-11 items-center gap-2 rounded-xl bg-blue-600 px-5 text-sm font-bold text-white hover:bg-blue-700" @click="isEditing = true"><AppIcon name="edit" :size="15" />Editar cuenta</button>
            </header>

            <AccountEditor v-if="isEditing" :editor="{ mode: 'edit', user: account }" :venues="venues" @close="isEditing = false" />

            <section v-if="account.venue" class="rounded-3xl border border-slate-200 bg-white p-5 shadow-sm" aria-labelledby="venue-title">
                <h2 id="venue-title" class="text-lg font-bold text-slate-950">Salón administrado</h2>
                <dl class="mt-3 grid gap-4 text-sm sm:grid-cols-2 lg:grid-cols-3">
                    <div><dt class="text-xs text-slate-500">Salón</dt><dd class="font-semibold text-slate-900">{{ account.venue.name }}</dd></div>
                    <div><dt class="text-xs text-slate-500">Capacidad</dt><dd class="font-semibold text-slate-900">{{ plural(account.venue.capacity, 'persona') }}</dd></div>
                    <div><dt class="text-xs text-slate-500">Dirección</dt><dd class="font-semibold text-slate-900">{{ account.venue.address }}</dd></div>
                </dl>
            </section>

            <section v-if="account.provider" class="rounded-3xl border border-slate-200 bg-white p-5 shadow-sm" aria-labelledby="provider-title">
                <h2 id="provider-title" class="text-lg font-bold text-slate-950">Ficha de proveedor</h2>
                <dl class="mt-3 grid gap-4 text-sm sm:grid-cols-2 lg:grid-cols-3">
                    <div><dt class="text-xs text-slate-500">Nombre comercial</dt><dd class="font-semibold text-slate-900">{{ account.provider.name }}</dd></div>
                    <div><dt class="text-xs text-slate-500">Categoría</dt><dd class="font-semibold text-slate-900">{{ account.provider.category }}</dd></div>
                    <div><dt class="text-xs text-slate-500">Precio de referencia</dt><dd class="font-semibold text-slate-900">{{ money(account.provider.price) }}</dd></div>
                    <div><dt class="text-xs text-slate-500">Capacidad</dt><dd class="font-semibold text-slate-900">{{ account.provider.capacity ? plural(account.provider.capacity, 'persona') : 'Sin dato' }}</dd></div>
                    <div><dt class="text-xs text-slate-500">Contacto</dt><dd class="font-semibold text-slate-900">{{ account.provider.contact_info || 'Sin dato' }}</dd></div>
                    <div><dt class="text-xs text-slate-500">Publicación</dt><dd class="font-semibold text-slate-900">{{ account.provider.is_active ? 'Publicada' : 'Oculta' }} · en {{ plural(account.packages_count, 'paquete') }}</dd></div>
                    <div v-if="account.provider.description" class="sm:col-span-2 lg:col-span-3"><dt class="text-xs text-slate-500">Descripción</dt><dd class="text-slate-700">{{ account.provider.description }}</dd></div>
                </dl>
            </section>

            <template v-if="account.role !== 'provider' || events.length">
                <dl class="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
                    <div v-for="stat in stats" :key="stat.label" class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
                        <dt class="flex items-center gap-2 text-xs font-semibold text-slate-500"><AppIcon :name="stat.icon" :size="14" />{{ stat.label }}</dt>
                        <dd class="mt-1 text-2xl font-bold tabular-nums text-slate-950">{{ stat.value }}</dd>
                        <dd v-if="stat.detail" class="text-xs text-slate-500">{{ stat.detail }}</dd>
                    </div>
                </dl>

                <section class="rounded-3xl border border-slate-200 bg-white shadow-sm" aria-labelledby="events-title">
                    <div class="flex flex-wrap items-center gap-3 border-b border-slate-100 p-4">
                        <h2 id="events-title" class="mr-auto text-lg font-bold text-slate-950">Eventos · {{ events.length }}</h2>
                        <template v-if="events.length > 1">
                            <input v-model="search" type="search" placeholder="Buscar evento…" aria-label="Buscar evento" class="min-w-48 bg-slate-50" :class="controlClass">
                            <select v-model="phase" aria-label="Filtrar por etapa" class="bg-white font-semibold text-slate-700" :class="controlClass">
                                <option value="">Todas las etapas</option>
                                <option v-for="label in phases" :key="label" :value="label">{{ label }}</option>
                            </select>
                        </template>
                    </div>
                    <ul class="divide-y divide-slate-100">
                        <li v-for="event in visibleEvents" :key="event.id">
                            <Link :href="`/admin/users/${account.id}/events/${event.id}`" class="flex flex-wrap items-center gap-x-6 gap-y-2 px-4 py-3 hover:bg-blue-50/60">
                                <span class="min-w-56 flex-1">
                                    <span class="block font-semibold text-slate-900">{{ event.name }}</span>
                                    <span class="block text-xs text-slate-500">{{ event.category }} · {{ longDate(event.event_date) }} · {{ event.venue ?? 'Sin salón' }}</span>
                                </span>
                                <span class="text-xs text-slate-600">{{ event.guests_count }} de {{ event.guest_count }} invitados · {{ plural(event.confirmed_count, 'confirmado') }}</span>
                                <span class="text-xs text-slate-600">Plan {{ event.plan }} · {{ money(event.total_budget) }}</span>
                                <StatusBadge :status="phaseBadges[event.phase]" :label="event.phase_label" />
                                <AppIcon name="chevron-right" :size="16" class="text-slate-400" />
                            </Link>
                        </li>
                    </ul>
                    <p v-if="!visibleEvents.length" class="px-4 py-8 text-center text-sm text-slate-500">{{ events.length ? 'Ningún evento coincide.' : 'Esta cuenta aún no tiene eventos.' }}</p>
                </section>

                <section v-if="purchases.length" class="rounded-3xl border border-slate-200 bg-white p-5 shadow-sm" aria-labelledby="purchases-title">
                    <h2 id="purchases-title" class="text-lg font-bold text-slate-950">Compras de planes</h2>
                    <ul class="mt-3 divide-y divide-slate-100 text-sm">
                        <li v-for="purchase in purchases" :key="purchase.id" class="flex flex-wrap justify-between gap-2 py-2.5">
                            <span class="text-slate-700"><strong class="font-semibold text-slate-900">Plan {{ purchase.plan }}</strong> · {{ purchase.event }}</span>
                            <span class="tabular-nums text-slate-600">{{ purchase.date }} · {{ money(purchase.amount) }}</span>
                        </li>
                    </ul>
                </section>
            </template>
        </div>
    </AuthenticatedLayout>
</template>
