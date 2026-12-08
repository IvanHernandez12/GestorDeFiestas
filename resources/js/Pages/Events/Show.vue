<script setup>
/**
 * @empresa Bigbitbyte
 * @autor Ivan Hernandez Hinojosa
 * @creado 24/noviembre/2026
 * @modificado 05/diciembre/2026
 * @descripción Muestra el detalle del evento y sus pestañas de gestión.
 */

import { computed, nextTick, onMounted, ref, watch } from 'vue';
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import QrcodeVue from 'qrcode.vue';
import AppIcon from '../../Components/AppIcon.vue';
import AuthenticatedLayout from '../../Layouts/AuthenticatedLayout.vue';
import LoadingSpinner from '../../Components/LoadingSpinner.vue';
import StatusBadge from '../../Components/StatusBadge.vue';
import TableCanvas from '../../Components/TableCanvas.vue';
import EventActivityLog from '../../Components/EventActivityLog.vue';
import EventAlbum from '../../Components/EventAlbum.vue';
import QrCheckInScanner from '../../Components/QrCheckInScanner.vue';
import GuestCategoryCard from '../../Components/GuestCategoryCard.vue';
import EventPhaseBanner from '../../Components/EventPhaseBanner.vue';
import EventSettingsForm from '../../Components/EventSettingsForm.vue';
import ConfirmDialog from '../../Components/ConfirmDialog.vue';
import OrganizerBookingsPanel from '../../Components/OrganizerBookingsPanel.vue';
import { requestApi } from '../../composables/useApi';
import { notify } from '../../composables/useToast';
import { plural, searchable } from '../../composables/text';

const props = defineProps({
    event: {
        type: Object,
        required: true,
    },
    venues: {
        type: Array,
        default: () => [],
    },
    providerBookings: {
        type: Array,
        default: () => [],
    },
});

const page = usePage();
const editableEvent = ref({ ...props.event });
const editableTables = ref([...(props.event.tables ?? [])]);
const editableSpaces = ref([...(props.event.event_spaces ?? props.event.eventSpaces ?? [])]);

watch(
    () => props.event,
    (event) => {
        editableEvent.value = { ...event };
    },
    { deep: true },
);

function handleEventUpdated(patch) {
    editableEvent.value = { ...editableEvent.value, ...patch };
    router.reload({ only: ['event'] });
}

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

const tabIds = { Invitados: 0, Salón: 1, QR: 2, Seguimiento: 3, Evento: 4, Info: 5 };
const tabIcons = { Invitados: 'users', Salón: 'layout-grid', QR: 'qr-code', Seguimiento: 'chart', Evento: 'camera', Info: 'info' };
const permissions = computed(() => props.event.permissions);
const tabs = computed(() => Object.keys(tabIds).filter((tab) => ({
    Salón: permissions.value.viewLayout,
    Seguimiento: permissions.value.viewBudget,
    Evento: permissions.value.viewPhotos,
}[tab] ?? true)));
const activeTab = ref(props.event.permissions.viewLayout ? 'Salón' : 'Invitados');
const showsAttendance = computed(() => ['event_day', 'summary', 'past'].includes(props.event.phase));
const guestColumns = computed(() => 5 + (permissions.value.viewLayout ? 1 : 0) + (showsAttendance.value ? 1 : 0));
const savingAttendanceId = ref(null);
const showQrScanner = ref(false);
const isAssigningSeats = ref(false);
const editingGuestId = ref(null);
const guestPendingDeletion = ref(null);
const isDeletingGuest = ref(false);
const tabButtons = ref([]);
const guests = ref([]);
const selectedGuest = ref(null);
const isLoadingGuests = ref(false);
const isAddingGuest = ref(false);
const guestSuccess = ref('');
const guestError = ref('');
const invitationSuccess = ref('');
const invitationError = ref('');
const isSendingInvitation = ref(false);
const invitationQrRef = ref(null);
const guestForm = ref({ name: '', email: '', category_id: '' });
const guestSearch = ref('');
const guestStatusFilter = ref('all');
const guestCategoryFilter = ref('all');
const guestStatusFilters = [
    { value: 'all', label: 'Todos' },
    { value: 'confirmed', label: 'Confirmados' },
    { value: 'pending', label: 'Pendientes' },
    { value: 'rejected', label: 'Rechazados' },
];

const guestStatusLabels = { confirmed: 'Confirmado', pending: 'Pendiente', rejected: 'Rechazado' };

const eventGuestCategories = () => props.event.guest_categories ?? props.event.guestCategories ?? [];
const guestCategories = ref([...eventGuestCategories()]);
const isCategoryFormVisible = ref(false);
const isCreatingCategory = ref(false);
const newCategoryName = ref('');
const newCategoryQuota = ref('');

watch(eventGuestCategories, (categories) => {
    guestCategories.value = [...categories];
});
/** Lugares sin asignar más los de la categoría general que nadie ocupa. */
const freeCategoryQuota = computed(() => {
    const assigned = guestCategories.value.reduce((total, category) => total + Number(category.guest_count ?? 0), 0);
    const general = guestCategories.value.find((category) => category.name === 'Categoría General');
    const generalFree = general ? Math.max(0, Number(general.guest_count) - (guestCountsByCategory.value[general.id] ?? 0)) : 0;

    return Math.max(0, Number(props.event.guest_count) - assigned) + generalFree;
});
const guestCountsByCategory = computed(() => guests.value.reduce((counts, guest) => {
    const categoryId = guest.category_id;

    counts[categoryId] = (counts[categoryId] ?? 0) + 1;

    return counts;
}, {}));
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
    const query = searchable(guestSearch.value);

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

        return [guest.name, guest.email, guest.category?.name, guest.table ? `Mesa ${guest.table.table_number}` : null]
            .some((value) => searchable(value).includes(query));
    });
});

