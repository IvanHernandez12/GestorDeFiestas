<script>
/**
 * @empresa Bigbitbyte
 * @autor Ivan Hernandez Hinojosa
 * @creado 24/noviembre/2026
 * @modificado 05/diciembre/2026
 * @descripción Presenta el formulario para crear un evento y buscar un salón.
 */

let mapsLibraryPromise;
</script>

<script setup>
import { computed, onBeforeUnmount, onMounted, reactive, ref, watch } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import { importLibrary, setOptions } from '@googlemaps/js-api-loader';
import AppIcon from '../../Components/AppIcon.vue';
import AuthenticatedLayout from '../../Layouts/AuthenticatedLayout.vue';
import LoadingSpinner from '../../Components/LoadingSpinner.vue';
import ConfirmEventDateDialog from '../../Components/ConfirmEventDateDialog.vue';

const props = defineProps({
    categoryColors: {
        type: Array,
        default: () => ['#3B82F6', '#8B5CF6', '#10B981', '#F59E0B', '#EC4899'],
    },
    blockedReason: { type: String, default: null },
    activeEventId: { type: Number, default: null },
    maxGuests: { type: Number, required: true },
    planName: { type: String, default: 'Gratuito' },
    minEventDate: { type: String, required: true },
    maxEventDate: { type: String, required: true },
});

const colorLabels = {
    '#3B82F6': 'Azul',
    '#8B5CF6': 'Violeta',
    '#10B981': 'Esmeralda',
    '#F59E0B': 'Ámbar',
    '#EC4899': 'Rosa',
};

const maxCategories = 5;
const allowedCategoryColors = computed(() =>
    props.categoryColors
        .slice(0, maxCategories)
        .map((hex) => ({ hex, label: colorLabels[hex] ?? hex })),
);

const form = reactive({
    name: '',
    category: '',
    event_date: '',
    event_time: '18:00',
    guest_count: '',
    rules: '',
    venue_id: '',
});

let nextCategoryUid = 3;
const guestCategories = ref([
    { uid: 1, name: 'Categoría 1', guest_count: 0, priority: 1, color: '#3B82F6' },
    { uid: 2, name: 'Categoría 2', guest_count: 0, priority: 2, color: '#8B5CF6' },
]);
const isConfirmingDate = ref(false);
const venueSearch = ref('');
const venues = ref([]);
const selectedVenue = ref(null);
const isSearching = ref(false);
const isSubmitting = ref(false);
const hasCreatedEvent = ref(false);
const errors = ref({});
const errorMessage = ref('');
const searchError = ref('');
const mapElement = ref(null);
const mapInstance = ref(null);
const mapError = ref('');
let mapMarker;
let searchTimer;
let searchController;

const hasMapsKey = Boolean(import.meta.env.VITE_GOOGLE_MAPS_API_KEY);
const tolucaCenter = { lat: 19.2826, lng: -99.6557 };
const assignedGuestCount = computed(() =>
    guestCategories.value.reduce((total, category) => total + Number(category.guest_count || 0), 0),
);
const remainingGuestCount = computed(() =>
    Math.max(0, Number(form.guest_count || 0) - assignedGuestCount.value),
);
const categoriesFitGuestCount = computed(() =>
    Number(form.guest_count) > 0 && assignedGuestCount.value <= Number(form.guest_count),
);
const canAddGuestCategory = computed(() =>
    guestCategories.value.length < maxCategories
    && Number(form.guest_count || 0) > 0
    && remainingGuestCount.value > 0,
);
const hasEmptyCategoryName = computed(() =>
    guestCategories.value.some((category) => !category.name.trim()),
);
const hasReservedCategoryName = computed(() =>
    guestCategories.value.some((category) => ['categoría general', 'categoria general'].includes(category.name.trim().toLowerCase())),
);
const hasDuplicateCategoryNames = computed(() => {
    const names = guestCategories.value
        .map((category) => category.name.trim().toLowerCase())
        .filter(Boolean);

    return new Set(names).size !== names.length;
});
const hasEmptyCategoryCount = computed(() =>
    guestCategories.value.some((category) => Number(category.guest_count || 0) < 1),
);
const hasInvalidCategoryColor = computed(() => {
    const validHexes = allowedCategoryColors.value.map((color) => color.hex);

    return guestCategories.value.some((category) => !validHexes.includes(category.color));
});
const hasDuplicateCategoryColors = computed(() => {
    const colors = guestCategories.value.map((category) => category.color).filter(Boolean);

    return new Set(colors).size !== colors.length;
});
const areCategoriesValid = computed(() =>
    guestCategories.value.length <= maxCategories
    && categoriesFitGuestCount.value
    && !hasEmptyCategoryName.value
    && !hasReservedCategoryName.value
    && !hasDuplicateCategoryNames.value
    && !hasEmptyCategoryCount.value
    && !hasInvalidCategoryColor.value
    && !hasDuplicateCategoryColors.value,
);
const completionItems = computed(() => [
    { label: 'Datos básicos', done: Boolean(form.name.trim() && form.category && form.event_date) },
    { label: 'Cantidad de invitados', done: Number(form.guest_count) > 0 && Number(form.guest_count) <= props.maxGuests },
    { label: 'Distribución de invitados', done: areCategoriesValid.value },
]);
const completionPercent = computed(() => Math.round((completionItems.value.filter((item) => item.done).length / completionItems.value.length) * 100));
const formattedMinEventDate = computed(() =>
    new Intl.DateTimeFormat('es-MX', { weekday: 'long', day: 'numeric', month: 'long' })
        .format(new Date(`${props.minEventDate}T12:00:00`)),
);
function nextCategoryDefaultName() {
    const usedNames = new Set(
        guestCategories.value.map((category) => category.name.trim().toLowerCase()),
    );
    let number = 1;

    while (usedNames.has(`categoría ${number}`)) {
        number++;
    }

    return `Categoría ${number}`;
}

