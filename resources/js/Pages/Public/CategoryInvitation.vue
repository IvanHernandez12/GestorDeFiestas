<script setup>
/**
 * @empresa Bigbitbyte
 * @autor Ivan Hernandez Hinojosa
 * @asistencia Claude (IA)
 * @creado 26/noviembre/2026
 * @modificado 05/diciembre/2026
 * @descripción Permite responder la invitación grupal de una categoría y muestra el avance de respuestas.
 */

import { computed, onMounted, ref } from 'vue';
import { Head } from '@inertiajs/vue3';
import AppIcon from '../../Components/AppIcon.vue';
import PrivacyNotice from '../../Components/PrivacyNotice.vue';
import LoadingSpinner from '../../Components/LoadingSpinner.vue';
import StatusBadge from '../../Components/StatusBadge.vue';
import { notify } from '../../composables/useToast';
import { plural, searchable } from '../../composables/text';
import { requestApi } from '../../composables/useApi';

const props = defineProps({
    publicUuid: { type: String, required: true },
});

const invitation = ref(null);
const isLoading = ref(true);
const errorMessage = ref('');
const respondingGuestId = ref(null);
const responseSuccess = ref('');
const responseError = ref('');
const guestSearch = ref('');
const guestStatusFilter = ref('all');
const registration = ref({ name: '', email: '' });
const isRegistering = ref(false);
const registrationError = ref('');
const registeredGuest = ref(null);
const confettiColors = ['#2563eb', '#10b981', '#f59e0b', '#8b5cf6', '#ec4899', '#06b6d4'];

const eventDetails = computed(() => invitation.value?.event ?? null);
const categoryDetails = computed(() => invitation.value?.category ?? null);
const venueDetails = computed(() => invitation.value?.venue ?? null);
const guests = computed(() => invitation.value?.guests ?? []);
const isRsvpOpen = computed(() => eventDetails.value?.phase === 'planning');
const statusCounts = computed(() => invitation.value?.status_counts ?? {});
const statusLabels = computed(() => invitation.value?.status_labels ?? {});
const confirmedPercent = computed(() => {
    const total = guests.value.length;
    const confirmed = Number(statusCounts.value.confirmed ?? 0);

    return total > 0 ? Math.round((confirmed / total) * 100) : 0;
});
const filteredGuests = computed(() => {
    const query = searchable(guestSearch.value);

    return guests.value.filter((guest) => {
        const status = guest.status ?? 'pending';

        if (guestStatusFilter.value !== 'all' && status !== guestStatusFilter.value) {
            return false;
        }

        return searchable(guest.name).includes(query);
    });
});
const hasRoom = computed(() => Number(categoryDetails.value?.total ?? 0) < Number(categoryDetails.value?.guest_count ?? 0));
const mapUrl = computed(() => {
    const query = [venueDetails.value?.name, venueDetails.value?.address].filter(Boolean).join(', ');

    return query ? `https://www.google.com/maps/search/?api=1&query=${encodeURIComponent(query)}` : '';
});

function copyAddress() {
    if (!venueDetails.value?.address) {
        return;
    }

    navigator.clipboard.writeText(venueDetails.value.address)
        .then(() => notify.success('Dirección copiada', venueDetails.value.address))
        .catch(() => notify.error('No se pudo copiar', 'Selecciona la dirección manualmente.'));
}

function formatDate(value) {
    if (!value) {
        return 'Fecha por definir';
    }

    return new Intl.DateTimeFormat('es-MX', {
        day: 'numeric',
        month: 'long',
        year: 'numeric',
    }).format(new Date(`${value}T12:00:00`));
}

function getXsrfToken() {
    const xsrfCookie = document.cookie.split('; ').find((cookie) => cookie.startsWith('XSRF-TOKEN='));

    return xsrfCookie ? decodeURIComponent(xsrfCookie.slice('XSRF-TOKEN='.length)) : '';
}

