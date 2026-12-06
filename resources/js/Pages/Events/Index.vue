<script setup>
/**
 * @empresa Bigbitbyte
 * @autor Ivan Hernandez Hinojosa
 * @creado 24/noviembre/2026
 * @modificado 02/diciembre/2026
 * @descripción Muestra el dashboard con los eventos del organizador.
 */

import { computed, onBeforeUnmount, onMounted, ref, watch } from 'vue';
import { Head, Link, usePage } from '@inertiajs/vue3';
import AppIcon from '../../Components/AppIcon.vue';
import AuthenticatedLayout from '../../Layouts/AuthenticatedLayout.vue';
import StatusBadge from '../../Components/StatusBadge.vue';
import AnimatedNumber from '../../Components/AnimatedNumber.vue';

const props = defineProps({
    events: {
        type: Array,
        default: () => [],
    },
    pastEvents: {
        type: Array,
        default: () => [],
    },
});
const page = usePage();
const quota = computed(() => page.props.eventQuota ?? null);
const blockedEvent = computed(() => (quota.value?.canCreate === false ? page.props.activeEvent : null));
const showPastEvents = ref(false);
const searchQuery = ref('');
const statusFilter = ref('all');
const sortBy = ref('recent');
const storedView = typeof window !== 'undefined' ? window.localStorage.getItem('events-view') : null;
const viewMode = ref(storedView === 'list' ? 'list' : 'grid');
const searchInput = ref(null);
const statusFilters = [
    { value: 'all', label: 'Todos' },
    { value: 'upcoming', label: 'Próximos' },
    { value: 'today', label: 'Hoy' },
    { value: 'completed', label: 'Finalizados' },
];

function formatDate(value) {
    if (!value) {
        return 'Fecha pendiente';
    }

    const date = new Date(`${String(value).slice(0, 10)}T12:00:00`);

    return new Intl.DateTimeFormat('es-MX', {
        day: 'numeric',
        month: 'long',
        year: 'numeric',
    }).format(date);
}

function eventDateParts(value) {
    if (!value) {
        return null;
    }

    const date = new Date(`${String(value).slice(0, 10)}T12:00:00`);

    return {
        day: date.getDate(),
        month: new Intl.DateTimeFormat('es-MX', { month: 'short' }).format(date).replace('.', ''),
    };
}

function formatCurrency(value) {
    return new Intl.NumberFormat('es-MX', {
        style: 'currency',
        currency: 'MXN',
        maximumFractionDigits: 0,
    }).format(Number(value ?? 0));
}

function todayKey() {
    const date = new Date();

    return [date.getFullYear(), String(date.getMonth() + 1).padStart(2, '0'), String(date.getDate()).padStart(2, '0')].join('-');
}

function eventStatus(event) {
    const eventDate = String(event.event_date ?? '').slice(0, 10);
    const today = todayKey();

    if (event.phase === 'event_day') {
        return 'today';
    }

    if (event.phase && event.phase !== 'planning') {
        return 'completed';
    }

    if (!eventDate) {
        return 'planning';
    }

    if (eventDate < today) {
        return 'completed';
    }

    if (eventDate === today) {
        return 'today';
    }

    const days = Math.ceil((new Date(`${eventDate}T12:00:00`) - new Date(`${today}T12:00:00`)) / 86400000);

    return days <= 30 ? 'upcoming' : 'planning';
}

const eventStats = computed(() => ({
    total: props.events.length,
    upcoming: props.events.filter((event) => ['upcoming', 'today'].includes(eventStatus(event))).length,
    guests: props.events.reduce((total, event) => total + Number(event.guest_count ?? 0), 0),
    budget: props.events.reduce((total, event) => total + Number(event.total_budget ?? 0), 0),
}));