function nextAvailableCategoryColor() {
    const usedColors = new Set(guestCategories.value.map((category) => category.color));

    return allowedCategoryColors.value.find((color) => !usedColors.has(color.hex))?.hex
        ?? allowedCategoryColors.value[guestCategories.value.length % allowedCategoryColors.value.length].hex;
}

function addGuestCategory() {
    if (!canAddGuestCategory.value) {
        return;
    }

    guestCategories.value.push({
        uid: nextCategoryUid++,
        name: nextCategoryDefaultName(),
        guest_count: 1,
        priority: guestCategories.value.length + 1,
        color: nextAvailableCategoryColor(),
    });
}

function removeGuestCategory(index) {
    guestCategories.value.splice(index, 1);

    guestCategories.value.forEach((category, categoryIndex) => {
        category.priority = categoryIndex + 1;
    });
}

function categoryUsingColor(targetCategory, hex) {
    return guestCategories.value.find(
        (category) => category.uid !== targetCategory.uid && category.color === hex,
    ) ?? null;
}

function isColorUsedByOtherCategory(targetCategory, hex) {
    return categoryUsingColor(targetCategory, hex) !== null;
}

function selectCategoryColor(category, hex) {
    if (
        allowedCategoryColors.value.some((color) => color.hex === hex)
        && !isColorUsedByOtherCategory(category, hex)
    ) {
        category.color = hex;
    }
}

function blockNonNumericKeydown(event) {
    if (event.ctrlKey || event.metaKey || event.altKey) {
        return;
    }

    const allowedControlKeys = [
        'Backspace',
        'Delete',
        'Tab',
        'Escape',
        'Enter',
        'ArrowLeft',
        'ArrowRight',
        'ArrowUp',
        'ArrowDown',
        'Home',
        'End',
    ];

    if (allowedControlKeys.includes(event.key)) {
        return;
    }

    if (!/^\d$/.test(event.key)) {
        event.preventDefault();
    }
}

function handleIntegerPaste(event) {
    const pastedText = event.clipboardData?.getData('text') ?? '';

    if (!/^\d+$/.test(pastedText.trim())) {
        event.preventDefault();
    }
}

function handleGuestCountInput(event) {
    const digits = event.target.value.replace(/\D+/g, '').replace(/^0+/, '').slice(0, 6);
    form.guest_count = digits;
    event.target.value = digits;
}

function handleCategoryGuestCountInput(category, event) {
    const digits = event.target.value.replace(/\D+/g, '').replace(/^0+/, '').slice(0, 6);
    category.guest_count = digits ? Number(digits) : 0;
    event.target.value = digits;
}

function syncCategoryGuestCountOnBlur(category, event) {
    event.target.value = String(Number(category.guest_count || 0));
}

function getXsrfToken() {
    const xsrfCookie = document.cookie.split('; ').find((cookie) => cookie.startsWith('XSRF-TOKEN='));

    return xsrfCookie ? decodeURIComponent(xsrfCookie.slice('XSRF-TOKEN='.length)) : '';
}

function formatCurrency(value) {
    return new Intl.NumberFormat('es-MX', {
        style: 'currency',
        currency: 'MXN',
        maximumFractionDigits: 0,
    }).format(Number(value ?? 0));
}

async function searchVenues() {
    searchController?.abort();
    searchController = new AbortController();
    const params = new URLSearchParams();

    if (Number(form.guest_count) > 0) {
        params.set('capacity', String(form.guest_count));
    }

    if (venueSearch.value.trim()) {
        params.set('name', venueSearch.value.trim());
    }

    isSearching.value = true;
    searchError.value = '';

    try {
        const query = params.toString();
        const response = await fetch(`/api/venues/search${query ? `?${query}` : ''}`, {
            headers: { Accept: 'application/json' },
            signal: searchController.signal,
        });

        if (!response.ok) {
            throw new Error('No fue posible cargar los salones.');
        }

        venues.value = await response.json();
    } catch (error) {
        if (error.name !== 'AbortError') {
            searchError.value = error.message || 'No fue posible cargar los salones.';
        }
    } finally {
        isSearching.value = false;
    }
}

function selectVenue(venue) {
    selectedVenue.value = venue;
    form.venue_id = venue.id;
    delete errors.value.venue_id;

    const venuePosition = {
        lat: Number(venue.lat),
        lng: Number(venue.lng),
    };

    mapInstance.value?.panTo(venuePosition);
    mapInstance.value?.setZoom(15);

    if (mapMarker) {
        mapMarker.setPosition(venuePosition);
    } else if (mapInstance.value) {
        mapMarker = new google.maps.Marker({
            map: mapInstance.value,
            position: venuePosition,
            title: venue.name,
        });
    }
}