async function loadInvitation() {
    isLoading.value = true;
    errorMessage.value = '';

    try {
        const response = await fetch(`/api/public/categories/${props.publicUuid}`, {
            headers: { Accept: 'application/json' },
        });
        const responseData = await response.json().catch(() => ({}));

        if (!response.ok) {
            throw new Error(responseData.message ?? 'No fue posible cargar la invitación.');
        }

        invitation.value = responseData;
    } catch (error) {
        errorMessage.value = error.message || 'No fue posible cargar la invitación.';
    } finally {
        isLoading.value = false;
    }
}

async function respond(guest, status) {
    if (respondingGuestId.value !== null) {
        return;
    }

    respondingGuestId.value = guest.id;
    responseSuccess.value = '';
    responseError.value = '';

    try {
        const response = await fetch(`/api/public/categories/${props.publicUuid}/responses`, {
            method: 'POST',
            credentials: 'same-origin',
            headers: {
                Accept: 'application/json',
                'Content-Type': 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
                'X-XSRF-TOKEN': getXsrfToken(),
            },
            body: JSON.stringify({ guest_id: guest.id, status }),
        });
        const responseData = await response.json().catch(() => ({}));

        if (!response.ok) {
            const validationMessage = Object.values(responseData.errors ?? {})[0]?.[0];

            throw new Error(validationMessage ?? responseData.message ?? 'No fue posible registrar la respuesta.');
        }

        invitation.value = responseData;
        responseSuccess.value = `${guest.name}: ${responseData.guest.status_label}.`;
        notify.success('Respuesta registrada', responseSuccess.value);
    } catch (error) {
        responseError.value = error.message || 'No fue posible registrar la respuesta.';
        notify.error('No fue posible registrar la respuesta', responseError.value);
    } finally {
        respondingGuestId.value = null;
    }
}

async function register() {
    isRegistering.value = true;
    registrationError.value = '';

    try {
        const data = await requestApi(`/api/public/category/${props.publicUuid}/register`, {
            method: 'POST',
            body: { name: registration.value.name.trim(), email: registration.value.email.trim() || null },
        });
        registeredGuest.value = data.guest;
        registration.value = { name: '', email: '' };
        notify.success('Registro completado', 'Ahora confirma tu asistencia desde tu invitación.');
        invitation.value = await requestApi(`/api/public/categories/${props.publicUuid}`);
    } catch (error) {
        registrationError.value = error.message;
    } finally {
        isRegistering.value = false;
    }
}

onMounted(loadInvitation);
</script>