const filteredEvents = computed(() => {
    const query = searchQuery.value.trim().toLowerCase();
    const events = props.events.filter((event) => {
        if (statusFilter.value !== 'all') {
            const status = eventStatus(event);
            const matchesStatus = statusFilter.value === 'upcoming'
                ? ['upcoming', 'planning'].includes(status)
                : status === statusFilter.value;

            if (!matchesStatus) {
                return false;
            }
        }

        if (!query) {
            return true;
        }

        return [event.name, event.category, event.venue?.name, `EVT-${String(event.id).padStart(6, '0')}`]
            .filter(Boolean)
            .some((value) => String(value).toLowerCase().includes(query));
    });

    return [...events].sort((first, second) => {
        if (sortBy.value === 'date') {
            return String(first.event_date ?? '9999-12-31').localeCompare(String(second.event_date ?? '9999-12-31'));
        }

        if (sortBy.value === 'name') {
            return String(first.name).localeCompare(String(second.name), 'es');
        }

        if (sortBy.value === 'budget') {
            return Number(second.total_budget ?? 0) - Number(first.total_budget ?? 0);
        }

        return Number(second.id) - Number(first.id);
    });
});

const statusCounts = computed(() => {
    const counts = { all: props.events.length, upcoming: 0, today: 0, completed: 0, planning: 0 };

    props.events.forEach((event) => {
        const status = eventStatus(event);
        counts[status] = (counts[status] ?? 0) + 1;
        counts.upcoming += status === 'upcoming' || status === 'planning' ? 1 : 0;
    });

    return counts;
});

const hasActiveFilters = computed(() => searchQuery.value.trim() !== '' || statusFilter.value !== 'all' || sortBy.value !== 'recent');

const activeFilterChips = computed(() => {
    const chips = [];

    if (searchQuery.value.trim()) {
        chips.push({ key: 'search', label: `Búsqueda: “${searchQuery.value.trim()}”` });
    }

    if (statusFilter.value !== 'all') {
        chips.push({ key: 'status', label: statusFilters.find((filter) => filter.value === statusFilter.value)?.label ?? statusFilter.value });
    }

    if (sortBy.value !== 'recent') {
        const labels = { date: 'Fecha de evento', name: 'Nombre A–Z', budget: 'Mayor presupuesto' };
        chips.push({ key: 'sort', label: `Orden: ${labels[sortBy.value] ?? sortBy.value}` });
    }

    return chips;
});

const eventGridClass = computed(() => viewMode.value === 'grid'
    ? 'stagger-cards relative grid gap-5 md:grid-cols-2 xl:grid-cols-3'
    : 'stagger-cards relative grid gap-4');

function removeFilter(key) {
    if (key === 'search') {
        searchQuery.value = '';
    } else if (key === 'status') {
        statusFilter.value = 'all';
    } else if (key === 'sort') {
        sortBy.value = 'recent';
    }
}

function resetFilters() {
    searchQuery.value = '';
    statusFilter.value = 'all';
    sortBy.value = 'recent';
}

function focusSearchShortcut(event) {
    const tag = document.activeElement?.tagName;
    const typing = ['INPUT', 'TEXTAREA', 'SELECT'].includes(tag) || document.activeElement?.isContentEditable;

    if (event.key === '/' && !typing) {
        event.preventDefault();
        searchInput.value?.focus();
    }
}

watch(viewMode, (mode) => {
    if (typeof window !== 'undefined') {
        window.localStorage.setItem('events-view', mode);
    }
});

onMounted(() => {
    document.addEventListener('keydown', focusSearchShortcut);
});

onBeforeUnmount(() => {
    document.removeEventListener('keydown', focusSearchShortcut);
});

function countdownLabel(event) {
    const eventDate = String(event.event_date ?? '').slice(0, 10);

    if (!eventDate) {
        return 'Fecha pendiente';
    }

    const difference = Math.ceil((new Date(`${eventDate}T12:00:00`) - new Date(`${todayKey()}T12:00:00`)) / 86400000);

    if (difference < 0) {
        return `Hace ${Math.abs(difference)} ${Math.abs(difference) === 1 ? 'día' : 'días'}`;
    }

    if (difference === 0) {
        return 'Es hoy';
    }

    return `Faltan ${difference} ${difference === 1 ? 'día' : 'días'}`;
}
</script>