const guestsPerPage = 25;
const guestPage = ref(1);
const guestPageCount = computed(() => Math.max(1, Math.ceil(filteredGuests.value.length / guestsPerPage)));
const pagedGuests = computed(() => filteredGuests.value.slice((guestPage.value - 1) * guestsPerPage, guestPage.value * guestsPerPage));

watch([guestSearch, guestStatusFilter, guestCategoryFilter], () => {
    guestPage.value = 1;
});
watch(guestPageCount, (count) => {
    guestPage.value = Math.min(guestPage.value, count);
});

/** Invitado elegido en la pestaña QR; vacío muestra el identificador del evento. */
const qrGuestId = ref('');
const qrGuest = computed(() => guests.value.find((guest) => guest.id === qrGuestId.value) ?? null);
const qrTabValue = computed(() => (qrGuest.value ? guestInvitationUrl(qrGuest.value) : eventQrValue.value));

/** Base de los enlaces que se comparten con invitados. */
function publicBaseUrl() {
    return page.props.publicUrl || window.location.origin;
}

function guestInvitationUrl(guest) {
    return `${publicBaseUrl()}/invitacion/${guest.qr_token}`;
}

function exportGuestsCsv() {
    const rows = filteredGuests.value.map((guest) => [
        guest.name,
        guest.email ?? '',
        guest.category?.name ?? '',
        guestStatusLabels[guest.invitation_status ?? 'pending'],
        ...(permissions.value.viewLayout ? [guest.table?.table_number ?? '', guest.seat_number ?? ''] : []),
        ...(showsAttendance.value ? [guest.attended_at ? 'Sí' : 'No'] : []),
        guest.qr_token ?? '',
    ]).map((row) => row.map((value) => (/^[=+\-@\t\r]/.test(String(value)) ? `'${value}` : value)));
    const header = [
        'Nombre', 'Correo', 'Categoría', 'Estatus',
        ...(permissions.value.viewLayout ? ['Mesa', 'Silla'] : []),
        ...(showsAttendance.value ? ['Asistió'] : []),
        'Token QR',
    ];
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
    notify.success('Lista exportada', `${plural(filteredGuests.value.length, 'invitado')} en el archivo CSV.`);
}
const invitationUrl = computed(() => (selectedGuest.value ? guestInvitationUrl(selectedGuest.value) : ''));
const eventQrValue = computed(() => props.event.public_uuid ?? `EVT-${props.event.id}`);
const eventCountdown = computed(() => {
    if (props.event.phase === 'event_day') {
        return 'Hoy es el gran día';
    }

    if (props.event.phase !== 'planning') {
        return 'Evento finalizado';
    }

    const eventDate = new Date(`${String(props.event.event_date).slice(0, 10)}T12:00:00`);
    const today = new Date();
    today.setHours(12, 0, 0, 0);
    const days = Math.round((eventDate - today) / 86400000);

    return `${days === 1 ? 'Falta' : 'Faltan'} ${plural(days, 'día')}`;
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

    const lastIndex = tabs.value.length - 1;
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

    selectTab(tabs.value[nextIndex], nextIndex);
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
const providerList = computed(() => (props.event.packages ?? [])
    .filter((packageOption) => packageOption.is_paid)
    .flatMap((packageOption) => packageOption.providers ?? [])
    .map((provider) => ({
        id: provider.id,
        name: provider.name,
        category: provider.category,
        contact: provider.contact_info || 'Contacto pendiente',
    })));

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
    if (props.event.phase === 'event_day') {
        return 'today';
    }

    if (props.event.phase !== 'planning') {
        return 'completed';
    }

    const days = Math.ceil((new Date(`${String(props.event.event_date).slice(0, 10)}T12:00:00`) - new Date()) / 86400000);

    return days <= 30 ? 'upcoming' : 'planning';
}

function isCategoryFull(category) {
    const editing = guests.value.find((guest) => guest.id === editingGuestId.value);

    if (editing && Number(editing.category_id) === Number(category.id)) {
        return false;
    }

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
        ? `${publicBaseUrl()}/invitacion/categoria/${category.public_uuid}`
        : '';
}

function guestsForCategory(categoryId) {
    return guests.value.filter((guest) => guest.category_id === categoryId);
}

/** Tras editar o eliminar una categoría cambian cupos, mesas e invitados. */
function refreshCategories() {
    cancelEdit();
    guestCategoryFilter.value = 'all';
    router.reload({ only: ['event'], onSuccess: loadGuests });
}

function getXsrfToken() {
    const xsrfCookie = document.cookie.split('; ').find((cookie) => cookie.startsWith('XSRF-TOKEN='));

    return xsrfCookie ? decodeURIComponent(xsrfCookie.slice('XSRF-TOKEN='.length)) : '';
}

function closeCategoryForm() {
    isCategoryFormVisible.value = false;
    newCategoryName.value = '';
    newCategoryQuota.value = '';
}

async function createGuestCategory() {
    if (isCreatingCategory.value) {
        return;
    }

    guestSuccess.value = '';
    guestError.value = '';
    isCreatingCategory.value = true;

    try {
        const category = await requestApi(`/api/events/${props.event.id}/categories`, { method: 'POST', body: { name: newCategoryName.value.trim(), guest_count: Number(newCategoryQuota.value) } });

        guestCategories.value = [...guestCategories.value, category];

        if (Number(category.guest_count) > 0 && !guestForm.value.category_id) {
            guestForm.value.category_id = category.id;
        }

        closeCategoryForm();
        guestSuccess.value = 'Categoría creada correctamente.';
        // El cupo de la categoría general y las mesas cambian en el servidor.
        router.reload({ only: ['event'] });
    } catch (error) {
        guestError.value = error.message;
    } finally {
        isCreatingCategory.value = false;
    }
}

function getValidationMessage(responseData) {
    return Object.values(responseData.errors ?? {})[0]?.[0]
        || responseData.message
        || 'No fue posible completar la operación.';
}

async function loadGuests() {
    isLoadingGuests.value = true;
    guestError.value = '';
    const selectedGuestId = selectedGuest.value?.id ?? null;

    try {
        const response = await fetch(`/api/events/${props.event.id}/guests`, {
            credentials: 'same-origin',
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
        const response = await fetch(editingGuestId.value ? `/api/events/${props.event.id}/guests/${editingGuestId.value}` : `/api/events/${props.event.id}/guests`, {
            method: editingGuestId.value ? 'PATCH' : 'POST',
            credentials: 'same-origin',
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
        const wasEditing = editingGuestId.value !== null;

        if (wasEditing) {
            guests.value = guests.value.map((item) => (item.id === guest.id ? guest : item));
        } else {
            guests.value.unshift(guest);
        }

        selectedGuest.value = guest;
        cancelEdit();
        if (!wasEditing) {
            // La lista nueva se ve desde la primera página.
            guestPage.value = 1;
        }

        guestSuccess.value = wasEditing ? 'Invitado actualizado.' : 'Invitado agregado correctamente.';
        notify.success(wasEditing ? 'Invitado actualizado' : 'Invitado agregado', guest.name);
    } catch (error) {
        guestError.value = error.message || 'No fue posible agregar al invitado.';
        notify.error('No fue posible agregar al invitado', guestError.value);
    } finally {
        isAddingGuest.value = false;
    }
}

function editGuest(guest) {
    editingGuestId.value = guest.id;
    guestForm.value = { name: guest.name, email: guest.email ?? '', category_id: guest.category_id };
    guestSuccess.value = '';
    guestError.value = '';
    nextTick(() => document.getElementById('guest-name')?.focus());
}

function cancelEdit() {
    editingGuestId.value = null;
    guestForm.value = { name: '', email: '', category_id: '' };
}

async function deleteGuest() {
    const guest = guestPendingDeletion.value;
    isDeletingGuest.value = true;
    guestError.value = '';

    try {
        await requestApi(`/api/events/${props.event.id}/guests/${guest.id}`, { method: 'DELETE' });
        guests.value = guests.value.filter((item) => item.id !== guest.id);

        if (selectedGuest.value?.id === guest.id) {
            selectedGuest.value = guests.value[0] ?? null;
        }

        if (editingGuestId.value === guest.id) {
            cancelEdit();
        }

        notify.success('Invitado eliminado', guest.name);
    } catch (error) {
        guestError.value = error.message;
        notify.error('No fue posible eliminar al invitado', error.message);
    } finally {
        isDeletingGuest.value = false;
        guestPendingDeletion.value = null;
    }
}

function showGuestQr(guest) {
    selectedGuest.value = guest;
    invitationSuccess.value = '';
    invitationError.value = '';
}

/** Envía la invitación desde la lista y deja visible su QR con el resultado. */
function emailInvitation(guest) {
    if (isSendingInvitation.value) {
        return;
    }

    showGuestQr(guest);
    sendGuestInvitation();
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
            credentials: 'same-origin',
            headers: {
                Accept: 'application/json',
                'Content-Type': 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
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

function updateGuestSeats(seats) {
    const byId = new Map(seats.map((seat) => [seat.id, seat]));

    guests.value = guests.value.map((guest) => (byId.has(guest.id) ? { ...guest, ...byId.get(guest.id), table: undefined } : guest));
}

onMounted(loadGuests);

async function toggleAttendance(guest) {
    savingAttendanceId.value = guest.id;
    guestError.value = '';

    try {
        const data = await requestApi(`/api/events/${props.event.id}/guests/${guest.id}/attendance`, {
            method: 'PATCH',
            body: { attended: !guest.attended_at },
        });
        guest.attended_at = data.guest.attended_at;
    } catch (error) {
        guestError.value = error.message;
        notify.error('No fue posible registrar la asistencia', error.message);
    } finally {
        savingAttendanceId.value = null;
    }
}

function onQrCheckedIn(checkedGuest) {
    guests.value = guests.value.map((guest) => (
        guest.id === checkedGuest.id
            ? { ...guest, ...checkedGuest }
            : guest
    ));
}

async function assignSeatsAutomatically() {
    isAssigningSeats.value = true;

    try {
        const result = await requestApi(`/api/events/${props.event.id}/seating-assistant`, { method: 'POST' });
        await loadGuests();
        notify.success('Acomodo terminado', `${plural(result.assigned, 'ubicado')} · ${result.unassigned} sin lugar.`);
    } catch (error) {
        notify.error('No fue posible acomodar', error.message);
    } finally {
        isAssigningSeats.value = false;
    }
}
</script>

<template>
    <Head :title="`Detalles de ${event.name}`" />

    <AuthenticatedLayout>
        <ConfirmDialog
            :open="Boolean(guestPendingDeletion)"
            title="Eliminar invitado"
            :message="guestPendingDeletion ? `Se eliminará a «${guestPendingDeletion.name}». Su silla queda libre y su QR deja de funcionar.` : ''"
            :loading="isDeletingGuest"
            @confirm="deleteGuest"
            @cancel="guestPendingDeletion = null"
        />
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

            <EventPhaseBanner :event="event" :guests="guests" />

            <section class="stagger-cards grid gap-4 sm:grid-cols-2 xl:grid-cols-4" aria-label="Resumen del evento">
                <article class="group rounded-xl border border-slate-200 bg-white p-5 shadow-sm transition-all duration-200 hover:-translate-y-0.5 hover:border-blue-200 hover:shadow-md">
                    <span class="grid size-9 place-items-center rounded-lg bg-blue-50 text-blue-600">
                        <AppIcon name="calendar" :size="17" />
                    </span>
                    <p class="mt-3 text-sm font-medium text-slate-500">Fecha y hora</p>
                    <p class="mt-1 text-lg font-bold text-slate-900">{{ formatDate(event.event_date) }} · {{ editableEvent.event_time || '18:00' }}</p>
                </article>
                <article class="group rounded-xl border border-slate-200 bg-white p-5 shadow-sm transition-all duration-200 hover:-translate-y-0.5 hover:border-blue-200 hover:shadow-md">
                    <span class="grid size-9 place-items-center rounded-lg bg-violet-50 text-violet-600">
                        <AppIcon name="map-pin" :size="17" />
                    </span>
                    <p class="mt-3 text-sm font-medium text-slate-500">Ubicación</p>
                    <p class="mt-1 truncate text-lg font-bold text-slate-900">{{ editableEvent.venue?.name ?? (editableEvent.custom_width_m && editableEvent.custom_height_m ? `Espacio propio (${editableEvent.custom_width_m} × ${editableEvent.custom_height_m} m)` : 'Salón por definir') }}</p>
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
                    <p class="mt-3 text-sm font-medium text-slate-500">{{ permissions.viewBudget ? 'Presupuesto' : 'Plan' }}</p>
                    <p class="mt-1 text-lg font-bold text-slate-900">{{ !permissions.viewBudget ? event.plan.name : Number(event.total_budget) > 0 ? formatCurrency(event.total_budget) : 'Sin definir' }}</p>
                </article>
            </section>

            <section class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
                <nav class="flex gap-1 overflow-x-auto border-b border-slate-200 px-3 sm:px-5" role="tablist" aria-label="Secciones del evento">
                    <button
                        v-for="(tab, index) in tabs"
                        :key="tab"
                        :ref="(element) => { if (element) tabButtons[index] = element; }"
                        :id="`event-tab-${tabIds[tab]}`"
                        type="button"
                        role="tab"
                        :aria-selected="activeTab === tab"
                        :aria-controls="`event-tabpanel-${tabIds[tab]}`"
                        :tabindex="activeTab === tab ? 0 : -1"
                        class="relative inline-flex shrink-0 items-center gap-2 border-b-2 px-4 py-4 text-sm font-semibold transition-all duration-200"
                        :class="activeTab === tab ? 'border-blue-500 text-blue-600' : 'border-transparent text-slate-500 hover:-translate-y-px hover:text-slate-900'"
                        @click="selectTab(tab, index)"
                        @keydown="handleTabKeydown($event, index)"
                    ><AppIcon :name="tabIcons[tab]" :size="16" />{{ tab }}</button>
                </nav>

                <div class="p-5 sm:p-7">
                    <section v-if="activeTab === 'Salón'" id="event-tabpanel-1" class="animate-fade-in" role="tabpanel" aria-label="Salón" aria-labelledby="event-tab-1">
                        <div v-if="permissions.useSeatingAssistant" class="mb-5 flex flex-wrap items-center justify-between gap-3 rounded-xl border border-violet-200 bg-violet-50 p-4">
                            <div><p class="text-sm font-bold text-slate-900">Asistente de acomodo</p><p class="text-sm text-slate-600">Sienta a los invitados sin lugar en las mesas de su categoría.</p></div>
                            <button type="button" class="inline-flex min-h-11 items-center gap-2 rounded-xl bg-violet-600 px-4 text-sm font-bold text-white hover:bg-violet-700 disabled:opacity-60" :disabled="isAssigningSeats" @click="assignSeatsAutomatically">
                                <LoadingSpinner v-if="isAssigningSeats" :size="15" label="Acomodando" /><AppIcon v-else name="sparkles" :size="15" />
                                {{ isAssigningSeats ? 'Acomodando…' : 'Acomodar automáticamente' }}
                            </button>
                        </div>
                        <TableCanvas
                            :key="event.id"
                            :event="editableEvent"
                            :venues="venues"
                            :tables="editableTables"
                            :spaces="editableSpaces"
                            :guests="guests"
                            :read-only="!permissions.manageLayout"
                            @close="activeTab = 'Info'"
                            @tables-change="editableTables = $event"
                            @spaces-change="editableSpaces = $event"
                            @event-updated="handleEventUpdated"
                            @guest-seats="updateGuestSeats"
                            @guests-refresh="loadGuests"
                        />
                    </section>

                    <section v-else-if="activeTab === 'Invitados'" id="event-tabpanel-0" class="animate-fade-in space-y-6" role="tabpanel" aria-label="Invitados" aria-labelledby="event-tab-0">
                        <div class="flex flex-wrap items-start justify-between gap-3">
                            <div>
                                <h2 class="text-xl font-bold text-slate-950">Lista de invitados</h2>
                                <p class="mt-1 text-sm text-slate-500">{{ permissions.manageGuests ? 'Agrega y organiza a las personas que asistirán.' : permissions.checkIn ? 'Registra quién va llegando al evento con el escáner QR o de forma manual.' : 'Consulta quién confirmó y quién asistió.' }}</p>
                            </div>
                            <button
                                v-if="permissions.checkIn"
                                type="button"
                                class="inline-flex min-h-11 items-center gap-2 rounded-xl px-4 text-sm font-bold transition"
                                :class="showQrScanner ? 'border border-emerald-300 bg-emerald-50 text-emerald-800' : 'bg-emerald-600 text-white hover:bg-emerald-700'"
                                :aria-expanded="showQrScanner"
                                @click="showQrScanner = !showQrScanner"
                            >
                                <AppIcon name="qr-code" :size="16" />
                                {{ showQrScanner ? 'Ocultar escáner QR' : 'Escanear QR' }}
                            </button>
                        </div>
                        <QrCheckInScanner v-if="permissions.checkIn && showQrScanner" :event-id="event.id" @checked-in="onQrCheckedIn" />
                        <div v-if="guestSuccess" class="animate-pop-in flex items-start gap-2.5 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-800" role="status">
                            <AppIcon name="check" :size="17" class="mt-0.5 shrink-0" />
                            {{ guestSuccess }}
                        </div>
                        <div v-if="guestError" class="animate-pop-in flex items-start gap-2.5 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm font-medium text-rose-800" role="alert">
                            <AppIcon name="alert-triangle" :size="17" class="mt-0.5 shrink-0" />
                            {{ guestError }}
                        </div>
                        <div v-if="permissions.manageGuests" class="flex justify-end">
                            <button type="button" class="inline-flex min-h-11 items-center gap-2 rounded-xl border border-blue-200 bg-white px-4 text-sm font-bold text-blue-700 transition hover:bg-blue-50" :aria-expanded="isCategoryFormVisible" @click="isCategoryFormVisible = !isCategoryFormVisible; guestError = ''">
                                <AppIcon name="plus" :size="15" />Nueva categoría
                            </button>
                        </div>
                        <form v-if="permissions.manageGuests && isCategoryFormVisible" class="flex flex-wrap items-end gap-3 rounded-xl border border-blue-100 bg-blue-50/50 p-4" @submit.prevent="createGuestCategory">
                            <label class="min-w-56 flex-1 space-y-1.5 text-sm font-semibold text-slate-700">Nombre de la categoría
                                <input v-model.trim="newCategoryName" required maxlength="100" type="text" placeholder="Ej. Familia, Amigos" class="w-full rounded-lg border border-slate-200 bg-white px-3 py-2.5 font-normal outline-none focus:border-blue-400 focus:ring-4 focus:ring-blue-50">
                            </label>
                            <label class="w-40 space-y-1.5 text-sm font-semibold text-slate-700">Cupo
                                <input v-model="newCategoryQuota" required min="1" :max="freeCategoryQuota" step="1" type="number" class="w-full rounded-lg border border-slate-200 bg-white px-3 py-2.5 font-normal outline-none focus:border-blue-400 focus:ring-4 focus:ring-blue-50">
                            </label>
                            <button type="submit" :disabled="isCreatingCategory || !newCategoryName || !freeCategoryQuota" class="min-h-11 rounded-lg bg-blue-600 px-5 text-sm font-bold text-white hover:bg-blue-700 disabled:cursor-not-allowed disabled:bg-slate-300">{{ isCreatingCategory ? 'Creando…' : 'Crear categoría' }}</button>
                            <button type="button" :disabled="isCreatingCategory" class="min-h-11 rounded-lg border border-slate-200 bg-white px-4 text-sm font-semibold text-slate-600 hover:bg-slate-50" @click="closeCategoryForm">Cancelar</button>
                            <p class="w-full text-xs text-slate-500">{{ freeCategoryQuota ? `${freeCategoryQuota === 1 ? 'Hay 1 lugar libre' : `Hay ${freeCategoryQuota} lugares libres`}. Se descuentan de la categoría general.` : 'No quedan lugares libres: amplía el total de invitados.' }}</p>
                        </form>
                        <div v-if="permissions.manageGuests && !guestCategories.length" class="flex items-start gap-2.5 rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800">
                            <AppIcon name="alert-triangle" :size="17" class="mt-0.5 shrink-0" />
                            Agrega categorías de invitados a este evento antes de registrar invitados.
                        </div>
                        <form v-if="permissions.manageGuests" class="grid gap-4 rounded-xl border border-slate-200 bg-slate-50 p-4 md:grid-cols-[1fr_1fr_1fr_auto]" @submit.prevent="addGuest">
                            <label class="space-y-1.5 text-sm font-semibold text-slate-700">Nombre
                                <input id="guest-name" v-model="guestForm.name" required type="text" placeholder="Nombre del invitado" class="w-full rounded-lg border border-slate-200 bg-white px-3 py-2.5 font-normal outline-none focus:border-blue-400 focus:ring-4 focus:ring-blue-50">
                            </label>
                            <label class="space-y-1.5 text-sm font-semibold text-slate-700">Correo
                                <input v-model="guestForm.email" type="email" placeholder="correo@ejemplo.com (opcional)" class="w-full rounded-lg border border-slate-200 bg-white px-3 py-2.5 font-normal outline-none focus:border-blue-400 focus:ring-4 focus:ring-blue-50">
                            </label>
                            <label class="space-y-1.5 text-sm font-semibold text-slate-700">Categoría
                                <select v-model="guestForm.category_id" required class="w-full rounded-lg border border-slate-200 bg-white px-3 py-2.5 font-normal outline-none focus:border-blue-400 focus:ring-4 focus:ring-blue-50">
                                    <option disabled value="">Selecciona una categoría</option>
                                    <option v-for="category in guestCategories" :key="category.id" :value="category.id" :disabled="isCategoryFull(category)">{{ category.name }} · {{ guestCountsByCategory[category.id] ?? 0 }}/{{ category.guest_count }}</option>
                                </select>
                            </label>
                            <button type="submit" :disabled="!guestCategories.length || isLoadingGuests || isAddingGuest" class="inline-flex items-center justify-center gap-2 self-end rounded-lg bg-blue-600 px-5 py-2.5 text-sm font-bold text-white transition-all duration-200 hover:-translate-y-0.5 hover:bg-blue-700 active:translate-y-0 active:scale-[.98] disabled:cursor-not-allowed disabled:bg-slate-300 disabled:hover:translate-y-0">
                                <LoadingSpinner v-if="isAddingGuest" :size="15" label="Agregando invitado" />
                                <AppIcon v-else :name="editingGuestId ? 'check' : 'plus'" :size="15" />
                                {{ isAddingGuest ? 'Guardando…' : editingGuestId ? 'Guardar' : 'Agregar' }}
                            </button>
                            <button v-if="editingGuestId" type="button" class="text-left text-sm font-bold text-slate-600 hover:text-slate-900 md:col-span-4" @click="cancelEdit">Cancelar edición</button>
                        </form>
                        <div class="rounded-xl border border-slate-200 bg-white p-4 shadow-sm">
                            <div class="flex flex-wrap items-center justify-between gap-3">
                                <div>
                                    <p class="text-sm font-bold text-slate-900">Avance de confirmaciones</p>
                                    <p class="mt-0.5 text-xs text-slate-500">{{ guestResponseStats.confirmed }} de {{ plural(guestResponseStats.total, 'invitado confirmado', 'invitados confirmados') }}</p>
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
                                <thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-500"><tr><th class="px-4 py-3 font-semibold">Nombre</th><th class="px-4 py-3 font-semibold">Correo</th><th class="px-4 py-3 font-semibold">Categoría</th><th class="px-4 py-3 font-semibold">Estatus</th><th v-if="permissions.viewLayout" class="px-4 py-3 font-semibold">Silla</th><th v-if="showsAttendance" class="px-4 py-3 font-semibold">Asistencia</th><th class="px-4 py-3 font-semibold">QR</th></tr></thead>
                                <tbody class="divide-y divide-slate-100">
                                    <tr v-for="guest in pagedGuests" :key="guest.id" class="transition hover:bg-slate-50/70"><td class="px-4 py-3 font-semibold text-slate-800">{{ guest.name }}</td><td class="px-4 py-3 text-slate-500">{{ guest.email || '—' }}</td><td class="px-4 py-3 text-slate-500"><span class="inline-flex items-center gap-2"><span v-if="guest.category" class="size-2.5 shrink-0 rounded-full" :style="{ backgroundColor: guest.category.color || '#64748b' }"></span>{{ guest.category?.name ?? '—' }}</span></td><td class="px-4 py-3"><StatusBadge :status="guest.invitation_status ?? 'pending'" show-icon /></td><td v-if="permissions.viewLayout" class="px-4 py-3 text-slate-500">{{ guest.table ? 'Mesa ' + guest.table.table_number + ' · ' + guest.seat_number : '—' }}</td><td v-if="showsAttendance" class="px-4 py-3"><button v-if="permissions.checkIn" type="button" class="min-h-10 rounded-lg border px-3 text-xs font-bold disabled:opacity-50" :class="guest.attended_at ? 'border-emerald-600 bg-emerald-600 text-white' : 'border-slate-300 bg-white text-slate-700 hover:border-emerald-500'" :aria-pressed="Boolean(guest.attended_at)" :aria-label="`Asistencia de ${guest.name}`" :disabled="savingAttendanceId === guest.id" @click="toggleAttendance(guest)">{{ guest.attended_at ? '✓ Llegó' : 'Marcar llegada' }}</button><StatusBadge v-else :status="guest.attended_at ? 'success' : 'neutral'" :label="guest.attended_at ? 'Asistió' : 'Faltó'" show-icon /></td><td class="px-4 py-3"><div class="flex items-center gap-3"><button type="button" class="font-semibold text-blue-600 hover:text-blue-700" @click="showGuestQr(guest)">Ver QR</button><button type="button" class="text-slate-400 transition hover:text-slate-700" aria-label="Copiar enlace de invitación" title="Copiar enlace" @click="copyText(guestInvitationUrl(guest), 'Enlace copiado', `Invitación de ${guest.name}`)"><AppIcon name="copy" :size="14" /></button><template v-if="permissions.manageGuests"><button v-if="guest.email" type="button" class="text-slate-400 transition hover:text-blue-700 disabled:opacity-40" :aria-label="`Enviar invitación por correo a ${guest.name}`" title="Enviar invitación por correo" :disabled="isSendingInvitation" @click="emailInvitation(guest)"><AppIcon name="mail" :size="14" /></button><button type="button" class="text-slate-400 transition hover:text-blue-700" :aria-label="`Editar a ${guest.name}`" title="Editar" @click="editGuest(guest)"><AppIcon name="edit" :size="14" /></button><button type="button" class="text-slate-400 transition hover:text-rose-600" :aria-label="`Eliminar a ${guest.name}`" title="Eliminar" @click="guestPendingDeletion = guest"><AppIcon name="trash" :size="14" /></button></template></div></td></tr>
                                    <tr v-if="isLoadingGuests">
                                        <td :colspan="guestColumns" class="px-4 py-10 text-center text-slate-500">
                                            <span class="inline-flex items-center gap-2">
                                                <LoadingSpinner :size="16" label="Cargando invitados" />
                                                Cargando invitados…
                                            </span>
                                        </td>
                                    </tr>
                                    <tr v-else-if="!filteredGuests.length">
                                        <td :colspan="guestColumns" class="px-4 py-10 text-center text-slate-500">
                                            <span class="inline-flex items-center gap-2">
                                                <AppIcon :name="guests.length ? 'search' : 'users'" :size="17" class="text-slate-400" />
                                                {{ guests.length ? 'No hay invitados que coincidan con los filtros.' : 'Aún no hay invitados agregados.' }}
                                            </span>
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                        <nav v-if="guestPageCount > 1" class="flex flex-wrap items-center justify-between gap-3" aria-label="Páginas de invitados">
                            <p class="text-sm text-slate-500" role="status">{{ (guestPage - 1) * guestsPerPage + 1 }}–{{ Math.min(guestPage * guestsPerPage, filteredGuests.length) }} de {{ plural(filteredGuests.length, 'invitado') }}</p>
                            <div class="flex items-center gap-2">
                                <button type="button" class="min-h-11 rounded-lg border border-slate-200 bg-white px-4 text-sm font-semibold text-slate-700 hover:bg-slate-50 disabled:cursor-not-allowed disabled:opacity-50" :disabled="guestPage === 1" @click="guestPage -= 1">Anterior</button>
                                <span class="text-sm font-semibold text-slate-700">{{ guestPage }} / {{ guestPageCount }}</span>
                                <button type="button" class="min-h-11 rounded-lg border border-slate-200 bg-white px-4 text-sm font-semibold text-slate-700 hover:bg-slate-50 disabled:cursor-not-allowed disabled:opacity-50" :disabled="guestPage === guestPageCount" @click="guestPage += 1">Siguiente</button>
                            </div>
                        </nav>
                        <div v-if="permissions.manageGuests" class="mt-6 space-y-3">
                            <div>
                                <h3 class="text-base font-bold text-slate-900">Invitaciones por categoría</h3>
                                <p class="mt-1 text-sm text-slate-500">Comparte el QR de una categoría con todo su grupo. Cada invitado podrá responder y aquí verás el avance.</p>
                            </div>
                            <div class="grid gap-4 md:grid-cols-2 xl:grid-cols-3">
                                <GuestCategoryCard
                                    v-for="category in guestCategories"
                                    :key="category.id"
                                    :event-id="event.id"
                                    :category="category"
                                    :guests="guestsForCategory(category.id)"
                                    :free-quota="freeCategoryQuota"
                                    :url="categoryQrValue(category)"
                                    @changed="refreshCategories"
                                />
                                <p v-if="!guestCategories.length" class="rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800 md:col-span-2 xl:col-span-3">Agrega categorías de invitados para generar invitaciones grupales.</p>
                            </div>
                        </div>
                        <div v-if="selectedGuest" class="mx-auto flex max-w-2xl flex-col items-center gap-5 rounded-xl border border-slate-200 bg-slate-50 p-6 text-center sm:flex-row sm:text-left">
                            <div class="rounded-xl bg-white p-3 shadow-sm"><QrcodeVue :value="invitationUrl" :size="168" level="M" render-as="svg" /></div>
                            <div class="flex-1">
                                <p class="text-xs font-bold uppercase tracking-wide text-blue-600">QR del invitado</p>
                                <h3 class="mt-1 text-lg font-bold text-slate-950">{{ selectedGuest.name }}</h3>
                                <p class="mt-2 text-sm text-slate-500">Código personal: al escanearlo se abren los detalles del evento. Puedes enviarlo a su correo.</p>
                                <p class="mt-2 break-all font-mono text-xs text-slate-500">{{ selectedGuest.qr_token }}</p>
                                <button v-if="permissions.manageGuests && selectedGuest.email" type="button" :disabled="isSendingInvitation" class="mt-4 inline-flex items-center gap-2 rounded-lg bg-blue-600 px-4 py-2 text-sm font-bold text-white transition-all duration-200 hover:-translate-y-0.5 hover:bg-blue-700 active:translate-y-0 active:scale-[.98] disabled:cursor-not-allowed disabled:bg-slate-300 disabled:hover:translate-y-0" @click="sendGuestInvitation">
                                    <LoadingSpinner v-if="isSendingInvitation" :size="14" label="Enviando invitación" />
                                    <AppIcon v-else name="mail" :size="15" />
                                    {{ isSendingInvitation ? 'Enviando…' : 'Enviar invitación por correo' }}
                                </button>
                                <p v-else-if="permissions.manageGuests" class="mt-4 inline-flex items-center gap-1.5 text-xs font-semibold text-amber-700">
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
                        <label class="mt-5 w-full max-w-xs space-y-1.5 text-left text-sm font-semibold text-slate-700">Mostrar el código de
                            <select v-model="qrGuestId" class="min-h-11 w-full rounded-lg border border-slate-200 bg-white px-3 font-normal outline-none focus:border-blue-400 focus:ring-4 focus:ring-blue-50">
                                <option value="">El evento (identificador)</option>
                                <option v-for="guest in guests" :key="guest.id" :value="guest.id">{{ guest.name }}{{ guest.category ? ` · ${guest.category.name}` : '' }}</option>
                            </select>
                        </label>
                        <div class="mt-6 rounded-xl bg-white p-4 shadow-sm"><QrcodeVue :value="qrTabValue" :size="240" level="M" render-as="svg" /></div>
                        <p v-if="qrGuest" class="mt-4 text-sm text-slate-500">Invitación personal de {{ qrGuest.name }}: al escanearlo se abre su página.</p>
                        <p v-else class="mt-4 text-sm text-slate-500">Identificador del evento. Para invitar, elige a una persona o comparte el QR de su categoría.</p>
                        <p class="mt-2 break-all font-mono text-xs text-slate-500">{{ qrTabValue }}</p>
                        <div class="mt-5 flex flex-wrap justify-center gap-2">
                            <button type="button" class="inline-flex items-center gap-2 rounded-lg border border-slate-200 bg-white px-4 py-2.5 text-sm font-bold text-slate-700 transition hover:-translate-y-0.5 hover:border-blue-200 hover:text-blue-700 active:translate-y-0" @click="copyText(qrGuest ? qrGuest.qr_token : eventQrValue, 'Código copiado', 'El código quedó en tu portapapeles.')">
                                <AppIcon name="copy" :size="15" />
                                Copiar código
                            </button>
                            <button v-if="qrGuest" type="button" class="inline-flex items-center gap-2 rounded-lg bg-blue-600 px-4 py-2.5 text-sm font-bold text-white transition hover:-translate-y-0.5 hover:bg-blue-700 active:translate-y-0" @click="copyText(qrTabValue, 'Enlace copiado', 'Comparte la invitación personal de este invitado.')">
                                <AppIcon name="external-link" :size="15" />
                                Copiar enlace
                            </button>
                        </div>
                    </section>

                    <section v-else-if="activeTab === 'Seguimiento'" id="event-tabpanel-3" class="animate-fade-in space-y-5" role="tabpanel" aria-label="Seguimiento de proveedores" aria-labelledby="event-tab-3">
                        <div class="flex flex-wrap items-center justify-between gap-3">
                            <div>
                                <h2 class="text-xl font-bold text-slate-950">Seguimiento de proveedores</h2>
                                <p class="mt-1 text-sm text-slate-500">Chatea con cada proveedor, acuerden la fecha de entrega y realiza el pago previo para activar su QR.</p>
                            </div>
                            <Link v-if="permissions.managePackages" :href="`/events/${event.id}/packages`" class="inline-flex min-h-11 items-center gap-2 rounded-xl bg-blue-600 px-5 text-sm font-bold text-white hover:bg-blue-700"><AppIcon name="plus" :size="15" /> Solicitar paquetes o servicios</Link>
                        </div>
                        <OrganizerBookingsPanel
                            :event-id="event.id"
                            :initial-bookings="providerBookings"
                            :can-manage="Boolean(permissions.managePackages)"
                        />
                        <p v-if="!providerBookings.length && !providerList.length" class="rounded-xl border border-dashed border-slate-300 bg-slate-50 px-4 py-10 text-center text-sm text-slate-500">Todavía no has solicitado proveedores para este evento.</p>
                        <div v-if="!providerBookings.length && providerList.length" class="grid gap-4 md:grid-cols-2 xl:grid-cols-3">
                            <article v-for="provider in providerList" :key="provider.id" class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
                                <div class="flex items-start justify-between gap-3">
                                    <div><p class="text-xs font-bold uppercase tracking-wide text-blue-600">{{ provider.category }}</p><h3 class="mt-1 font-bold text-slate-900">{{ provider.name }}</h3></div>
                                    <StatusBadge status="success" label="Contratado" show-icon />
                                </div>
                                <dl class="mt-5 space-y-3 border-t border-slate-100 pt-4 text-sm">
                                    <div class="flex justify-between gap-3"><dt class="text-slate-500">Fecha de entrega</dt><dd class="font-semibold text-slate-700">Por confirmar</dd></div>
                                    <div class="flex justify-between gap-3"><dt class="text-slate-500">Contacto</dt><dd class="truncate font-semibold text-slate-700">{{ provider.contact }}</dd></div>
                                </dl>
                            </article>
                        </div>
                    </section>

                    <section v-else-if="activeTab === 'Evento'" id="event-tabpanel-4" class="animate-fade-in" role="tabpanel" aria-label="Álbum del evento" aria-labelledby="event-tab-4">
                        <EventAlbum :event-id="event.id" />
                    </section>

                    <section v-else id="event-tabpanel-5" class="animate-fade-in space-y-5" role="tabpanel" aria-label="Información del evento" aria-labelledby="event-tab-5">
                        <div><h2 class="text-xl font-bold text-slate-950">Información del evento</h2><p class="mt-1 text-sm text-slate-500">Detalles y preferencias de organización.</p></div>
                        <dl class="grid gap-4 sm:grid-cols-2">
                            <div class="rounded-xl bg-slate-50 p-4"><dt class="text-sm text-slate-500">Categoría</dt><dd class="mt-1 font-semibold text-slate-900">{{ event.category }}</dd></div>
                            <div class="rounded-xl bg-slate-50 p-4"><dt class="text-sm text-slate-500">Salón</dt><dd class="mt-1 font-semibold text-slate-900">{{ editableEvent.venue?.name ?? (editableEvent.custom_width_m && editableEvent.custom_height_m ? `Espacio propio (${editableEvent.custom_width_m} × ${editableEvent.custom_height_m} m)` : 'Por seleccionar') }}</dd></div>
                            <div class="rounded-xl bg-slate-50 p-4"><dt class="text-sm text-slate-500">Dirección</dt><dd class="mt-1 font-semibold text-slate-900">{{ editableEvent.venue?.address ?? (editableEvent.custom_width_m ? 'Espacio propio del organizador' : 'Pendiente') }}</dd></div>
                            <div class="rounded-xl bg-slate-50 p-4"><dt class="text-sm text-slate-500">Identificador público</dt><dd class="mt-1 break-all font-semibold text-slate-900">{{ event.public_uuid }}</dd></div>
                        </dl>
                        <div class="rounded-xl border border-slate-200 p-4"><h3 class="text-sm font-semibold text-slate-700">Reglamento</h3><p class="mt-2 whitespace-pre-line text-sm leading-6 text-slate-500">{{ event.rules || 'No se ha agregado un reglamento.' }}</p></div>
                        <EventSettingsForm v-if="permissions.update" :key="editableEvent.updated_at" :event="editableEvent" />
                        <EventActivityLog v-if="permissions.viewActivityLog" :event-id="event.id" />
                    </section>
                </div>
            </section>
        </div>
    </AuthenticatedLayout>
</template>
