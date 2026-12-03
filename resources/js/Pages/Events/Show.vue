<script setup>
/**
 * @empresa Bigbitbyte
 * @autor Ivan Hernandez Hinojosa
 * @creado 24/noviembre/2026
 * @modificado 26/noviembre/2026
 * @descripción Muestra el detalle del evento y sus pestañas de gestión.
 */

import { computed, nextTick, onMounted, ref, watch } from 'vue';
import { Head, Link } from '@inertiajs/vue3';
import QrcodeVue from 'qrcode.vue';
import AppIcon from '../../Components/AppIcon.vue';
import AuthenticatedLayout from '../../Layouts/AuthenticatedLayout.vue';
import LoadingSpinner from '../../Components/LoadingSpinner.vue';
import StatusBadge from '../../Components/StatusBadge.vue';
import TableCanvas from '../../Components/TableCanvas.vue';
import { notify } from '../../composables/useToast';

const props = defineProps({
    event: {
        type: Object,
        required: true,
    },
});

function eventGuestCategories(event) {
    const categories = event.guest_categories ?? event.guestCategories;

    return Array.isArray(categories) ? categories : [];
}

const editableTables = ref([...(props.event.tables ?? [])]);
const editableSpaces = ref([...(props.event.event_spaces ?? props.event.eventSpaces ?? [])]);

watch(
    () => props.event.tables,
    (tables) => {
        editableTables.value = [...(tables ?? [])];
    },
);

watch(
    () => props.event.event_spaces ?? props.event.eventSpaces,
    (spaces) => {
        editableSpaces.value = [...(spaces ?? [])];
    },
);

const tabs = ['Invitados', 'Salón', 'QR', 'Seguimiento', 'Evento', 'Info'];
const activeTab = ref('Salón');
const tabButtons = ref([]);
const guests = ref([]);
const guestCategories = ref(eventGuestCategories(props.event));
const selectedGuest = ref(null);
const isLoadingGuests = ref(false);
const isAddingGuest = ref(false);
const isCreatingCategory = ref(false);
const isCategoryFormVisible = ref(false);
const newCategoryName = ref('');
const guestSuccess = ref('');
const guestError = ref('');
const invitationSuccess = ref('');
const invitationError = ref('');
const isSendingInvitation = ref(false);
const invitationQrRef = ref(null);
const photos = ref([]);
const guestForm = ref({ name: '', email: '', category_id: '' });
const photoInput = ref(null);
const guestSearch = ref('');
const guestStatusFilter = ref('all');
const guestCategoryFilter = ref('all');
const guestStatusFilters = [
    { value: 'all', label: 'Todos' },
    { value: 'confirmed', label: 'Confirmados' },
    { value: 'pending', label: 'Pendientes' },
    { value: 'rejected', label: 'Rechazados' },
];

<<<<<<< HEAD
=======
const guestCategories = computed(() => props.event.guest_categories ?? props.event.guestCategories ?? []);
>>>>>>> 238c28fad65b898e29cabcef717df11e75acda3e
const guestCountsByCategory = computed(() => guests.value.reduce((counts, guest) => {
    const categoryId = guest.category_id;

    counts[categoryId] = (counts[categoryId] ?? 0) + 1;

    return counts;
}, {}));

watch(
    () => props.event.guest_categories ?? props.event.guestCategories,
    () => {
        guestCategories.value = eventGuestCategories(props.event);
    },
);
const selectedGuestQrValue = computed(() => selectedGuest.value?.qr_token ?? '');
const guestStatusCounts = computed(() => guests.value.reduce((counts, guest) => {
    const status = guest.invitation_status ?? 'pending';
    counts.all += 1;
    counts[status] = (counts[status] ?? 0) + 1;

    return counts;
}, { all: 0, confirmed: 0, pending: 0, rejected: 0 }));
const guestResponseStats = computed(() => {
    const total = guests.value.length;
    const confirmed = guestStatusCounts.value.confirmed ?? 0;

    return {
        total,
        confirmed,
        percent: total > 0 ? Math.round((confirmed / total) * 100) : 0,
    };
});
const filteredGuests = computed(() => {
    const query = guestSearch.value.trim().toLowerCase();

    return guests.value.filter((guest) => {
        const status = guest.invitation_status ?? 'pending';
        const categoryId = String(guest.category_id ?? '');

        if (guestStatusFilter.value !== 'all' && status !== guestStatusFilter.value) {
            return false;
        }

        if (guestCategoryFilter.value !== 'all' && categoryId !== String(guestCategoryFilter.value)) {
            return false;
        }

        if (!query) {
            return true;
        }

        return [guest.name, guest.email, guest.category?.name, `Mesa ${guest.table?.table_number ?? ''}`]
            .filter(Boolean)
            .some((value) => String(value).toLowerCase().includes(query));
    });
});

function guestInvitationUrl(guest) {
    return `${window.location.origin}/invitacion/${guest.qr_token}`;
}

function exportGuestsCsv() {
    const rows = filteredGuests.value.map((guest) => [
        guest.name,
        guest.email ?? '',
        guest.category?.name ?? '',
        guest.invitation_status ?? 'pending',
        guest.table?.table_number ?? '',
        guest.seat_number ?? '',
        guest.qr_token ?? '',
    ]);
    const header = ['Nombre', 'Correo', 'Categoría', 'Estatus', 'Mesa', 'Silla', 'Token QR'];
    const csv = [header, ...rows]
        .map((row) => row.map((value) => `"${String(value).replaceAll('"', '""')}"`).join(','))
        .join(String.fromCharCode(10));
    const blob = new Blob([`﻿${csv}`], { type: 'text/csv;charset=utf-8;' });
    const url = window.URL.createObjectURL(blob);
    const anchor = document.createElement('a');

    anchor.href = url;
    anchor.download = `invitados-evento-${props.event.id}.csv`;
    anchor.click();
    window.URL.revokeObjectURL(url);
    notify.success('Lista exportada', `${filteredGuests.value.length} invitados en el archivo CSV.`);
}
const invitationUrl = computed(() => selectedGuest.value
    ? `${window.location.origin}/invitacion/${selectedGuest.value.qr_token}`
    : '');