async function initializeMap() {
    const apiKey = import.meta.env.VITE_GOOGLE_MAPS_API_KEY;

    if (!apiKey) {
        return;
    }

    try {
        if (!mapsLibraryPromise) {
            setOptions({ key: apiKey, v: 'weekly' });
            mapsLibraryPromise = importLibrary('maps');
        }

        const { Map } = await mapsLibraryPromise;

        mapInstance.value = new Map(mapElement.value, {
            center: tolucaCenter,
            zoom: 12,
            mapTypeControl: false,
            streetViewControl: false,
            fullscreenControl: true,
        });

        if (selectedVenue.value) {
            selectVenue(selectedVenue.value);
        }
    } catch {
        mapError.value = 'El mapa no está disponible por ahora. Elige tu salón en la lista.';
    }
}

function submitEvent() {
    if (isSubmitting.value || hasCreatedEvent.value || !areCategoriesValid.value) {
        return;
    }

    errors.value = {};
    errorMessage.value = '';

    const guestCountValue = Number(form.guest_count);

    if (!Number.isInteger(guestCountValue) || guestCountValue < 1 || guestCountValue > props.maxGuests) {
        errors.value.guest_count = [`El plan ${props.planName} permite entre 1 y ${props.maxGuests} invitados.`];
    }

    if (form.event_date < props.minEventDate || form.event_date > props.maxEventDate) {
        errors.value.event_date = ['Elige una fecha dentro del periodo permitido.'];
    }

    if (Object.keys(errors.value).length) {
        errorMessage.value = 'Revisa los datos marcados antes de continuar.';

        return;
    }

    isConfirmingDate.value = true;
}

async function createEvent() {
    if (isSubmitting.value || hasCreatedEvent.value) {
        return;
    }

    isSubmitting.value = true;

    try {
        const response = await fetch('/api/events', {
            method: 'POST',
            credentials: 'include',
            headers: {
                Accept: 'application/json',
                'Content-Type': 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
                'X-XSRF-TOKEN': getXsrfToken(),
            },
            body: JSON.stringify({
                name: form.name.trim(),
                category: form.category,
                event_date: form.event_date,
                event_time: form.event_time || '18:00',
                date_confirmed: true,
                guest_count: Number(form.guest_count),
                rules: form.rules.trim() || null,
                venue_id: form.venue_id ? Number(form.venue_id) : null,
                guest_categories: guestCategories.value.map((category) => ({
                    name: category.name.trim(),
                    guest_count: Number(category.guest_count || 0),
                    priority: Number(category.priority),
                    color: category.color,
                })),
            }),
        });
        const responseData = await response.json().catch(() => ({}));

        if (response.status === 401) {
            router.visit('/login');

            return;
        }

        if (response.status === 422) {
            errors.value = responseData.errors ?? {};
            errorMessage.value = 'Revisa los datos marcados antes de continuar.';

            return;
        }

        if (!response.ok) {
            errorMessage.value = responseData.message ?? 'No fue posible crear el evento.';

            return;
        }

        hasCreatedEvent.value = true;

        if (!Number.isInteger(responseData.id)) {
            errorMessage.value = 'El evento se creó, pero no recibimos su identificador. Revisa Mis eventos en lugar de volver a enviar el formulario.';

            return;
        }

        router.visit(`/events/${responseData.id}`, {
            onError: () => {
                errorMessage.value = 'El evento se guardó, pero no fue posible abrirlo.';
            },
        });
    } catch {
        errorMessage.value = 'Ocurrió un problema de conexión. Intenta de nuevo.';
    } finally {
        isSubmitting.value = false;
        isConfirmingDate.value = false;
    }
}

watch([venueSearch, () => form.guest_count], () => {
    window.clearTimeout(searchTimer);
    searchTimer = window.setTimeout(searchVenues, 300);
}, { immediate: true });

watch(() => form.guest_count, (guestCount) => {
    if (selectedVenue.value && Number(guestCount) > selectedVenue.value.capacity) {
        selectedVenue.value = null;
        form.venue_id = '';
    }
});

onBeforeUnmount(() => {
    window.clearTimeout(searchTimer);
    searchController?.abort();
    mapMarker?.setMap(null);
    mapMarker = null;
    mapInstance.value = null;
});

onMounted(() => {
    if (!props.blockedReason) {
        initializeMap();
    }
});

function clearVenue() {
    selectedVenue.value = null;
    form.venue_id = '';
    mapMarker?.setMap(null);
    mapMarker = null;
}
</script>