<template>
    <Head :title="`Invitación ${categoryDetails?.name ?? ''}`.trim()" />

    <main class="min-h-screen bg-slate-100 px-4 py-10 text-slate-900">
        <div v-if="responseSuccess" class="pointer-events-none fixed inset-0 z-[130] overflow-hidden" aria-hidden="true">
            <span
                v-for="piece in 32"
                :key="piece"
                class="confetti-piece"
                :style="{
                    left: `${(piece * 37) % 100}%`,
                    animationDelay: `${(piece % 9) * 0.1}s`,
                    backgroundColor: confettiColors[piece % confettiColors.length],
                    width: `${6 + (piece % 3) * 2}px`,
                    height: `${10 + (piece % 4) * 2}px`,
                    '--drift': `${((piece % 7) - 3) * 26}px`,
                }"
            ></span>
        </div>
        <section class="mx-auto max-w-4xl space-y-6">
            <div class="flex items-center gap-3">
                <img :src="'/references/LogoBigBitByte.png'" alt="" width="40" height="40" class="size-10 rounded-xl bg-slate-900 object-cover">
                <span class="text-lg font-extrabold tracking-tight text-slate-950">Bigbitbyte</span>
            </div>

            <header class="animate-fade-up relative overflow-hidden rounded-3xl bg-blue-600 px-6 py-10 text-white shadow-lg shadow-blue-600/20 sm:px-10">
                <AppIcon name="party" :size="150" :stroke-width="1" class="pointer-events-none absolute -right-6 -top-8 text-white/10" />
                <p class="flex items-center gap-2 text-xs font-bold uppercase tracking-[0.2em] text-blue-200">
                    <AppIcon name="ticket" :size="14" />
                    Invitación grupal
                </p>
                <h1 class="mt-3 text-3xl font-bold sm:text-4xl">{{ eventDetails?.name ?? 'Cargando evento…' }}</h1>
                <p v-if="categoryDetails" class="mt-3 inline-flex items-center gap-2 text-blue-100">
                    <AppIcon name="users" :size="16" />
                    Categoría {{ categoryDetails.name }} · {{ plural(categoryDetails.total, 'invitado') }}
                </p>
                <div v-if="guests.length" class="mt-5 max-w-sm rounded-xl border border-white/15 bg-white/10 p-3 backdrop-blur">
                    <div class="flex items-center justify-between text-xs font-bold text-blue-50"><span>Confirmaciones</span><span>{{ confirmedPercent }}%</span></div>
                    <div class="mt-2 h-1.5 overflow-hidden rounded-full bg-white/20"><div class="h-full rounded-full bg-emerald-300 transition-[width] duration-500" :style="{ width: `${confirmedPercent}%` }"></div></div>
                </div>
            </header>

            <div v-if="isLoading" class="flex items-center justify-center gap-2 rounded-xl border border-slate-200 bg-white px-5 py-8 text-center text-sm text-slate-500">
                <LoadingSpinner :size="17" label="Cargando invitación" />
                Cargando invitación…
            </div>
            <div v-else-if="errorMessage" class="flex items-start justify-center gap-2 rounded-xl border border-rose-200 bg-rose-50 px-5 py-8 text-center text-sm font-semibold text-rose-700" role="alert">
                <AppIcon name="alert-triangle" :size="17" class="mt-0.5 shrink-0" />
                {{ errorMessage }}
            </div>

            <template v-else-if="eventDetails">
                <dl class="stagger-cards grid gap-4 sm:grid-cols-3">
                    <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm transition hover:-translate-y-0.5 hover:shadow-md">
                        <span class="grid size-8 place-items-center rounded-lg bg-blue-50 text-blue-600">
                            <AppIcon name="calendar" :size="16" />
                        </span>
                        <dt class="mt-3 text-xs font-bold uppercase tracking-wide text-slate-500">Fecha</dt>
                        <dd class="mt-1 font-bold">{{ formatDate(eventDetails.date) }}</dd>
                    </div>
                    <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm transition hover:-translate-y-0.5 hover:shadow-md">
                        <span class="grid size-8 place-items-center rounded-lg bg-violet-50 text-violet-600">
                            <AppIcon name="map-pin" :size="16" />
                        </span>
                        <dt class="mt-3 text-xs font-bold uppercase tracking-wide text-slate-500">Lugar</dt>
                        <dd class="mt-1 font-bold">{{ venueDetails?.name ?? 'Por definir' }}</dd>
                        <dd class="mt-1 text-xs text-slate-500">{{ venueDetails?.address ?? 'Dirección por definir' }}</dd>
                        <div class="mt-3 flex flex-wrap gap-2">
                            <a v-if="mapUrl" :href="mapUrl" target="_blank" rel="noopener" class="inline-flex items-center gap-1.5 rounded-lg bg-violet-50 px-2.5 py-1.5 text-xs font-bold text-violet-700 transition hover:bg-violet-100">
                                <AppIcon name="map-pin" :size="12" />
                                Ver mapa
                            </a>
                            <button v-if="venueDetails?.address" type="button" class="inline-flex items-center gap-1.5 rounded-lg border border-slate-200 px-2.5 py-1.5 text-xs font-bold text-slate-600 transition hover:bg-slate-50" @click="copyAddress">
                                <AppIcon name="copy" :size="12" />
                                Copiar
                            </button>
                        </div>
                    </div>
                    <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm transition hover:-translate-y-0.5 hover:shadow-md">
                        <span class="grid size-8 place-items-center rounded-lg bg-emerald-50 text-emerald-600">
                            <AppIcon name="chart" :size="16" />
                        </span>
                        <dt class="mt-3 text-xs font-bold uppercase tracking-wide text-slate-500">Avance</dt>
                        <dd class="mt-2 flex flex-wrap gap-1.5">
                            <StatusBadge status="confirmed" :label="plural(statusCounts.confirmed, 'confirmado')" />
                            <StatusBadge status="rejected" :label="plural(statusCounts.rejected, 'rechazado')" />
                            <StatusBadge status="pending" :label="plural(statusCounts.pending, 'pendiente')" />
                        </dd>
                    </div>
                </dl>

                <div v-if="eventDetails.rules" class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
                    <h2 class="text-sm font-bold uppercase tracking-wide text-slate-500">Reglamento</h2>
                    <p class="mt-2 whitespace-pre-line text-sm leading-6 text-slate-600">{{ eventDetails.rules }}</p>
                </div>

                <p v-if="!isRsvpOpen" class="flex items-center gap-2 rounded-xl border border-amber-200 bg-amber-50 px-5 py-3 text-sm font-semibold text-amber-900" role="status">
                    <AppIcon name="lock" :size="17" class="shrink-0" />
                    Las confirmaciones ya están cerradas para este evento.
                </p>

                <div v-if="responseSuccess" class="animate-pop-in flex items-center gap-2 rounded-xl border border-emerald-200 bg-emerald-50 px-5 py-3 text-sm font-semibold text-emerald-800" role="status">
                    <AppIcon name="check" :size="17" class="shrink-0" />
                    {{ responseSuccess }}
                </div>
                <div v-if="responseError" class="animate-pop-in flex items-center gap-2 rounded-xl border border-rose-200 bg-rose-50 px-5 py-3 text-sm font-semibold text-rose-700" role="alert">
                    <AppIcon name="alert-triangle" :size="17" class="shrink-0" />
                    {{ responseError }}
                </div>

                <section v-if="isRsvpOpen" class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm" aria-labelledby="register-title">
                    <h2 id="register-title" class="text-xl font-bold text-slate-950">¿No apareces en la lista?</h2>
                    <div v-if="registeredGuest" class="mt-3 rounded-xl border border-emerald-200 bg-emerald-50 p-4" role="status">
                        <p class="text-sm font-semibold text-emerald-900">Quedaste registrado como {{ registeredGuest.name }}. Guarda tu invitación personal: ahí confirmas y ves tu lugar.</p>
                        <a :href="`/invitacion/${registeredGuest.qr_token}`" class="mt-3 inline-flex min-h-11 items-center gap-2 rounded-xl bg-emerald-600 px-4 text-sm font-bold text-white hover:bg-emerald-700"><AppIcon name="ticket" :size="15" />Abrir mi invitación</a>
                    </div>
                    <form v-if="hasRoom" class="mt-3 grid gap-3 sm:grid-cols-[1fr_1fr_auto] sm:items-end" @submit.prevent="register">
                        <label class="text-sm font-semibold text-slate-700">Nombre completo
                            <input v-model="registration.name" type="text" required maxlength="255" autocomplete="name" class="mt-1 min-h-11 w-full rounded-lg border border-slate-200 bg-white px-3 font-normal outline-none focus:border-blue-400 focus:ring-4 focus:ring-blue-50">
                        </label>
                        <label class="text-sm font-semibold text-slate-700">Correo (opcional)
                            <input v-model="registration.email" type="email" maxlength="255" autocomplete="email" class="mt-1 min-h-11 w-full rounded-lg border border-slate-200 bg-white px-3 font-normal outline-none focus:border-blue-400 focus:ring-4 focus:ring-blue-50">
                        </label>
                        <button type="submit" :disabled="isRegistering" class="inline-flex min-h-11 items-center justify-center gap-2 rounded-lg bg-blue-600 px-5 text-sm font-bold text-white hover:bg-blue-700 disabled:opacity-60">
                            <LoadingSpinner v-if="isRegistering" :size="15" label="Registrando" /><AppIcon v-else name="plus" :size="15" />Registrarme
                        </button>
                    </form>
                    <p v-else class="mt-2 text-sm text-slate-600">Este grupo ya completó su cupo. Avisa a quien te invitó.</p>
                    <p v-if="registrationError" class="mt-3 text-sm font-semibold text-rose-700" role="alert">{{ registrationError }}</p>
                </section>

                <div class="rounded-xl border border-slate-200 bg-white p-4 shadow-sm">
                    <div class="flex flex-col gap-2 sm:flex-row sm:items-center">
                        <div class="relative min-w-0 flex-1">
                            <AppIcon name="search" :size="14" class="pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-slate-400" />
                            <input v-model="guestSearch" type="search" placeholder="Buscar invitado…" class="w-full rounded-lg border border-slate-200 bg-slate-50 py-2 pl-8 pr-3 text-xs text-slate-800 outline-none transition focus:border-blue-400 focus:bg-white focus:ring-4 focus:ring-blue-50">
                        </div>
                        <div class="flex flex-wrap gap-1" role="group" aria-label="Filtrar invitados">
                            <button v-for="status in ['all', 'confirmed', 'pending', 'rejected']" :key="status" type="button" class="rounded-lg px-2.5 py-2 text-[11px] font-bold transition" :class="guestStatusFilter === status ? 'bg-blue-600 text-white' : 'bg-slate-50 text-slate-500 hover:bg-slate-100'" :aria-pressed="guestStatusFilter === status" @click="guestStatusFilter = status">
                                {{ status === 'all' ? 'Todos' : (statusLabels[status] ?? status) }} · {{ status === 'all' ? guests.length : (statusCounts[status] ?? 0) }}
                            </button>
                        </div>
                    </div>
                </div>

                <div class="overflow-x-auto rounded-xl border border-slate-200 bg-white shadow-sm">
                    <table class="w-full min-w-[640px] text-left text-sm">
                        <thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-500">
                            <tr>
                                <th class="px-4 py-3 font-semibold">Invitado</th>
                                <th class="px-4 py-3 font-semibold">Estatus</th>
                                <th v-if="isRsvpOpen" class="px-4 py-3 font-semibold">Respuesta</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            <tr v-for="guest in filteredGuests" :key="guest.id" class="transition hover:bg-slate-50/70">
                                <td class="px-4 py-3 font-semibold text-slate-800">{{ guest.name }}</td>
                                <td class="px-4 py-3">
                                    <StatusBadge :status="guest.status ?? 'pending'" :label="statusLabels[guest.status] ?? guest.status_label" show-icon />
                                </td>
                                <td v-if="isRsvpOpen" class="px-4 py-3">
                                    <div class="flex flex-wrap gap-2">
                                        <button type="button" :disabled="respondingGuestId !== null" class="inline-flex items-center gap-1.5 rounded-lg bg-emerald-600 px-3 py-1.5 text-xs font-bold text-white transition-all duration-200 hover:bg-emerald-700 active:scale-[.97] disabled:cursor-not-allowed disabled:bg-slate-300" @click="respond(guest, 'confirmed')">
                                            <LoadingSpinner v-if="respondingGuestId === guest.id" :size="12" label="Confirmando" />
                                            <AppIcon v-else name="check" :size="13" :stroke-width="2.2" />
                                            Confirmo asistencia
                                        </button>
                                        <button type="button" :disabled="respondingGuestId !== null" class="inline-flex items-center gap-1.5 rounded-lg border border-rose-200 px-3 py-1.5 text-xs font-bold text-rose-700 transition-all duration-200 hover:bg-rose-50 active:scale-[.97] disabled:cursor-not-allowed disabled:border-slate-200 disabled:text-slate-400" @click="respond(guest, 'rejected')">
                                            <AppIcon name="x" :size="13" :stroke-width="2.2" />
                                            Rechazo invitación
                                        </button>
                                    </div>
                                </td>
                            </tr>
                            <tr v-if="!filteredGuests.length">
                                <td :colspan="isRsvpOpen ? 3 : 2" class="px-4 py-10 text-center text-slate-500">{{ guests.length ? 'No hay invitados que coincidan con los filtros.' : 'Esta categoría aún no tiene invitados registrados.' }}</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </template>
            <PrivacyNotice data="tu nombre, correo, respuesta, asiento, asistencia y las fotos que subas" purpose="gestionar tu invitación a este evento" />
        </section>
    </main>
</template>