const eventQrValue = computed(() => props.event.public_uuid ?? `EVT-${props.event.id}`);
const eventCountdown = computed(() => {
    if (!props.event.event_date) {
        return 'Fecha pendiente';
    }

    const eventDate = new Date(`${String(props.event.event_date).slice(0, 10)}T12:00:00`);
    const today = new Date();
    today.setHours(0, 0, 0, 0);
    const days = Math.ceil((eventDate - today) / 86400000);

    if (days < 0) {
        return 'Evento finalizado';
    }

    if (days === 0) {
        return 'Hoy es el gran día';
    }

    return `Faltan ${days} ${days === 1 ? 'día' : 'días'}`;
});

function selectTab(tab, index) {
    activeTab.value = tab;
    nextTick(() => tabButtons.value[index]?.focus());
}

function handleTabKeydown(event, index) {
    const keys = ['ArrowLeft', 'ArrowRight', 'Home', 'End'];

    if (!keys.includes(event.key)) {
        return;
    }

    event.preventDefault();

    const lastIndex = tabs.length - 1;
    let nextIndex = index;

    if (event.key === 'ArrowLeft') {
        nextIndex = index === 0 ? lastIndex : index - 1;
    } else if (event.key === 'ArrowRight') {
        nextIndex = index === lastIndex ? 0 : index + 1;
    } else if (event.key === 'Home') {
        nextIndex = 0;
    } else if (event.key === 'End') {
        nextIndex = lastIndex;
    }

    selectTab(tabs[nextIndex], nextIndex);
}

async function copyText(value, title, message) {
    if (!value) {
        return;
    }

    try {
        await navigator.clipboard.writeText(value);
        notify.success(title, message ?? value);
    } catch {
        notify.error('No se pudo copiar', 'Tu navegador bloqueó el acceso al portapapeles.');
    }
}
const providerList = computed(() => {
    const eventProviders = (props.event.packages ?? [])
        .filter((packageOption) => packageOption.is_paid)
        .flatMap((packageOption) => packageOption.providers ?? []);

    if (eventProviders.length) {
        return eventProviders.map((provider) => ({
            id: provider.id,
            name: provider.name,
            category: provider.category,
            contact: provider.contact_info || 'Contacto pendiente',
        }));
    }

    return [
        { id: 'sound', name: 'Proveedor de sonido', category: 'Sonido', contact: 'Contacto pendiente' },
        { id: 'waiters', name: 'Servicio de camareros', category: 'Camareros', contact: 'Contacto pendiente' },
        { id: 'bakery', name: 'Proveedor de repostería', category: 'Repostería', contact: 'Contacto pendiente' },
    ];
});

function formatDate(value) {
    if (!value) {
        return 'Fecha pendiente';
    }

    return new Intl.DateTimeFormat('es-MX', {
        day: 'numeric',
        month: 'short',
        year: 'numeric',
    }).format(new Date(`${String(value).slice(0, 10)}T12:00:00`));
}

function formatCurrency(value) {
    return new Intl.NumberFormat('es-MX', {
        style: 'currency',
        currency: 'MXN',
        maximumFractionDigits: 0,
    }).format(Number(value ?? 0));
}