<template>
    <Head title="Iniciar evento" />

    <AuthenticatedLayout>
        <div class="mx-auto max-w-6xl space-y-7">
            <div class="flex flex-wrap items-center justify-between gap-4">
                <div>
                    <Link href="/events" class="group inline-flex items-center gap-2 text-sm font-semibold text-slate-500 transition hover:text-blue-700">
                        <AppIcon name="arrow-left" :size="16" class="transition-transform duration-200 group-hover:-translate-x-0.5" />
                        Volver a mis eventos
                    </Link>
                    <p class="mt-6 text-xs font-bold uppercase tracking-[0.18em] text-blue-600">Nuevo evento</p>
                    <h1 class="mt-1 text-3xl font-bold tracking-tight text-slate-950">Vamos a planear algo increíble.</h1>
                    <p class="mt-2 max-w-2xl text-sm leading-6 text-slate-500">Este evento usará tu plan {{ planName }} (hasta {{ maxGuests }} invitados). Puedes ampliarlo cuando quieras antes del gran día.</p>
                </div>
                <div class="hidden size-16 place-items-center rounded-3xl bg-blue-50 text-blue-600 animate-float sm:grid">
                    <AppIcon name="sparkles" :size="30" :stroke-width="1.6" />
                </div>
            </div>

            <div v-if="errorMessage" class="animate-pop-in flex items-start gap-3 rounded-2xl border border-rose-200 bg-rose-50 px-4 py-3.5 text-sm text-rose-800" role="alert">
                <AppIcon name="alert-triangle" :size="19" class="mt-0.5 shrink-0" />
                {{ errorMessage }}
            </div>

            <ConfirmEventDateDialog
                v-model="form.event_date"
                :open="isConfirmingDate"
                :min="minEventDate"
                :max="maxEventDate"
                :loading="isSubmitting"
                @confirm="createEvent"
                @cancel="isConfirmingDate = false"
            />

            <section v-if="blockedReason" class="rounded-3xl border border-amber-200 bg-amber-50 p-8 text-center">
                <span class="mx-auto grid size-12 place-items-center rounded-2xl bg-white text-amber-600 shadow-sm"><AppIcon name="lock" :size="22" /></span>
                <h2 class="mt-4 text-xl font-bold text-slate-950">Todavía no puedes crear otro evento</h2>
                <p class="mt-2 text-sm text-slate-700">{{ blockedReason }}</p>
                <Link :href="activeEventId ? `/events/${activeEventId}` : '/events'" class="mt-5 inline-flex min-h-12 items-center rounded-xl bg-blue-600 px-6 text-sm font-bold text-white hover:bg-blue-700">{{ activeEventId ? 'Ir a mi evento' : 'Volver a mis eventos' }}</Link>
            </section>

            <form v-else class="grid gap-6 lg:grid-cols-[minmax(0,1fr)_minmax(330px,0.9fr)]" @submit.prevent="submitEvent">
                <div class="flex flex-col gap-6">
                <section class="rounded-3xl border border-slate-200 bg-white p-5 shadow-sm shadow-slate-200/60 sm:p-7">
                    <div class="flex items-center gap-3 border-b border-slate-100 pb-5">
                        <span class="grid size-10 place-items-center rounded-xl bg-blue-50 text-sm font-bold text-blue-700">01</span>
                        <div><h2 class="font-bold text-slate-950">Datos del evento</h2><p class="mt-0.5 text-xs text-slate-500">Completa la información para empezar.</p></div>
                    </div>

                    <div class="mt-6 space-y-5">
                        <div>
                            <label for="event-name" class="mb-2 block text-sm font-semibold text-slate-700">Nombre del evento</label>
                            <input id="event-name" v-model="form.name" type="text" maxlength="255" required placeholder="Ej. Boda de Ana y Luis" class="w-full rounded-xl border border-slate-200 bg-white px-4 py-3 text-sm text-slate-900 outline-none transition placeholder:text-slate-400 focus:border-blue-400 focus:ring-4 focus:ring-blue-50">
                            <p v-if="errors.name" class="mt-1.5 text-xs font-medium text-rose-600">{{ errors.name[0] }}</p>
                        </div>

                        <div class="grid gap-5 sm:grid-cols-3">
                            <div>
                                <label for="event-category" class="mb-2 block text-sm font-semibold text-slate-700">Categoría</label>
                                <select id="event-category" v-model="form.category" required class="w-full rounded-xl border border-slate-200 bg-white px-4 py-3 text-sm text-slate-700 outline-none transition focus:border-blue-400 focus:ring-4 focus:ring-blue-50">
                                    <option disabled value="">Selecciona una categoría</option>
                                    <option>Boda</option>
                                    <option>Cumpleaños</option>
                                    <option>XV años</option>
                                    <option>Graduación</option>
                                    <option>Evento corporativo</option>
                                    <option>Otro</option>
                                </select>
                                <p v-if="errors.category" class="mt-1.5 text-xs font-medium text-rose-600">{{ errors.category[0] }}</p>
                            </div>
                            <div>
                                <label for="event-date" class="mb-2 block text-sm font-semibold text-slate-700">Fecha</label>
                                <input id="event-date" v-model="form.event_date" type="date" :min="minEventDate" :max="maxEventDate" required class="w-full rounded-xl border border-slate-200 bg-white px-4 py-3 text-sm text-slate-700 outline-none transition focus:border-blue-400 focus:ring-4 focus:ring-blue-50">
                                <p v-if="errors.event_date" class="mt-1.5 text-xs font-medium text-rose-600">{{ errors.event_date[0] }}</p>
                                <p v-else class="mt-1.5 text-xs text-slate-500">Disponible desde el {{ formattedMinEventDate }} (máx. 6 meses adelante). No podrá cambiarse después.</p>
                            </div>
                            <div>
                                <label for="event-time" class="mb-2 block text-sm font-semibold text-slate-700">Hora del evento</label>
                                <input id="event-time" v-model="form.event_time" type="time" required class="w-full rounded-xl border border-slate-200 bg-white px-4 py-3 text-sm text-slate-700 outline-none transition focus:border-blue-400 focus:ring-4 focus:ring-blue-50">
                                <p v-if="errors.event_time" class="mt-1.5 text-xs font-medium text-rose-600">{{ errors.event_time[0] }}</p>
                                <p v-else class="mt-1.5 text-xs text-slate-500">Se mostrará al salón y proveedores.</p>
                            </div>
                        </div>

                        <div class="grid gap-5 sm:grid-cols-2">
                            <div>
                                <label for="guest-count" class="mb-2 block text-sm font-semibold text-slate-700">Cantidad de invitados</label>
                                <div class="relative">
                                    <input
                                        id="guest-count"
                                        :value="form.guest_count"
                                        type="text"
                                        inputmode="numeric"
                                        pattern="[0-9]*"
                                        maxlength="6"
                                        required
                                        :placeholder="String(maxGuests)"
                                        class="w-full rounded-xl border border-slate-200 bg-white px-4 py-3 pr-16 text-sm text-slate-900 outline-none transition placeholder:text-slate-400 focus:border-blue-400 focus:ring-4 focus:ring-blue-50"
                                        @keydown="blockNonNumericKeydown"
                                        @input="handleGuestCountInput"
                                        @paste="handleIntegerPaste"
                                    >
                                    <span class="pointer-events-none absolute inset-y-0 right-4 flex items-center text-xs font-medium text-slate-400">personas</span>
                                </div>
                                <p v-if="errors.guest_count" class="mt-1.5 text-xs font-medium text-rose-600">{{ errors.guest_count[0] }}</p>
                                <p v-else-if="Number(form.guest_count) > maxGuests" class="mt-1.5 text-xs font-medium text-rose-600">El plan {{ planName }} permite hasta {{ maxGuests }} invitados.</p>
                                <p v-else class="mt-1.5 text-xs text-slate-500">Hasta {{ maxGuests }} en el plan {{ planName }}.</p>
                            </div>
                        </div>

                        <div class="rounded-2xl border border-blue-100 bg-blue-50/70 p-4">
                            <div class="flex items-start gap-3">
                                <span class="grid size-8 shrink-0 place-items-center rounded-lg bg-white text-blue-600 shadow-sm">
                                    <AppIcon name="info" :size="16" />
                                </span>
                                <p class="text-xs leading-5 text-blue-900">Croquis 2D, presupuesto y proveedores se activan al ampliar a un plan de pago.</p>
                            </div>
                        </div>
                    </div>
                </section>

                <section class="rounded-3xl border border-slate-200 bg-white p-5 shadow-sm shadow-slate-200/60 sm:p-7">
                    <div class="flex items-center gap-3 border-b border-slate-100 pb-5">
                        <span class="grid size-10 place-items-center rounded-xl bg-blue-50 text-sm font-bold text-blue-700">02</span>
                        <div>
                            <h2 class="font-bold text-slate-950">Reglamento del evento</h2>
                            <p class="mt-0.5 text-xs text-slate-500">Comparte las reglas importantes con tus invitados.</p>
                        </div>
                    </div>
                    <label for="event-rules" class="mb-2 mt-5 block text-sm font-semibold text-slate-700">Reglas e indicaciones</label>
                    <textarea id="event-rules" v-model="form.rules" rows="5" maxlength="5000" placeholder="Ej. No se admiten niños, código de vestimenta formal…" class="w-full resize-y rounded-xl border border-slate-200 bg-white px-4 py-3 text-sm text-slate-900 outline-none transition placeholder:text-slate-400 focus:border-blue-400 focus:ring-4 focus:ring-blue-50"></textarea>
                    <div class="mt-2 flex items-center justify-between gap-3">
                        <p v-if="errors.rules" class="text-xs font-medium text-rose-600">{{ errors.rules[0] }}</p>
                        <p class="ml-auto text-xs font-medium" :class="form.rules.length > 4500 ? 'text-amber-600' : 'text-slate-400'">{{ Number(form.rules.length).toLocaleString('es-MX') }} / 5,000</p>
                    </div>
                </section>

                <section class="rounded-3xl border border-slate-200 bg-white p-5 shadow-sm shadow-slate-200/60 sm:p-7">
                    <div class="flex items-center justify-between gap-4 border-b border-slate-100 pb-5">
                        <div class="flex items-center gap-3">
                            <span class="grid size-10 place-items-center rounded-xl bg-blue-50 text-sm font-bold text-blue-700">03</span>
                            <div>
                                <h2 class="font-bold text-slate-950">Prioridades y distribución</h2>
                                <p class="mt-0.5 text-xs text-slate-500">Máximo 8 personas por mesa · Hasta {{ maxCategories }} categorías.</p>
                            </div>
                        </div>
                    </div>

                    <div v-if="guestCategories.length" class="mt-5 space-y-3">
                        <div v-for="(category, index) in guestCategories" :key="category.uid" class="space-y-3 rounded-xl border border-slate-200 p-3">
                            <div class="flex flex-wrap items-center gap-3">
                                <span class="size-3 shrink-0 rounded-full" :style="{ backgroundColor: category.color }"></span>
                                <input
                                    :id="`guest-category-name-${category.uid}`"
                                    v-model="category.name"
                                    type="text"
                                    maxlength="100"
                                    required
                                    placeholder="Nombre de la categoría"
                                    :aria-label="`Nombre de categoría ${index + 1}`"
                                    class="min-w-36 flex-1 rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm font-semibold text-slate-800 outline-none transition placeholder:font-normal placeholder:text-slate-400 focus:border-blue-400 focus:ring-4 focus:ring-blue-50"
                                >
                                <div class="flex items-center gap-2">
                                    <input
                                        :id="`guest-category-${category.uid}`"
                                        :value="category.guest_count"
                                        type="text"
                                        inputmode="numeric"
                                        pattern="[0-9]*"
                                        maxlength="6"
                                        class="w-24 rounded-lg border border-slate-200 px-3 py-2 text-sm text-slate-900 outline-none focus:border-blue-400 focus:ring-4 focus:ring-blue-50"
                                        :aria-label="`Invitados en ${category.name || `categoría ${index + 1}`}`"
                                        @keydown="blockNonNumericKeydown"
                                        @input="handleCategoryGuestCountInput(category, $event)"
                                        @blur="syncCategoryGuestCountOnBlur(category, $event)"
                                        @paste="handleIntegerPaste"
                                    >
                                    <span class="hidden text-xs text-slate-500 sm:inline">invitados</span>
                                    <button
                                        type="button"
                                        class="grid size-8 shrink-0 place-items-center rounded-lg text-slate-400 transition hover:bg-rose-50 hover:text-rose-600"
                                        :aria-label="`Eliminar ${category.name || `categoría ${index + 1}`}`"
                                        @click="removeGuestCategory(index)"
                                    >
                                        <AppIcon name="x" :size="15" />
                                    </button>
                                </div>
                            </div>

                            <div class="flex flex-wrap items-center justify-between gap-2 border-t border-slate-100 pt-2.5">
                                <span class="text-xs font-medium text-slate-500">Prioridad {{ index + 1 }} · Color:</span>
                                <div class="flex items-center gap-2" role="radiogroup" :aria-label="`Color de ${category.name || `categoría ${index + 1}`}`">
                                    <button
                                        v-for="colorOption in allowedCategoryColors"
                                        :key="colorOption.hex"
                                        type="button"
                                        role="radio"
                                        :disabled="isColorUsedByOtherCategory(category, colorOption.hex)"
                                        :aria-checked="category.color === colorOption.hex"
                                        :aria-label="`Color ${colorOption.label} para ${category.name || `categoría ${index + 1}`}`"
                                        :title="isColorUsedByOtherCategory(category, colorOption.hex) ? `${colorOption.label} (en uso por ${categoryUsingColor(category, colorOption.hex)?.name || 'otra categoría'})` : colorOption.label"
                                        class="grid size-6 place-items-center rounded-full border-2 transition"
                                        :class="category.color === colorOption.hex ? 'scale-110 border-slate-900 ring-2 ring-slate-200' : (isColorUsedByOtherCategory(category, colorOption.hex) ? 'cursor-not-allowed border-white opacity-25' : 'border-white shadow-sm hover:scale-105')"
                                        :style="{ backgroundColor: colorOption.hex }"
                                        @click="selectCategoryColor(category, colorOption.hex)"
                                    >
                                        <AppIcon v-if="category.color === colorOption.hex" name="check" :size="13" :stroke-width="2.5" class="text-white drop-shadow" />
                                        <AppIcon v-else-if="isColorUsedByOtherCategory(category, colorOption.hex)" name="x" :size="13" :stroke-width="2.5" class="text-white drop-shadow" />
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div v-else class="mt-5 rounded-xl border border-dashed border-slate-200 bg-slate-50 p-4 text-xs leading-5 text-slate-600">
                        No hay categorías personalizadas. Todos los invitados ({{ Number(form.guest_count || 0) }}) quedarán dentro de la categoría estándar (<strong>Categoría General</strong>).
                    </div>

                    <div class="mt-4 flex flex-wrap items-center justify-between gap-3 border-t border-slate-100 pt-4">
                        <button
                            type="button"
                            :disabled="!canAddGuestCategory"
                            class="inline-flex items-center gap-2 rounded-lg px-2 py-2 text-sm font-semibold text-blue-600 transition hover:bg-blue-50 disabled:cursor-not-allowed disabled:text-slate-400 disabled:hover:bg-transparent"
                            @click="addGuestCategory"
                        >
                            <span class="grid size-5 place-items-center rounded-full border" :class="canAddGuestCategory ? 'border-blue-200' : 'border-slate-200'">
                                <AppIcon name="plus" :size="12" :stroke-width="2" />
                            </span>
                            Agregar categoría
                        </button>
                        <span class="text-xs font-semibold" :class="categoriesFitGuestCount ? 'text-emerald-700' : 'text-rose-600'">
                            {{ assignedGuestCount }} de {{ Number(form.guest_count || 0) }} asignados
                        </span>
                    </div>
                    <p v-if="guestCategories.length >= maxCategories" class="mt-2 text-xs text-slate-500">Has alcanzado el límite máximo de {{ maxCategories }} categorías.</p>
                    <p v-else-if="Number(form.guest_count || 0) <= 0" class="mt-2 text-xs text-slate-500">Ingresa la cantidad de invitados para poder distribuir o agregar categorías.</p>
                    <p v-else-if="remainingGuestCount <= 0" class="mt-2 text-xs text-slate-500">No hay invitados disponibles. Quita invitados de una categoría para poder agregar otra.</p>

                    <p v-if="errors.guest_categories" class="mt-2 text-xs font-medium text-rose-600">{{ errors.guest_categories[0] }}</p>
                    <template v-for="(message, field) in errors" :key="field">
                        <p v-if="field.startsWith('guest_categories.') && field !== 'guest_categories'" class="mt-2 text-xs font-medium text-rose-600">
                            {{ message[0] }}
                        </p>
                    </template>
                    <p v-if="!errors.guest_categories && hasEmptyCategoryName" class="mt-2 text-xs font-medium text-rose-600">Todas las categorías deben tener un nombre.</p>
                    <p v-if="!errors.guest_categories && hasReservedCategoryName" class="mt-2 text-xs font-medium text-rose-600">El nombre «Categoría General» está reservado para los invitados estándar.</p>
                    <p v-if="!errors.guest_categories && hasDuplicateCategoryNames" class="mt-2 text-xs font-medium text-rose-600">Los nombres de las categorías no pueden repetirse.</p>
                    <p v-if="!errors.guest_categories && hasDuplicateCategoryColors" class="mt-2 text-xs font-medium text-rose-600">Cada categoría debe tener un color diferente.</p>
                    <p v-if="!errors.guest_categories && Number(form.guest_count) > 0 && hasEmptyCategoryCount" class="mt-2 text-xs font-medium text-rose-600">Cada categoría debe tener al menos 1 invitado (o elimínala para no dejar categorías vacías).</p>
                    <p v-if="!errors.guest_categories && Number(form.guest_count) > 0 && !categoriesFitGuestCount" class="mt-2 text-xs font-medium text-rose-600">La suma de las categorías no puede exceder el total de invitados.</p>
                    <p v-if="!errors.guest_categories && areCategoriesValid && remainingGuestCount > 0 && guestCategories.length > 0" class="mt-2 text-xs text-slate-500">{{ remainingGuestCount }} invitados restantes se agregarán a Categoría General.</p>
                </section>
                </div>

                <section class="space-y-5 lg:sticky lg:top-24 lg:self-start">
                    <div class="rounded-3xl border border-slate-200 bg-white p-5 shadow-sm shadow-slate-200/60 sm:p-6">
                        <div class="flex items-center gap-3">
                            <span class="grid size-10 place-items-center rounded-xl bg-violet-50 text-sm font-bold text-violet-700">04</span>
                            <div><h2 class="font-bold text-slate-950">Encuentra tu salón</h2><p class="mt-0.5 text-xs text-slate-500">Opcional: puedes definirlo después.</p></div>
                        </div>

                        <label for="venue-search" class="sr-only">Buscar salones por nombre</label>
                        <div class="relative mt-5">
                            <AppIcon name="search" :size="16" class="pointer-events-none absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400" />
                            <input id="venue-search" v-model="venueSearch" type="search" placeholder="Buscar por nombre de salón" class="w-full rounded-xl border border-slate-200 bg-slate-50 py-3 pl-10 pr-4 text-sm outline-none transition placeholder:text-slate-400 focus:border-blue-400 focus:bg-white focus:ring-4 focus:ring-blue-50">
                        </div>

                        <div v-if="hasMapsKey" class="relative mt-4 h-64 overflow-hidden rounded-2xl border border-slate-200 bg-slate-100">
                            <div ref="mapElement" class="h-full w-full" aria-label="Mapa de salones en Toluca"></div>
                            <div v-if="mapError" class="absolute inset-0 grid place-items-center bg-slate-100/95 p-5 text-center text-sm text-rose-700" role="alert">
                                {{ mapError }}
                            </div>
                        </div>

                        <div class="mt-5 flex items-center justify-between gap-3">
                            <h3 class="text-sm font-bold text-slate-900">Salones disponibles</h3>
                            <span class="text-xs text-slate-400">{{ isSearching ? 'Buscando…' : `${venues.length} resultados` }}</span>
                        </div>
                        <p v-if="searchError" class="mt-3 rounded-xl bg-rose-50 px-3 py-2 text-xs text-rose-700">{{ searchError }}</p>

                        <div v-else-if="venues.length" class="mt-3 max-h-72 space-y-2 overflow-y-auto pr-1">
                            <button v-for="venue in venues" :key="venue.id" type="button" class="w-full rounded-2xl border p-4 text-left transition" :class="form.venue_id === venue.id ? 'border-blue-500 bg-blue-50 ring-2 ring-blue-100' : 'border-slate-200 hover:border-blue-200 hover:bg-slate-50'" @click="selectVenue(venue)">
                                <div class="flex items-start justify-between gap-3">
                                    <div class="min-w-0">
                                        <p class="truncate text-sm font-bold text-slate-900">{{ venue.name }}</p>
                                        <p class="mt-1 line-clamp-2 text-xs leading-5 text-slate-500">{{ venue.address }}</p>
                                    </div>
                                    <span class="grid size-5 shrink-0 place-items-center rounded-full border" :class="form.venue_id === venue.id ? 'border-blue-600 bg-blue-600 text-white' : 'border-slate-300 bg-white'">
                                        <AppIcon v-if="form.venue_id === venue.id" name="check" :size="12" :stroke-width="2.5" />
                                    </span>
                                </div>
                                <div class="mt-3 flex flex-wrap items-center gap-x-4 gap-y-1 text-[11px] font-semibold text-slate-500">
                                    <span>{{ new Intl.NumberFormat('es-MX').format(venue.capacity) }} personas</span>
                                    <span>{{ formatCurrency(venue.min_price) }} – {{ formatCurrency(venue.max_price) }}</span>
                                </div>
                            </button>
                        </div>
                        <p v-else class="mt-3 rounded-2xl bg-slate-50 px-4 py-5 text-center text-xs leading-5 text-slate-500">No encontramos salones con esos criterios. Prueba ajustar la capacidad o el nombre.</p>

                        <p v-if="errors.venue_id" class="mt-3 text-xs font-medium text-rose-600">{{ errors.venue_id[0] }}</p>
                        <div v-if="selectedVenue" class="mt-4 rounded-2xl border border-blue-100 bg-blue-50/70 p-4">
                            <p class="text-[11px] font-bold uppercase tracking-wide text-blue-700">Salón seleccionado</p>
                            <p class="mt-1 text-sm font-bold text-slate-900">{{ selectedVenue.name }}</p>
                            <p class="mt-1 text-xs leading-5 text-slate-600">{{ selectedVenue.address }}</p>
                            <button type="button" class="mt-2 text-xs font-bold text-blue-700 hover:underline" @click="clearVenue">Quitar salón</button>
                        </div>
                    </div>

                    <div class="rounded-3xl border border-slate-200 bg-white p-5 shadow-sm shadow-slate-200/60 sm:p-6">
                        <div class="flex items-center justify-between gap-4">
                            <div><p class="text-xs font-bold uppercase tracking-[0.14em] text-slate-400">Resumen</p><p class="mt-1 font-bold text-slate-950">Tu evento</p></div>
                            <span class="grid size-10 place-items-center rounded-xl bg-emerald-50 text-emerald-600">
                                <AppIcon name="check" :size="19" :stroke-width="2" />
                            </span>
                        </div>
                        <div class="mt-5 rounded-2xl bg-slate-50 p-4">
                            <div class="flex items-center justify-between gap-3 text-xs font-bold text-slate-600">
                                <span>Progreso de captura</span>
                                <span :class="completionPercent === 100 ? 'text-emerald-600' : 'text-blue-600'">{{ completionPercent }}%</span>
                            </div>
                            <div class="mt-2 h-2 overflow-hidden rounded-full bg-slate-200">
                                <div class="h-full rounded-full bg-gradient-to-r from-blue-500 to-emerald-500 transition-[width] duration-500" :style="{ width: `${completionPercent}%` }"></div>
                            </div>
                            <ul class="mt-3 grid gap-1.5">
                                <li v-for="item in completionItems" :key="item.label" class="flex items-center gap-2 text-xs" :class="item.done ? 'text-emerald-700' : 'text-slate-500'">
                                    <span class="grid size-4 place-items-center rounded-full" :class="item.done ? 'bg-emerald-100 text-emerald-600' : 'bg-white text-slate-300 ring-1 ring-slate-200'">
                                        <AppIcon :name="item.done ? 'check' : 'x'" :size="10" :stroke-width="2.5" />
                                    </span>
                                    {{ item.label }}
                                </li>
                            </ul>
                        </div>
                        <div class="mt-4 space-y-3 border-t border-slate-100 pt-4 text-sm">
                            <div class="flex justify-between gap-3"><span class="text-slate-500">Invitados</span><span class="font-semibold text-slate-800">{{ form.guest_count ? new Intl.NumberFormat('es-MX').format(Number(form.guest_count)) : '—' }}</span></div>
                            <div class="flex justify-between gap-3"><span class="text-slate-500">Plan</span><span class="font-semibold text-slate-800">{{ planName }}</span></div>
                            <div class="flex justify-between gap-3"><span class="text-slate-500">Salón</span><span class="max-w-40 truncate text-right font-semibold text-slate-800">{{ selectedVenue?.name ?? 'Por definir' }}</span></div>
                        </div>
                    </div>

                    <div class="flex flex-col-reverse gap-3 sm:flex-row sm:justify-end">
                        <Link href="/events" class="inline-flex min-h-12 items-center justify-center rounded-xl border border-slate-200 bg-white px-6 py-3 text-sm font-bold text-slate-600 transition-all duration-200 hover:bg-slate-50 active:scale-[.98]">Cancelar</Link>
                        <button type="submit" :disabled="isSubmitting || hasCreatedEvent || !areCategoriesValid" class="inline-flex min-h-12 items-center justify-center gap-2 rounded-xl bg-blue-600 px-7 py-3 text-sm font-bold text-white shadow-lg shadow-blue-500/20 transition-all duration-200 hover:-translate-y-0.5 hover:bg-blue-700 hover:shadow-xl hover:shadow-blue-500/25 active:translate-y-0 active:scale-[.98] disabled:cursor-not-allowed disabled:bg-slate-300 disabled:shadow-none">
                            <LoadingSpinner v-if="isSubmitting" :size="16" label="Creando evento" />
                            <AppIcon v-else name="sparkles" :size="17" />
                            {{ isSubmitting ? 'Creando evento…' : 'Crear evento' }}
                        </button>
                    </div>
                </section>

            </form>
        </div>
    </AuthenticatedLayout>
</template>