<template>
    <Head title="Mis eventos" />

    <AuthenticatedLayout>
        <section class="space-y-9">
            <div class="relative isolate flex flex-col justify-between gap-7 overflow-hidden rounded-3xl border border-blue-100/80 bg-white px-6 py-8 shadow-loom sm:px-10 sm:py-10 lg:flex-row lg:items-end">
                <div class="hero-dots pointer-events-none absolute inset-0 -z-10" aria-hidden="true"></div>
                <div class="animate-soft-pulse pointer-events-none absolute -right-24 -top-28 -z-10 size-80 rounded-full bg-gradient-to-br from-blue-200/60 via-sky-100/50 to-violet-200/40 blur-3xl" aria-hidden="true"></div>
                <div class="max-w-2xl">
                    <span class="inline-flex items-center gap-2 rounded-full border border-blue-100 bg-blue-50 px-3 py-1.5 text-xs font-semibold text-blue-700">
                        <span class="relative flex size-2" aria-hidden="true">
                            <span class="absolute inline-flex size-full animate-ping rounded-full bg-blue-400 opacity-60 motion-reduce:hidden"></span>
                            <span class="relative inline-flex size-2 rounded-full bg-blue-500"></span>
                        </span>
                        {{ eventStats.upcoming ? `${eventStats.upcoming} ${eventStats.upcoming === 1 ? 'evento próximo' : 'eventos próximos'}` : 'Gestión de eventos' }}
                    </span>
                    <h1 class="mt-5 max-w-2xl text-4xl font-bold leading-[1.08] tracking-tight text-slate-950 sm:text-5xl">
                        Organiza tu evento <span class="bg-gradient-to-r from-blue-600 via-sky-500 to-violet-500 bg-clip-text text-transparent">de principio a fin.</span>
                    </h1>
                    <p class="mt-4 max-w-xl text-base leading-7 text-slate-600">Crea el evento, recibe recomendaciones de proveedores, gestiona invitados y comparte invitaciones con QR.</p>
                    <p v-if="quota" class="mt-3 text-sm font-semibold text-slate-700">Plan {{ quota.plan }}: {{ quota.used }} de {{ quota.limit }} {{ quota.limit === 1 ? 'evento activo' : 'eventos activos' }} · <Link href="/plans" class="text-blue-700 hover:underline">Ver planes</Link></p>
                </div>
                <Link :href="blockedEvent ? `/events/${blockedEvent.id}` : '/events/create'" class="btn-sheen group inline-flex min-h-12 shrink-0 items-center justify-center gap-2.5 self-start rounded-xl bg-blue-600 px-6 py-3 text-sm font-bold text-white shadow-pill transition-all duration-200 hover:-translate-y-0.5 hover:bg-blue-700 hover:shadow-lg hover:shadow-blue-600/30 focus:outline-none focus:ring-4 focus:ring-blue-200 active:translate-y-0 active:scale-[.98] lg:self-auto">
                    <AppIcon :name="blockedEvent ? 'calendar' : 'plus'" :size="18" :stroke-width="2" />
                    {{ blockedEvent ? 'Ir a mi evento en curso' : events.length ? 'Crear otro evento' : 'Iniciar evento' }}
                    <AppIcon name="arrow-right" :size="16" class="transition-transform duration-200 group-hover:translate-x-0.5" />
                </Link>
            </div>

            <section class="stagger-cards grid gap-4 sm:grid-cols-2 xl:grid-cols-4" aria-label="Resumen de eventos">
                <button type="button" class="group relative overflow-hidden rounded-2xl border bg-white p-5 text-left shadow-sm transition-all duration-200 hover:-translate-y-0.5 hover:shadow-md" :class="statusFilter === 'all' ? 'border-blue-300 ring-4 ring-blue-50' : 'border-slate-200 hover:border-blue-200'" :aria-pressed="statusFilter === 'all'" @click="statusFilter = 'all'">
                    <span class="absolute inset-x-0 top-0 h-1 bg-gradient-to-r from-blue-500 to-sky-400" aria-hidden="true"></span>
                    <div class="flex items-center justify-between">
                        <p class="text-sm font-semibold text-slate-500">Eventos</p>
                        <span class="grid size-9 place-items-center rounded-xl bg-blue-50 text-blue-600 transition-transform duration-200 group-hover:scale-110"><AppIcon name="calendar" :size="17" /></span>
                    </div>
                    <p class="mt-2 text-3xl font-extrabold tracking-tight tabular-nums text-slate-950"><AnimatedNumber :value="eventStats.total" :duration="900" /></p>
                    <p class="mt-1 text-xs font-medium text-slate-500">Ver todos</p>
                </button>
                <button type="button" class="group relative overflow-hidden rounded-2xl border bg-white p-5 text-left shadow-sm transition-all duration-200 hover:-translate-y-0.5 hover:shadow-md" :class="statusFilter === 'upcoming' ? 'border-violet-300 ring-4 ring-violet-50' : 'border-slate-200 hover:border-violet-200'" :aria-pressed="statusFilter === 'upcoming'" @click="statusFilter = 'upcoming'">
                    <span class="absolute inset-x-0 top-0 h-1 bg-gradient-to-r from-violet-500 to-fuchsia-400" aria-hidden="true"></span>
                    <div class="flex items-center justify-between">
                        <p class="text-sm font-semibold text-slate-500">Próximos</p>
                        <span class="grid size-9 place-items-center rounded-xl bg-violet-50 text-violet-600 transition-transform duration-200 group-hover:scale-110"><AppIcon name="clock" :size="17" /></span>
                    </div>
                    <p class="mt-2 text-3xl font-extrabold tracking-tight tabular-nums text-slate-950"><AnimatedNumber :value="eventStats.upcoming" :duration="900" /></p>
                    <p class="mt-1 text-xs font-medium text-slate-500">Filtrar próximos</p>
                </button>
                <article class="relative overflow-hidden rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                    <span class="absolute inset-x-0 top-0 h-1 bg-gradient-to-r from-emerald-500 to-teal-400" aria-hidden="true"></span>
                    <div class="flex items-center justify-between">
                        <p class="text-sm font-semibold text-slate-500">Invitados</p>
                        <span class="grid size-9 place-items-center rounded-xl bg-emerald-50 text-emerald-600"><AppIcon name="users" :size="17" /></span>
                    </div>
                    <p class="mt-2 text-3xl font-extrabold tracking-tight tabular-nums text-slate-950"><AnimatedNumber :value="eventStats.guests" /></p>
                    <p class="mt-1 text-xs font-medium text-slate-500">En todos tus eventos</p>
                </article>
                <article class="relative overflow-hidden rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                    <span class="absolute inset-x-0 top-0 h-1 bg-gradient-to-r from-amber-500 to-orange-400" aria-hidden="true"></span>
                    <div class="flex items-center justify-between">
                        <p class="text-sm font-semibold text-slate-500">Presupuesto</p>
                        <span class="grid size-9 place-items-center rounded-xl bg-amber-50 text-amber-600"><AppIcon name="wallet" :size="17" /></span>
                    </div>
                    <p class="mt-2 truncate text-3xl font-extrabold tracking-tight tabular-nums text-slate-950" :title="formatCurrency(eventStats.budget)"><AnimatedNumber :value="eventStats.budget" prefix="$" /></p>
                    <p class="mt-1 text-xs font-medium text-slate-500">MXN acumulado</p>
                </article>
            </section>

            <div class="flex flex-wrap items-center justify-between gap-3">
                <h2 class="text-xl font-bold tracking-tight text-slate-950">Tus eventos</h2>
                <p class="text-sm text-slate-500">{{ filteredEvents.length }} de {{ events.length }} {{ events.length === 1 ? 'evento' : 'eventos' }}</p>
            </div>

            <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
                <div class="flex flex-col gap-3 xl:flex-row xl:items-center xl:justify-between">
                    <div class="relative min-w-0 flex-1 xl:max-w-sm">
                        <AppIcon name="search" :size="16" class="pointer-events-none absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400" />
                        <input ref="searchInput" v-model="searchQuery" type="search" aria-label="Buscar eventos" placeholder="Buscar por nombre, salón o folio…" @keydown.esc.prevent="searchQuery = ''; $event.target.blur()" class="w-full rounded-xl border border-slate-200 bg-slate-50 py-2.5 pl-10 pr-10 text-sm text-slate-900 outline-none transition placeholder:text-slate-400 focus:border-blue-400 focus:bg-white focus:ring-4 focus:ring-blue-50">
                        <kbd class="pointer-events-none absolute right-3 top-1/2 hidden -translate-y-1/2 rounded border border-slate-200 bg-white px-1.5 py-0.5 text-[10px] font-bold text-slate-400 sm:block">/</kbd>
                    </div>
                    <div class="flex flex-wrap items-center gap-1.5" role="group" aria-label="Filtrar eventos por estado">
                        <button v-for="filter in statusFilters" :key="filter.value" type="button" class="inline-flex items-center gap-1.5 rounded-lg px-3 py-2 text-xs font-bold transition active:scale-[.98]" :class="statusFilter === filter.value ? 'bg-blue-600 text-white shadow-sm shadow-blue-200' : 'bg-slate-50 text-slate-600 hover:bg-slate-100 hover:text-slate-900'" :aria-pressed="statusFilter === filter.value" @click="statusFilter = filter.value">
                            {{ filter.label }}
                            <span class="rounded-full px-1.5 py-0.5 text-[10px] tabular-nums" :class="statusFilter === filter.value ? 'bg-white/20 text-white' : 'bg-white text-slate-500'">{{ statusCounts[filter.value] ?? 0 }}</span>
                        </button>
                    </div>
                    <div class="flex flex-wrap items-center gap-2">
                        <label for="event-sort" class="text-xs font-semibold text-slate-500">Ordenar</label>
                        <select id="event-sort" v-model="sortBy" class="rounded-xl border border-slate-200 bg-white px-3 py-2.5 text-xs font-semibold text-slate-700 outline-none transition focus:border-blue-400 focus:ring-4 focus:ring-blue-50">
                            <option value="recent">Más recientes</option>
                            <option value="date">Fecha de evento</option>
                            <option value="name">Nombre A–Z</option>
                            <option value="budget">Mayor presupuesto</option>
                        </select>
                        <div class="ml-1 flex rounded-xl border border-slate-200 bg-slate-50 p-1" role="group" aria-label="Vista de eventos">
                            <button type="button" class="grid size-8 place-items-center rounded-lg transition" :class="viewMode === 'grid' ? 'bg-white text-blue-600 shadow-sm' : 'text-slate-400 hover:text-slate-700'" aria-label="Vista de cuadrícula" :aria-pressed="viewMode === 'grid'" @click="viewMode = 'grid'">
                                <AppIcon name="layout-grid" :size="15" />
                            </button>
                            <button type="button" class="grid size-8 place-items-center rounded-lg transition" :class="viewMode === 'list' ? 'bg-white text-blue-600 shadow-sm' : 'text-slate-400 hover:text-slate-700'" aria-label="Vista de lista" :aria-pressed="viewMode === 'list'" @click="viewMode = 'list'">
                                <AppIcon name="menu" :size="15" />
                            </button>
                        </div>
                    </div>
                </div>
                <div v-if="hasActiveFilters" class="mt-3 flex flex-wrap items-center gap-2 border-t border-slate-100 pt-3">
                    <span class="text-xs font-semibold text-slate-500">Filtros activos:</span>
                    <button v-for="chip in activeFilterChips" :key="chip.key" type="button" class="inline-flex items-center gap-1 rounded-full bg-blue-50 px-2.5 py-1 text-xs font-bold text-blue-700 transition hover:bg-blue-100" :aria-label="`Quitar filtro ${chip.label}`" @click="removeFilter(chip.key)">
                        {{ chip.label }}
                        <AppIcon name="x" :size="11" :stroke-width="2.5" />
                    </button>
                    <button type="button" class="ml-auto text-xs font-bold text-slate-500 transition hover:text-slate-800" @click="resetFilters">Limpiar todo</button>
                </div>
            </div>

            <TransitionGroup v-if="filteredEvents.length" name="card" tag="div" :class="eventGridClass">
                <article v-for="event in filteredEvents" :key="event.id" class="group relative flex flex-col overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm shadow-slate-200/60 transition-all duration-300 hover:-translate-y-1 hover:border-blue-200 hover:shadow-xl hover:shadow-blue-950/5">
                    <div class="h-1 w-full bg-gradient-to-r from-blue-500 via-sky-400 to-transparent opacity-0 transition-opacity duration-300 group-hover:opacity-100"></div>
                    <div class="flex flex-1 flex-col p-5 sm:p-6">
                        <div class="flex items-start justify-between gap-3">
                            <span class="inline-flex items-center gap-1.5 rounded-full bg-blue-50 px-2.5 py-1.5 text-xs font-bold text-blue-700">
                                <AppIcon name="ticket" :size="13" />
                                {{ event.category }}
                            </span>
                            <StatusBadge :status="eventStatus(event)" show-icon />
                        </div>
                        <Link :href="`/events/${event.id}`" class="mt-4 flex items-start gap-4 rounded-xl">
                            <span class="flex w-14 shrink-0 flex-col overflow-hidden rounded-xl border border-slate-200 bg-white text-center shadow-sm transition-colors duration-200 group-hover:border-blue-200" aria-hidden="true">
                                <span class="py-0.5 text-[10px] font-bold uppercase tracking-wider text-white" :class="eventStatus(event) === 'completed' ? 'bg-slate-400' : eventStatus(event) === 'today' ? 'bg-rose-500' : 'bg-blue-600'">{{ eventDateParts(event.event_date)?.month ?? '—' }}</span>
                                <span class="py-1 text-xl font-extrabold tabular-nums text-slate-900">{{ eventDateParts(event.event_date)?.day ?? '?' }}</span>
                            </span>
                            <h3 class="line-clamp-2 min-h-14 text-lg font-bold leading-7 tracking-tight text-slate-950 transition-colors duration-200 group-hover:text-blue-700">{{ event.name }}</h3>
                        </Link>

                        <div class="mt-5 space-y-3 border-t border-slate-100 pt-5 text-sm">
                            <div class="flex items-center justify-between gap-3 text-slate-600">
                                <span class="inline-flex min-w-0 items-center gap-2.5">
                                    <AppIcon name="calendar" :size="17" class="shrink-0 text-blue-500" />
                                    <span class="truncate">{{ formatDate(event.event_date) }}</span>
                                </span>
                                <span class="shrink-0 text-xs font-semibold" :class="eventStatus(event) === 'today' ? 'text-rose-600' : 'text-slate-400'">{{ countdownLabel(event) }}</span>
                            </div>
                            <div class="flex items-center gap-2.5 text-slate-600">
                                <AppIcon name="map-pin" :size="17" class="shrink-0 text-blue-500" />
                                <span class="truncate">{{ event.venue?.name ?? 'Salón por definir' }}</span>
                            </div>
                            <div class="flex items-center justify-between gap-3 text-slate-600">
                                <span class="inline-flex items-center gap-2.5">
                                    <AppIcon name="users" :size="17" class="shrink-0 text-blue-500" />
                                    {{ new Intl.NumberFormat('es-MX').format(event.guest_count ?? 0) }} invitados
                                </span>
                                <span class="inline-flex items-center gap-1.5 font-semibold text-slate-800">
                                    <AppIcon name="wallet" :size="15" class="text-slate-400" />
                                    {{ Number(event.total_budget) > 0 ? formatCurrency(event.total_budget) : '—' }}
                                </span>
                            </div>
                        </div>

                        <div class="mt-auto flex items-center justify-between gap-3 border-t border-slate-100 pt-4">
                            <span class="text-[11px] font-semibold uppercase tracking-wide text-slate-400">Folio EVT-{{ String(event.id).padStart(6, '0') }}</span>
                            <div class="flex items-center gap-2">
                                <Link :href="`/events/${event.id}`" class="group/link inline-flex items-center gap-1.5 rounded-lg bg-slate-900 px-3 py-2 text-xs font-bold text-white transition-all duration-200 hover:bg-blue-600 active:scale-[.97]">
                                    Ver detalle
                                    <AppIcon name="arrow-right" :size="14" class="transition-transform duration-200 group-hover/link:translate-x-0.5" />
                                </Link>
                            </div>
                        </div>
                    </div>
                </article>
            </TransitionGroup>

            <div v-else-if="events.length" class="rounded-3xl border border-dashed border-slate-300 bg-white px-6 py-14 text-center shadow-sm sm:px-12">
                <span class="mx-auto grid size-16 place-items-center rounded-3xl bg-slate-100 text-slate-500">
                    <AppIcon name="search" :size="28" :stroke-width="1.6" />
                </span>
                <h3 class="mt-5 text-xl font-bold text-slate-950">No encontramos eventos con esos filtros</h3>
                <p class="mx-auto mt-2 max-w-md text-sm leading-6 text-slate-500">Prueba con otro término de búsqueda o limpia los filtros para ver todos tus eventos.</p>
                <button type="button" class="mt-6 inline-flex min-h-12 items-center justify-center gap-2 rounded-xl bg-slate-900 px-6 py-3 text-sm font-bold text-white transition-all duration-200 hover:-translate-y-0.5 hover:bg-slate-800 active:translate-y-0 active:scale-[.98]" @click="resetFilters">
                    Limpiar filtros
                </button>
            </div>

            <div v-else class="rounded-3xl border border-dashed border-slate-300 bg-white px-6 py-14 text-center shadow-sm sm:px-12">
                <span class="mx-auto grid size-16 place-items-center rounded-3xl bg-blue-50 text-blue-600 animate-float">
                    <AppIcon name="calendar" :size="30" :stroke-width="1.6" />
                </span>
                <h3 class="mt-5 text-xl font-bold text-slate-950">Tu próximo gran evento comienza aquí</h3>
                <p class="mx-auto mt-2 max-w-md text-sm leading-6 text-slate-500">No tienes un evento en curso. Empieza uno gratis y amplíalo cuando lo necesites.</p>
                <Link href="/events/create" class="group mt-6 inline-flex min-h-12 items-center justify-center gap-2 rounded-xl bg-blue-600 px-6 py-3 text-sm font-bold text-white shadow-pill transition-all duration-200 hover:-translate-y-0.5 hover:bg-blue-700 active:translate-y-0 active:scale-[.98]">
                    <AppIcon name="plus" :size="17" :stroke-width="2" />
                    Iniciar evento
                    <AppIcon name="arrow-right" :size="15" class="transition-transform duration-200 group-hover:translate-x-0.5" />
                </Link>
            </div>

            <section v-if="pastEvents.length" class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                <button type="button" class="flex w-full items-center justify-between gap-3 text-left" :aria-expanded="showPastEvents" aria-controls="past-events" @click="showPastEvents = !showPastEvents">
                    <span class="inline-flex items-center gap-3">
                        <span class="grid size-10 place-items-center rounded-xl bg-slate-100 text-slate-600"><AppIcon name="archive" :size="18" /></span>
                        <span><span class="block text-base font-bold text-slate-950">Ver eventos pasados</span><span class="block text-sm text-slate-500">{{ pastEvents.length }} en consulta · solo lectura</span></span>
                    </span>
                    <AppIcon name="chevron-down" :size="18" class="text-slate-500 transition-transform" :class="showPastEvents ? 'rotate-180' : ''" />
                </button>
                <ul v-if="showPastEvents" id="past-events" class="mt-4 divide-y divide-slate-100 border-t border-slate-100">
                    <li v-for="event in pastEvents" :key="event.id" class="flex flex-wrap items-center justify-between gap-3 py-4">
                        <div>
                            <p class="font-bold text-slate-900">{{ event.name }}</p>
                            <p class="text-sm text-slate-500">{{ formatDate(event.event_date) }} · disponible hasta el {{ formatDate(event.available_until) }}</p>
                        </div>
                        <div class="flex gap-2">
                            <a v-if="event.permissions.viewPhotos && event.photos_count" :href="`/events/${event.id}/photos.zip`" class="inline-flex min-h-10 items-center gap-2 rounded-lg border border-slate-200 px-3 text-xs font-bold text-slate-700 hover:border-blue-200 hover:text-blue-700"><AppIcon name="image" :size="14" /> Descargar fotos</a>
                            <Link :href="`/events/${event.id}`" class="inline-flex min-h-10 items-center gap-2 rounded-lg bg-slate-900 px-3 text-xs font-bold text-white hover:bg-blue-600">Ver asistencia <AppIcon name="arrow-right" :size="14" /></Link>
                        </div>
                    </li>
                </ul>
            </section>
        </section>

    </AuthenticatedLayout>
</template>