function eventStatus() {
    const eventDate = String(props.event.event_date ?? '').slice(0, 10);
    const now = new Date();
    const today = [now.getFullYear(), String(now.getMonth() + 1).padStart(2, '0'), String(now.getDate()).padStart(2, '0')].join('-');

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

function isCategoryFull(category) {
    return (guestCountsByCategory.value[category.id] ?? 0) >= Number(category.guest_count ?? 0);
}

watch(
    guestCategories,
    (categories) => {
        if (!guestForm.value.category_id && categories.length === 1 && !isCategoryFull(categories[0])) {
            guestForm.value.category_id = categories[0].id;
        }
    },
    { immediate: true },
);

function categoryQrValue(category) {
    return category.public_uuid
        ? `${window.location.origin}/invitacion/categoria/${category.public_uuid}`
        : '';
}

function guestsForCategory(categoryId) {
    return guests.value.filter((guest) => guest.category_id === categoryId);
}

function categoryStatusCount(categoryId, status) {
    return guestsForCategory(categoryId).filter((guest) => (guest.invitation_status ?? 'pending') === status).length;
}

function getXsrfToken() {
    const xsrfCookie = document.cookie.split('; ').find((cookie) => cookie.startsWith('XSRF-TOKEN='));

    return xsrfCookie ? decodeURIComponent(xsrfCookie.slice('XSRF-TOKEN='.length)) : '';
}

function getValidationMessage(responseData) {
    return Object.values(responseData.errors ?? {})[0]?.[0]
        || responseData.message
        || 'No fue posible completar la operación.';
}

async function createGuestCategory() {
    if (isCreatingCategory.value) {
        return;
    }

    guestSuccess.value = '';
    guestError.value = '';
    isCreatingCategory.value = true;

    try {
        const response = await fetch(`/api/events/${props.event.id}/categories`, {
            method: 'POST',
            credentials: 'include',
            headers: {
                Accept: 'application/json',
                'Content-Type': 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
                'X-XSRF-TOKEN': getXsrfToken(),
            },
            body: JSON.stringify({ name: newCategoryName.value.trim() }),
        });
        const responseData = await response.json().catch(() => ({}));

        if (!response.ok) {
            throw new Error(getValidationMessage(responseData));
        }

        guestCategories.value = [...guestCategories.value, responseData];

        if (Number(responseData.guest_count) > 0 && !guestForm.value.category_id) {
            guestForm.value.category_id = responseData.id;
        }

        newCategoryName.value = '';
        isCategoryFormVisible.value = false;
        guestSuccess.value = 'Categoría creada correctamente.';
    } catch (error) {
        guestError.value = error.message || 'No fue posible crear la categoría.';
    } finally {
        isCreatingCategory.value = false;
    }
}

async function loadGuests() {
    isLoadingGuests.value = true;
    guestError.value = '';
    const selectedGuestId = selectedGuest.value?.id ?? null;

    try {
        const response = await fetch(`/api/events/${props.event.id}/guests`, {
            credentials: 'include',
            headers: {
                Accept: 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
            },
        });
        const responseData = await response.json().catch(() => ({}));

        if (!response.ok) {
            throw new Error(getValidationMessage(responseData));
        }

        guests.value = responseData.guests ?? [];
        selectedGuest.value = guests.value.find((guest) => guest.id === selectedGuestId)
            ?? guests.value[0]
            ?? null;
    } catch (error) {
        guestError.value = error.message || 'No fue posible cargar los invitados.';
    } finally {
        isLoadingGuests.value = false;
    }
}

async function addGuest() {
    if (isAddingGuest.value) {
        return;
    }

    guestSuccess.value = '';
    guestError.value = '';

    const selectedCategory = guestCategories.value.find(
        (category) => Number(category.id) === Number(guestForm.value.category_id),
    );

    if (!selectedCategory) {
        guestError.value = 'Selecciona una categoría válida.';
        notify.error('Selecciona una categoría válida');

        return;
    }

    if (isCategoryFull(selectedCategory)) {
        guestError.value = `La categoría «${selectedCategory.name}» ya alcanzó su cupo.`;
        notify.error('La categoría está llena', selectedCategory.name);

        return;
    }

    isAddingGuest.value = true;

    try {
        const response = await fetch(`/api/events/${props.event.id}/guests`, {
            method: 'POST',
            credentials: 'include',
            headers: {
                Accept: 'application/json',
                'Content-Type': 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
                'X-XSRF-TOKEN': getXsrfToken(),
            },
            body: JSON.stringify({
                name: guestForm.value.name.trim(),
                email: guestForm.value.email.trim() || null,
                category_id: guestForm.value.category_id,
            }),
        });
        const responseData = await response.json().catch(() => ({}));

        if (!response.ok) {
            throw new Error(getValidationMessage(responseData));
        }

        const guest = responseData.guest;
        guests.value.unshift(guest);
        selectedGuest.value = guest;
        guestForm.value = { name: '', email: '', category_id: '' };
        guestSuccess.value = 'Invitado agregado correctamente.';
        notify.success('Invitado agregado', guest.name);
    } catch (error) {
        guestError.value = error.message || 'No fue posible agregar al invitado.';
        notify.error('No fue posible agregar al invitado', guestError.value);
    } finally {
        isAddingGuest.value = false;
    }
}

function showGuestQr(guest) {
    selectedGuest.value = guest;
    invitationSuccess.value = '';
    invitationError.value = '';
}

async function sendGuestInvitation() {
    if (!selectedGuest.value?.email || isSendingInvitation.value) {
        return;
    }

    invitationSuccess.value = '';
    invitationError.value = '';
    isSendingInvitation.value = true;

    try {
        await nextTick();
        const qrPng = invitationQrRef.value?.toDataURL?.('image/png');

        if (!qrPng) {
            throw new Error('No fue posible generar el código QR.');
        }

        const response = await fetch(`/api/events/${props.event.id}/guests/${selectedGuest.value.id}/invitation`, {
            method: 'POST',
<<<<<<< HEAD
            credentials: 'include',
            headers: {
                Accept: 'application/json',
                'Content-Type': 'application/json',
=======
            credentials: 'same-origin',
            headers: {
                Accept: 'application/json',
                'Content-Type': 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
>>>>>>> 238c28fad65b898e29cabcef717df11e75acda3e
                'X-XSRF-TOKEN': getXsrfToken(),
            },
            body: JSON.stringify({ qr_png: qrPng }),
        });
        const responseData = await response.json().catch(() => ({}));

        if (!response.ok) {
            throw new Error(getValidationMessage(responseData));
        }

        invitationSuccess.value = `Invitación enviada a ${responseData.email ?? selectedGuest.value.email}.`;
        notify.success('Invitación enviada', responseData.email ?? selectedGuest.value.email);
    } catch (error) {
        invitationError.value = error.message || 'No fue posible enviar la invitación.';
        notify.error('No fue posible enviar la invitación', invitationError.value);
    } finally {
        isSendingInvitation.value = false;
    }
}

function updateGuestSeat(updatedGuest) {
    const index = guests.value.findIndex((guest) => guest.id === updatedGuest.id);

    if (index !== -1) {
        guests.value[index] = updatedGuest;
    }
}

onMounted(loadGuests);

function openPhotoPicker() {
    photoInput.value?.click();
}

function addPhotos(event) {
    const selectedFiles = Array.from(event.target.files ?? []);

    for (const file of selectedFiles) {
        photos.value.push({
            id: `${file.name}-${file.lastModified}`,
            name: file.name,
            url: URL.createObjectURL(file),
        });
    }

    event.target.value = '';
}
</script>

<template>
    <Head :title="`Detalles de ${event.name}`" />

    <AuthenticatedLayout>
        <div class="space-y-7">
            <Link href="/events" class="group inline-flex items-center gap-2 text-sm font-semibold text-slate-500 transition hover:text-blue-700">
                <AppIcon name="arrow-left" :size="16" class="transition-transform duration-200 group-hover:-translate-x-0.5" />
                Mis eventos
            </Link>

            <header class="animate-fade-up rounded-xl border border-slate-200 bg-white p-6 shadow-sm sm:p-8">
                <div class="flex flex-wrap items-center gap-2">
                    <span class="inline-flex items-center gap-1.5 rounded-full bg-blue-50 px-3 py-1 text-xs font-bold text-blue-700">
                        <AppIcon name="ticket" :size="13" />
                        {{ event.category }}
                    </span>
                    <StatusBadge :status="eventStatus()" show-icon />
                </div>
                <div class="mt-5 flex flex-col justify-between gap-3 sm:flex-row sm:items-end">
                    <h1 class="text-3xl font-bold tracking-tight text-slate-950 sm:text-4xl">{{ event.name }}</h1>
                    <div class="flex flex-wrap items-center gap-2 sm:justify-end">
                        <span class="inline-flex items-center gap-1.5 rounded-full border border-slate-200 bg-slate-50 px-3 py-1.5 text-xs font-bold text-slate-600">
                            <AppIcon name="clock" :size="13" />
                            {{ eventCountdown }}
                        </span>
                        <p class="text-sm font-semibold text-slate-500">Folio EVT-{{ String(event.id).padStart(6, '0') }}</p>
                    </div>
                </div>
            </header>

            <section class="stagger-cards grid gap-4 sm:grid-cols-2 xl:grid-cols-4" aria-label="Resumen del evento">
                <article class="group rounded-xl border border-slate-200 bg-white p-5 shadow-sm transition-all duration-200 hover:-translate-y-0.5 hover:border-blue-200 hover:shadow-md">
                    <span class="grid size-9 place-items-center rounded-lg bg-blue-50 text-blue-600">
                        <AppIcon name="calendar" :size="17" />
                    </span>
                    <p class="mt-3 text-sm font-medium text-slate-500">Fecha</p>
                    <p class="mt-1 text-lg font-bold text-slate-900">{{ formatDate(event.event_date) }}</p>
                </article>
                <article class="group rounded-xl border border-slate-200 bg-white p-5 shadow-sm transition-all duration-200 hover:-translate-y-0.5 hover:border-blue-200 hover:shadow-md">
                    <span class="grid size-9 place-items-center rounded-lg bg-violet-50 text-violet-600">
                        <AppIcon name="map-pin" :size="17" />
                    </span>
                    <p class="mt-3 text-sm font-medium text-slate-500">Ubicación</p>
                    <p class="mt-1 truncate text-lg font-bold text-slate-900">{{ event.venue?.name ?? 'Salón por definir' }}</p>
                </article>
                <article class="group rounded-xl border border-slate-200 bg-white p-5 shadow-sm transition-all duration-200 hover:-translate-y-0.5 hover:border-blue-200 hover:shadow-md">
                    <span class="grid size-9 place-items-center rounded-lg bg-emerald-50 text-emerald-600">
                        <AppIcon name="users" :size="17" />
                    </span>
                    <p class="mt-3 text-sm font-medium text-slate-500">Invitados</p>
                    <p class="mt-1 text-lg font-bold text-slate-900">{{ new Intl.NumberFormat('es-MX').format(event.guest_count ?? 0) }}</p>
                </article>
                <article class="group rounded-xl border border-slate-200 bg-white p-5 shadow-sm transition-all duration-200 hover:-translate-y-0.5 hover:border-blue-200 hover:shadow-md">
                    <span class="grid size-9 place-items-center rounded-lg bg-amber-50 text-amber-600">
                        <AppIcon name="wallet" :size="17" />
                    </span>
                    <p class="mt-3 text-sm font-medium text-slate-500">Presupuesto</p>
                    <p class="mt-1 text-lg font-bold text-slate-900">{{ formatCurrency(event.total_budget) }}</p>
                </article>
            </section>

            <section class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
                <nav class="flex gap-1 overflow-x-auto border-b border-slate-200 px-3 sm:px-5" role="tablist" aria-label="Secciones del evento">
                    <button
                        v-for="(tab, index) in tabs"
                        :key="tab"
                        :ref="(element) => { if (element) tabButtons[index] = element; }"
                        :id="`event-tab-${index}`"
                        type="button"
                        role="tab"
                        :aria-selected="activeTab === tab"
                        :aria-controls="`event-tabpanel-${index}`"
                        :tabindex="activeTab === tab ? 0 : -1"
                        class="relative shrink-0 border-b-2 px-4 py-4 text-sm font-semibold transition-all duration-200"
                        :class="activeTab === tab ? 'border-blue-500 text-blue-600' : 'border-transparent text-slate-500 hover:-translate-y-px hover:text-slate-900'"
                        @click="selectTab(tab, index)"
                        @keydown="handleTabKeydown($event, index)"
                    >{{ tab }}</button>
                </nav>

                <div class="p-5 sm:p-7">
                    <section v-if="activeTab === 'Salón'" id="event-tabpanel-1" class="animate-fade-in" role="tabpanel" aria-label="Salón" aria-labelledby="event-tab-1">
                        <TableCanvas
                            :key="event.id"
                            :event="event"
                            :tables="editableTables"
                            :spaces="editableSpaces"
                            :guests="guests"
                            @close="activeTab = 'Info'"
                            @tables-change="editableTables = $event"
                            @spaces-change="editableSpaces = $event"
                            @guest-seat-change="updateGuestSeat"
                            @guests-refresh="loadGuests"
                        />
                    </section>

<<<<<<< HEAD
                    <section v-else-if="activeTab === 'Invitados'" class="space-y-6" role="tabpanel" aria-label="Invitados">
                        <div class="flex flex-wrap items-center justify-between gap-3">
                            <div>
                                <h2 class="text-xl font-bold text-slate-950">Lista de invitados</h2>
                                <p class="mt-1 text-sm text-slate-500">Agrega y organiza a las personas que asistirán.</p>
                            </div>
                            <button type="button" class="inline-flex items-center gap-2 rounded-lg border border-blue-200 bg-white px-4 py-2.5 text-sm font-bold text-blue-700 transition hover:bg-blue-50" @click="isCategoryFormVisible = !isCategoryFormVisible; guestError = ''">
                                <span class="text-lg leading-none">+</span>
                                Nueva Categoría
                            </button>
                        </div>
                        <p v-if="guestSuccess" class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-800" role="status">{{ guestSuccess }}</p>
                        <p v-if="guestError" class="rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm font-medium text-rose-800" role="alert">{{ guestError }}</p>
                        <form v-if="isCategoryFormVisible" class="flex flex-wrap items-end gap-3 rounded-xl border border-blue-100 bg-blue-50/50 p-4" @submit.prevent="createGuestCategory">
                            <label class="min-w-56 flex-1 space-y-1.5 text-sm font-semibold text-slate-700">Nombre de la categoría
                                <input v-model.trim="newCategoryName" required maxlength="100" type="text" placeholder="Ej. Familia, Amigos" class="w-full rounded-lg border border-slate-200 bg-white px-3 py-2.5 font-normal outline-none focus:border-blue-400 focus:ring-4 focus:ring-blue-50">
                            </label>
                            <button type="submit" :disabled="isCreatingCategory || !newCategoryName.trim()" class="rounded-lg bg-blue-600 px-5 py-2.5 text-sm font-bold text-white transition hover:bg-blue-700 disabled:cursor-not-allowed disabled:bg-slate-300">{{ isCreatingCategory ? 'Creando…' : 'Crear categoría' }}</button>
                            <button type="button" :disabled="isCreatingCategory" class="rounded-lg border border-slate-200 bg-white px-4 py-2.5 text-sm font-semibold text-slate-600 transition hover:bg-slate-50 disabled:cursor-not-allowed disabled:text-slate-400" @click="isCategoryFormVisible = false; newCategoryName = ''">Cancelar</button>
                        </form>
                        <p v-if="!guestCategories.length" class="rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800">No hay categorías para este evento. Usa “Nueva Categoría” para crear una y después registrar invitados.</p>
=======
                    <section v-else-if="activeTab === 'Invitados'" id="event-tabpanel-0" class="animate-fade-in space-y-6" role="tabpanel" aria-label="Invitados" aria-labelledby="event-tab-0">
                        <div>
                            <h2 class="text-xl font-bold text-slate-950">Lista de invitados</h2>
                            <p class="mt-1 text-sm text-slate-500">Agrega y organiza a las personas que asistirán.</p>
                        </div>
                        <div v-if="guestSuccess" class="animate-pop-in flex items-start gap-2.5 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-800" role="status">
                            <AppIcon name="check" :size="17" class="mt-0.5 shrink-0" />
                            {{ guestSuccess }}
                        </div>
                        <div v-if="guestError" class="animate-pop-in flex items-start gap-2.5 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm font-medium text-rose-800" role="alert">
                            <AppIcon name="alert-triangle" :size="17" class="mt-0.5 shrink-0" />
                            {{ guestError }}
                        </div>
                        <div v-if="!guestCategories.length" class="flex items-start gap-2.5 rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800">
                            <AppIcon name="alert-triangle" :size="17" class="mt-0.5 shrink-0" />
                            Agrega categorías de invitados a este evento antes de registrar invitados.
                        </div>
>>>>>>> 238c28fad65b898e29cabcef717df11e75acda3e
                        <form class="grid gap-4 rounded-xl border border-slate-200 bg-slate-50 p-4 md:grid-cols-[1fr_1fr_1fr_auto]" @submit.prevent="addGuest">
                            <label class="space-y-1.5 text-sm font-semibold text-slate-700">Nombre
                                <input v-model="guestForm.name" required type="text" placeholder="Nombre del invitado" class="w-full rounded-lg border border-slate-200 bg-white px-3 py-2.5 font-normal outline-none focus:border-blue-400 focus:ring-4 focus:ring-blue-50">
                            </label>
                            <label class="space-y-1.5 text-sm font-semibold text-slate-700">Correo
                                <input v-model="guestForm.email" type="email" placeholder="correo@ejemplo.com (opcional)" class="w-full rounded-lg border border-slate-200 bg-white px-3 py-2.5 font-normal outline-none focus:border-blue-400 focus:ring-4 focus:ring-blue-50">
                            </label>
                            <label class="space-y-1.5 text-sm font-semibold text-slate-700">Categoría
                                <select v-model="guestForm.category_id" required class="w-full rounded-lg border border-slate-200 bg-white px-3 py-2.5 font-normal outline-none focus:border-blue-400 focus:ring-4 focus:ring-blue-50">
                                    <option disabled value="">{{ guestCategories.length ? 'Selecciona una categoría' : 'No hay categorías disponibles' }}</option>
                                    <option v-for="category in guestCategories" :key="category.id" :value="category.id" :disabled="isCategoryFull(category)">{{ category.name }} · {{ guestCountsByCategory[category.id] ?? 0 }}/{{ category.guest_count }}</option>
                                </select>
                            </label>
                            <button type="submit" :disabled="!guestCategories.length || isLoadingGuests || isAddingGuest" class="inline-flex items-center justify-center gap-2 self-end rounded-lg bg-blue-600 px-5 py-2.5 text-sm font-bold text-white transition-all duration-200 hover:-translate-y-0.5 hover:bg-blue-700 active:translate-y-0 active:scale-[.98] disabled:cursor-not-allowed disabled:bg-slate-300 disabled:hover:translate-y-0">
                                <LoadingSpinner v-if="isAddingGuest" :size="15" label="Agregando invitado" />
                                <AppIcon v-else name="plus" :size="15" />
                                {{ isAddingGuest ? 'Agregando…' : 'Agregar' }}
                            </button>
                        </form>
                        <div class="rounded-xl border border-slate-200 bg-white p-4 shadow-sm">
                            <div class="flex flex-wrap items-center justify-between gap-3">
                                <div>
                                    <p class="text-sm font-bold text-slate-900">Avance de confirmaciones</p>
                                    <p class="mt-0.5 text-xs text-slate-500">{{ guestResponseStats.confirmed }} de {{ guestResponseStats.total }} invitados confirmados</p>
                                </div>
                                <button type="button" class="inline-flex items-center gap-2 rounded-lg border border-slate-200 px-3 py-2 text-xs font-bold text-slate-600 transition hover:border-blue-200 hover:bg-blue-50 hover:text-blue-700" @click="exportGuestsCsv">
                                    <AppIcon name="archive" :size="14" />
                                    Exportar CSV
                                </button>
                            </div>
                            <div class="mt-3 h-2 overflow-hidden rounded-full bg-slate-100">
                                <div class="h-full rounded-full bg-gradient-to-r from-emerald-500 to-blue-500 transition-[width] duration-500" :style="{ width: `${guestResponseStats.percent}%` }"></div>
                            </div>
                            <div class="mt-4 flex flex-col gap-2 border-t border-slate-100 pt-3 sm:flex-row sm:items-center">
                                <div class="relative min-w-0 flex-1">
                                    <AppIcon name="search" :size="14" class="pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-slate-400" />
                                    <input v-model="guestSearch" type="search" placeholder="Buscar invitado…" class="w-full rounded-lg border border-slate-200 bg-slate-50 py-2 pl-8 pr-3 text-xs text-slate-800 outline-none transition focus:border-blue-400 focus:bg-white focus:ring-4 focus:ring-blue-50">
                                </div>
                                <select v-model="guestCategoryFilter" class="rounded-lg border border-slate-200 bg-white px-3 py-2 text-xs font-semibold text-slate-600 outline-none focus:border-blue-400 focus:ring-4 focus:ring-blue-50" aria-label="Filtrar por categoría">
                                    <option value="all">Todas las categorías</option>
                                    <option v-for="category in guestCategories" :key="category.id" :value="category.id">{{ category.name }}</option>
                                </select>
                                <div class="flex flex-wrap gap-1" role="group" aria-label="Filtrar por estatus">
                                    <button v-for="filter in guestStatusFilters" :key="filter.value" type="button" class="rounded-lg px-2.5 py-2 text-[11px] font-bold transition" :class="guestStatusFilter === filter.value ? 'bg-blue-600 text-white' : 'bg-slate-50 text-slate-500 hover:bg-slate-100'" :aria-pressed="guestStatusFilter === filter.value" @click="guestStatusFilter = filter.value">
                                        {{ filter.label }} · {{ guestStatusCounts[filter.value] ?? 0 }}
                                    </button>
                                </div>
                            </div>
                        </div>
                        <div class="overflow-x-auto rounded-xl border border-slate-200">
                            <table class="w-full min-w-[600px] text-left text-sm">
                                <thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-500"><tr><th class="px-4 py-3 font-semibold">Nombre</th><th class="px-4 py-3 font-semibold">Correo</th><th class="px-4 py-3 font-semibold">Categoría</th><th class="px-4 py-3 font-semibold">Estatus</th><th class="px-4 py-3 font-semibold">Silla</th><th class="px-4 py-3 font-semibold">QR</th></tr></thead>
                                <tbody class="divide-y divide-slate-100">
                                    <tr v-for="guest in filteredGuests" :key="guest.id" class="transition hover:bg-slate-50/70"><td class="px-4 py-3 font-semibold text-slate-800">{{ guest.name }}</td><td class="px-4 py-3 text-slate-500">{{ guest.email || '—' }}</td><td class="px-4 py-3 text-slate-500"><span class="inline-flex items-center gap-2"><span v-if="guest.category" class="size-2.5 shrink-0 rounded-full" :style="{ backgroundColor: guest.category.color || '#64748b' }"></span>{{ guest.category?.name ?? '—' }}</span></td><td class="px-4 py-3"><StatusBadge :status="guest.invitation_status ?? 'pending'" show-icon /></td><td class="px-4 py-3 text-slate-500">{{ guest.table ? 'Mesa ' + guest.table.table_number + ' · ' + guest.seat_number : '—' }}</td><td class="px-4 py-3"><div class="flex items-center gap-3"><button type="button" class="font-semibold text-blue-600 hover:text-blue-700" @click="showGuestQr(guest)">Ver QR</button><button type="button" class="text-slate-400 transition hover:text-slate-700" aria-label="Copiar enlace de invitación" title="Copiar enlace" @click="copyText(guestInvitationUrl(guest), 'Enlace copiado', `Invitación de ${guest.name}`)"><AppIcon name="copy" :size="14" /></button></div></td></tr>
                                    <tr v-if="isLoadingGuests">
                                        <td colspan="6" class="px-4 py-10 text-center text-slate-500">
                                            <span class="inline-flex items-center gap-2">
                                                <LoadingSpinner :size="16" label="Cargando invitados" />
                                                Cargando invitados…
                                            </span>
                                        </td>
                                    </tr>
                                    <tr v-else-if="!filteredGuests.length">
                                        <td colspan="6" class="px-4 py-10 text-center text-slate-500">
                                            <span class="inline-flex items-center gap-2">
                                                <AppIcon :name="guests.length ? 'search' : 'users'" :size="17" class="text-slate-400" />
                                                {{ guests.length ? 'No hay invitados que coincidan con los filtros.' : 'Aún no hay invitados agregados.' }}
                                            </span>
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                        <div class="mt-6 space-y-3">
                            <div>
                                <h3 class="text-base font-bold text-slate-900">Invitaciones por categoría</h3>
                                <p class="mt-1 text-sm text-slate-500">Comparte el QR de una categoría con todo su grupo. Cada invitado podrá responder y aquí verás el avance.</p>
                            </div>
                            <div class="grid gap-4 md:grid-cols-2 xl:grid-cols-3">
                                <article v-for="category in guestCategories" :key="category.id" class="flex flex-col items-center gap-4 rounded-xl border border-slate-200 bg-white p-5 shadow-sm sm:flex-row sm:items-start">
                                    <div v-if="category.public_uuid" class="shrink-0 rounded-lg border border-slate-200 bg-white p-2"><QrcodeVue :value="categoryQrValue(category)" :size="112" level="M" render-as="svg" /></div>
                                    <div v-else class="flex h-32 w-32 shrink-0 items-center justify-center rounded-lg bg-slate-100 px-3 text-center text-[11px] text-slate-500">QR no disponible</div>
                                    <div class="min-w-0 flex-1">
                                        <p class="flex items-center gap-2 font-bold text-slate-900">
                                            <span class="size-2.5 shrink-0 rounded-full" :style="{ backgroundColor: category.color || '#64748b' }"></span>
                                            {{ category.name }}
                                        </p>
                                        <p class="mt-1 text-xs text-slate-500">{{ guestsForCategory(category.id).length }} invitados registrados · cupo {{ category.guest_count }}</p>
                                        <div class="mt-2.5 flex flex-wrap gap-1.5">
                                            <StatusBadge status="pending" :label="`${categoryStatusCount(category.id, 'pending')} pendiente`" />
                                            <StatusBadge status="confirmed" :label="`${categoryStatusCount(category.id, 'confirmed')} confirmado`" />
                                            <StatusBadge status="rejected" :label="`${categoryStatusCount(category.id, 'rejected')} rechazado`" />
                                        </div>
                                        <a v-if="category.public_uuid" :href="categoryQrValue(category)" target="_blank" rel="noopener" class="mt-3 inline-block text-xs font-bold text-blue-600 hover:text-blue-700">Abrir invitación grupal</a>
                                    </div>
                                </article>
                                <p v-if="!guestCategories.length" class="rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800 md:col-span-2 xl:col-span-3">Agrega categorías de invitados para generar invitaciones grupales.</p>
                            </div>
                        </div>
                        <div v-if="selectedGuest" class="mx-auto flex max-w-2xl flex-col items-center gap-5 rounded-xl border border-slate-200 bg-slate-50 p-6 text-center sm:flex-row sm:text-left">
                            <div class="rounded-xl bg-white p-3 shadow-sm"><QrcodeVue :value="selectedGuestQrValue" :size="168" level="M" render-as="svg" /></div>
                            <div class="flex-1">
                                <p class="text-xs font-bold uppercase tracking-wide text-blue-600">QR del invitado</p>
                                <h3 class="mt-1 text-lg font-bold text-slate-950">{{ selectedGuest.name }}</h3>
                                <p class="mt-2 text-sm text-slate-500">La app Flutter puede leer este token o el invitado puede abrir su invitación pública.</p>
                                <p class="mt-2 break-all font-mono text-xs text-slate-500">{{ selectedGuest.qr_token }}</p>
                                <button v-if="selectedGuest.email" type="button" :disabled="isSendingInvitation" class="mt-4 inline-flex items-center gap-2 rounded-lg bg-blue-600 px-4 py-2 text-sm font-bold text-white transition-all duration-200 hover:-translate-y-0.5 hover:bg-blue-700 active:translate-y-0 active:scale-[.98] disabled:cursor-not-allowed disabled:bg-slate-300 disabled:hover:translate-y-0" @click="sendGuestInvitation">
                                    <LoadingSpinner v-if="isSendingInvitation" :size="14" label="Enviando invitación" />
                                    <AppIcon v-else name="mail" :size="15" />
                                    {{ isSendingInvitation ? 'Enviando…' : 'Enviar invitación por correo' }}
                                </button>
                                <p v-else class="mt-4 inline-flex items-center gap-1.5 text-xs font-semibold text-amber-700">
                                    <AppIcon name="alert-triangle" :size="14" />
                                    Este invitado no tiene un correo registrado.
                                </p>
                                <p v-if="invitationSuccess" class="mt-3 inline-flex items-center gap-1.5 text-xs font-semibold text-emerald-700" role="status">
                                    <AppIcon name="check" :size="14" />
                                    {{ invitationSuccess }}
                                </p>
                                <p v-if="invitationError" class="mt-3 inline-flex items-center gap-1.5 text-xs font-semibold text-rose-700" role="alert">
                                    <AppIcon name="alert-triangle" :size="14" />
                                    {{ invitationError }}
                                </p>
                            </div>
                        </div>
                        <div class="hidden" aria-hidden="true">
                            <QrcodeVue ref="invitationQrRef" :value="invitationUrl" :size="256" level="M" render-as="canvas" />
                        </div>
                    </section>

                    <section v-else-if="activeTab === 'QR'" id="event-tabpanel-2" class="animate-fade-in mx-auto flex max-w-xl flex-col items-center rounded-xl border border-slate-200 bg-slate-50 px-6 py-10 text-center" role="tabpanel" aria-label="Código QR" aria-labelledby="event-tab-2">
                        <h2 class="text-xl font-bold text-slate-950">Código QR del evento</h2>
                        <div class="mt-6 rounded-xl bg-white p-4 shadow-sm"><QrcodeVue :value="selectedGuestQrValue || eventQrValue" :size="240" level="M" render-as="svg" /></div>
                        <template v-if="selectedGuest">
                            <p class="mt-4 text-sm text-slate-500">Código personal de {{ selectedGuest.name }}.</p>
                            <p class="mt-2 break-all font-mono text-xs text-slate-500">{{ selectedGuest.qr_token }}</p>
                        </template>
                        <p v-else class="mt-4 break-all font-mono text-xs text-slate-500">{{ eventQrValue }}</p>
                        <div class="mt-5 flex flex-wrap justify-center gap-2">
                            <button type="button" class="inline-flex items-center gap-2 rounded-lg border border-slate-200 bg-white px-4 py-2.5 text-sm font-bold text-slate-700 transition hover:-translate-y-0.5 hover:border-blue-200 hover:text-blue-700 active:translate-y-0" @click="copyText(selectedGuestQrValue || eventQrValue, 'Código copiado', 'El código QR está listo para compartir.')">
                                <AppIcon name="copy" :size="15" />
                                Copiar código
                            </button>
                            <button v-if="selectedGuest" type="button" class="inline-flex items-center gap-2 rounded-lg bg-blue-600 px-4 py-2.5 text-sm font-bold text-white transition hover:-translate-y-0.5 hover:bg-blue-700 active:translate-y-0" @click="copyText(invitationUrl, 'Enlace copiado', 'Comparte la invitación personal de este invitado.')">
                                <AppIcon name="external-link" :size="15" />
                                Copiar enlace
                            </button>
                        </div>
                    </section>

                    <section v-else-if="activeTab === 'Seguimiento'" id="event-tabpanel-3" class="animate-fade-in space-y-5" role="tabpanel" aria-label="Seguimiento de proveedores" aria-labelledby="event-tab-3">
                        <div>
                            <h2 class="text-xl font-bold text-slate-950">Seguimiento de proveedores</h2>
                            <p class="mt-1 text-sm text-slate-500">Consulta fechas de entrega y datos de contacto.</p>
                        </div>
                        <div class="grid gap-4 md:grid-cols-2 xl:grid-cols-3">
                            <article v-for="provider in providerList" :key="provider.id" class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
                                <div class="flex items-start justify-between gap-3">
                                    <div><p class="text-xs font-bold uppercase tracking-wide text-blue-600">{{ provider.category }}</p><h3 class="mt-1 font-bold text-slate-900">{{ provider.name }}</h3></div>
                                    <StatusBadge status="pending" show-icon />
                                </div>
                                <dl class="mt-5 space-y-3 border-t border-slate-100 pt-4 text-sm">
                                    <div class="flex justify-between gap-3"><dt class="text-slate-500">Fecha de entrega</dt><dd class="font-semibold text-slate-700">Por confirmar</dd></div>
                                    <div class="flex justify-between gap-3"><dt class="text-slate-500">Contacto</dt><dd class="truncate font-semibold text-slate-700">{{ provider.contact }}</dd></div>
                                </dl>
                            </article>
                        </div>
                    </section>

                    <section v-else-if="activeTab === 'Evento'" id="event-tabpanel-4" class="animate-fade-in space-y-5" role="tabpanel" aria-label="Álbum del evento" aria-labelledby="event-tab-4">
                        <div class="flex flex-wrap items-center justify-between gap-4">
                            <div><h2 class="text-xl font-bold text-slate-950">Álbum de fotos</h2><p class="mt-1 text-sm text-slate-500">Guarda los mejores momentos del evento.</p></div>
                            <input ref="photoInput" type="file" accept="image/*" capture="environment" multiple class="hidden" @change="addPhotos">
                            <button type="button" class="inline-flex items-center gap-2 rounded-lg bg-blue-600 px-5 py-2.5 text-sm font-bold text-white transition-all duration-200 hover:-translate-y-0.5 hover:bg-blue-700 active:translate-y-0 active:scale-[.98]" @click="openPhotoPicker">
                                <AppIcon name="camera" :size="16" />
                                Tomar foto
                            </button>
                        </div>
                        <div v-if="photos.length" class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                            <figure v-for="photo in photos" :key="photo.id" class="overflow-hidden rounded-xl border border-slate-200 bg-slate-50"><img :src="photo.url" :alt="photo.name" class="aspect-[4/3] w-full object-cover"><figcaption class="truncate px-3 py-2 text-sm text-slate-500">{{ photo.name }}</figcaption></figure>
                        </div>
                        <div v-else class="grid min-h-64 place-items-center rounded-xl border border-dashed border-slate-300 bg-slate-50 px-6 py-10 text-center">
                            <div><span class="mx-auto grid size-12 place-items-center rounded-xl bg-white text-slate-400 shadow-sm"><AppIcon name="image" :size="24" /></span><p class="mt-3 font-semibold text-slate-700">Aún no hay fotos</p><p class="mt-1 text-sm text-slate-500">Usa “Tomar foto” para comenzar el álbum.</p></div>
                        </div>
                    </section>

                    <section v-else id="event-tabpanel-5" class="animate-fade-in space-y-5" role="tabpanel" aria-label="Información del evento" aria-labelledby="event-tab-5">
                        <div><h2 class="text-xl font-bold text-slate-950">Información del evento</h2><p class="mt-1 text-sm text-slate-500">Detalles y preferencias de organización.</p></div>
                        <dl class="grid gap-4 sm:grid-cols-2">
                            <div class="rounded-xl bg-slate-50 p-4"><dt class="text-sm text-slate-500">Categoría</dt><dd class="mt-1 font-semibold text-slate-900">{{ event.category }}</dd></div>
                            <div class="rounded-xl bg-slate-50 p-4"><dt class="text-sm text-slate-500">Salón</dt><dd class="mt-1 font-semibold text-slate-900">{{ event.venue?.name ?? 'Por seleccionar' }}</dd></div>
                            <div class="rounded-xl bg-slate-50 p-4"><dt class="text-sm text-slate-500">Dirección</dt><dd class="mt-1 font-semibold text-slate-900">{{ event.venue?.address ?? 'Pendiente' }}</dd></div>
                            <div class="rounded-xl bg-slate-50 p-4"><dt class="text-sm text-slate-500">Identificador público</dt><dd class="mt-1 break-all font-semibold text-slate-900">{{ event.public_uuid }}</dd></div>
                        </dl>
                        <div class="rounded-xl border border-slate-200 p-4"><h3 class="text-sm font-semibold text-slate-700">Reglamento</h3><p class="mt-2 whitespace-pre-line text-sm leading-6 text-slate-500">{{ event.rules || 'No se ha agregado un reglamento.' }}</p></div>
                    </section>
                </div>
            </section>
        </div>
    </AuthenticatedLayout>
</template>
