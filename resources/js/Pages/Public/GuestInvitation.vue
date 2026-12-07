<script setup>
/**
 * @empresa Bigbitbyte
 * @autor Ivan Hernandez Hinojosa
 * @asistencia Claude (IA)
 * @creado 25/noviembre/2026
 * @modificado 05/diciembre/2026
 * @descripción Muestra públicamente los datos del evento a partir del token QR del invitado.
 */

import { computed, onMounted, ref } from 'vue';
import { Head } from '@inertiajs/vue3';
import AppIcon from '../../Components/AppIcon.vue';
import PrivacyNotice from '../../Components/PrivacyNotice.vue';
import LoadingSpinner from '../../Components/LoadingSpinner.vue';
import StatusBadge from '../../Components/StatusBadge.vue';
import { notify } from '../../composables/useToast';
import { requestApi } from '../../composables/useApi';
import { plural } from '../../composables/text';

const props = defineProps({
    qrToken: { type: String, required: true },
});

const invitation = ref(null);
const isLoading = ref(true);
const errorMessage = ref('');
const photoInput = ref(null);
const isUploading = ref(false);
const uploadedCount = ref(0);
const uploadError = ref('');
const albumPhotos = ref([]);
const isLoadingAlbum = ref(false);
const savingStatus = ref('');
const responseError = ref('');

const eventDetails = computed(() => invitation.value?.event ?? null);
const venueDetails = computed(() => invitation.value?.venue ?? null);
const guestDetails = computed(() => invitation.value?.guest ?? null);
const eventCountdown = computed(() => {
    if (!eventDetails.value?.date) {
        return '';
    }

    if (eventDetails.value.phase === 'event_day') return '¡Hoy es el gran día!';
    if (eventDetails.value.phase !== 'planning') return 'Evento finalizado';

    const eventDate = new Date(`${String(eventDetails.value.date).slice(0, 10)}T12:00:00`);
    const today = new Date();
    today.setHours(12, 0, 0, 0);
    const days = Math.round((eventDate - today) / 86400000);

    if (days < 0) return 'Evento finalizado';
    if (days === 0) return '¡Hoy es el gran día!';
    if (days === 1) return 'Falta 1 día';

    return `Faltan ${days} días`;
});
const mapUrl = computed(() => {
    const query = [venueDetails.value?.name, venueDetails.value?.address].filter(Boolean).join(', ');

    return query ? `https://www.google.com/maps/search/?api=1&query=${encodeURIComponent(query)}` : '';
});

function inviteSummary() {
    return [eventDetails.value?.name, formatDate(eventDetails.value?.date), venueDetails.value?.name].filter(Boolean).join(' · ');
}

async function shareInvitation() {
    const shareData = { title: eventDetails.value?.name ?? 'Invitación', text: inviteSummary(), url: window.location.href };

    if (navigator.share) {
        try {
            await navigator.share(shareData);

            return;
        } catch {
            return;
        }
    }

    try {
        await navigator.clipboard.writeText(window.location.href);
        notify.success('Enlace copiado', 'Es tu enlace personal: quien lo abra puede responder por ti.');
    } catch {
        notify.error('No se pudo copiar', 'Copia la dirección desde tu navegador.');
    }
}

async function respond(status) {
    savingStatus.value = status;
    responseError.value = '';

    try {
        const data = await requestApi(`/api/public/guest/${props.qrToken}/status`, { method: 'PATCH', body: { status } });
        invitation.value.guest.invitation_status = data.guest.invitation_status;
        invitation.value.guest.invitation_status_label = data.guest.status_label;

        if (status === 'rejected') {
            invitation.value.reservation = null;
        }
        notify.success('Respuesta registrada', status === 'confirmed' ? 'Confirmaste tu asistencia.' : 'Avisamos que no podrás asistir.');
    } catch (error) {
        responseError.value = error.message;
    } finally {
        savingStatus.value = '';
    }
}

function copyAddress() {
    const address = venueDetails.value?.address;

    if (!address) {
        return;
    }

    navigator.clipboard.writeText(address)
        .then(() => notify.success('Dirección copiada', address))
        .catch(() => notify.error('No se pudo copiar', 'Selecciona la dirección manualmente.'));
}

/** Fecha en formato de calendario (AAAAMMDD), con los días de diferencia indicados. */
function toCalendarDate(date, offset = 0) {
    const day = new Date(`${String(date).slice(0, 10)}T12:00:00Z`);
    day.setUTCDate(day.getUTCDate() + offset);

    return day.toISOString().slice(0, 10).replaceAll('-', '');
}

/** Escapa los caracteres reservados del formato iCalendar. */
function calendarText(value) {
    return String(value ?? '').replace(/[\\;,]/g, '\\$&').replace(/\r?\n/g, '\\n');
}

function downloadCalendar() {
    if (!eventDetails.value?.date) {
        return;
    }

    const day = toCalendarDate(eventDetails.value.date);
    const lines = [
        'BEGIN:VCALENDAR',
        'VERSION:2.0',
        'PRODID:-//Bigbitbyte//Gestor de Fiestas//ES',
        'BEGIN:VEVENT',
        `UID:event-${props.qrToken}@gestordefiestas`,
        `DTSTAMP:${day}T120000Z`,
        `DTSTART;VALUE=DATE:${day}`,
        `DTEND;VALUE=DATE:${toCalendarDate(eventDetails.value.date, 1)}`,
        `SUMMARY:${calendarText(eventDetails.value.name ?? 'Evento')}`,
        `LOCATION:${calendarText([venueDetails.value?.name, venueDetails.value?.address].filter(Boolean).join(', '))}`,
        `DESCRIPTION:${calendarText(inviteSummary())}`,
        'END:VEVENT',
        'END:VCALENDAR',
    ];
    const blob = new Blob([lines.join(String.fromCharCode(13, 10))], { type: 'text/calendar;charset=utf-8;' });
    const url = window.URL.createObjectURL(blob);
    const anchor = document.createElement('a');

    anchor.href = url;
    anchor.download = 'invitacion-evento.ics';
    anchor.click();
    window.URL.revokeObjectURL(url);
    notify.success('Calendario descargado', 'Abre el archivo para guardar la fecha del evento.');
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

async function loadInvitation() {
    isLoading.value = true;
    errorMessage.value = '';

    try {
        const response = await fetch(`/api/public/guest/${props.qrToken}`, {
            headers: { Accept: 'application/json' },
        });
        const responseData = await response.json().catch(() => ({}));

        if (!response.ok) {
            throw new Error(responseData.message ?? 'No fue posible cargar la invitación.');
        }

        invitation.value = responseData;

        if (responseData.can_view_photos) {
            await loadAlbum();
        }
    } catch (error) {
        errorMessage.value = error.message || 'No fue posible cargar la invitación.';
    } finally {
        isLoading.value = false;
    }
}

async function loadAlbum() {
    isLoadingAlbum.value = true;

    try {
        const data = await requestApi(`/api/public/guest/${props.qrToken}/photos`);
        albumPhotos.value = data.photos ?? [];
    } catch {
        albumPhotos.value = [];
    } finally {
        isLoadingAlbum.value = false;
    }
}

async function uploadPhotos(event) {
    const files = Array.from(event.target.files ?? []);
    event.target.value = '';
    uploadError.value = '';
    isUploading.value = true;

    try {
        for (const file of files) {
            const body = new FormData();
            body.append('photo', file);
            const result = await requestApi(`/api/public/guest/${props.qrToken}/photos`, { method: 'POST', body });
            if (result.quota) {
                invitation.value.photo_quota = result.quota;
            }
            uploadedCount.value++;
        }
    } catch (error) {
        uploadError.value = error.message;
    } finally {
        isUploading.value = false;
    }
}

onMounted(loadInvitation);
</script>

<template>
    <Head title="Invitación" />

    <main class="min-h-screen bg-slate-100 px-4 py-10 text-slate-900">
        <section class="mx-auto max-w-3xl space-y-6">
            <div class="flex items-center gap-3">
                <img :src="'/references/LogoBigBitByte.png'" alt="" width="40" height="40" class="size-10 rounded-xl bg-slate-900 object-cover">
                <span class="text-lg font-extrabold tracking-tight text-slate-950">Bigbitbyte</span>
            </div>

            <header class="animate-fade-up relative overflow-hidden rounded-3xl bg-blue-600 px-6 py-10 text-white shadow-lg shadow-blue-600/20 sm:px-10">
                <AppIcon name="party" :size="150" :stroke-width="1" class="pointer-events-none absolute -right-6 -top-8 text-white/10" />
                <p class="flex items-center gap-2 text-xs font-bold uppercase tracking-[0.2em] text-blue-200">
                    <AppIcon name="ticket" :size="14" />
                    Invitación personal
                </p>
                <h1 class="mt-3 text-3xl font-bold sm:text-4xl">{{ eventDetails?.name ?? 'Cargando evento…' }}</h1>
                <p v-if="eventCountdown" class="mt-4 inline-flex items-center gap-1.5 rounded-full border border-white/20 bg-white/10 px-3 py-1.5 text-xs font-bold text-white backdrop-blur">
                    <AppIcon name="clock" :size="13" />
                    {{ eventCountdown }}
                </p>
                <p v-if="guestDetails" class="mt-3 flex flex-wrap items-center gap-2 text-blue-100">
                    <AppIcon name="user" :size="16" />
                    Para {{ guestDetails.name }}
                    <StatusBadge v-if="guestDetails.invitation_status" :status="guestDetails.invitation_status" show-icon class="!border-white/20 !bg-white/10 !text-white" />
                </p>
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
                <section v-if="guestDetails" class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm" aria-labelledby="rsvp-title">
                    <h2 id="rsvp-title" class="text-xl font-bold text-slate-950">¿Vas a asistir?</h2>
                    <div v-if="eventDetails.phase === 'planning'" class="mt-3 grid gap-3 sm:grid-cols-2">
                        <button type="button" class="inline-flex min-h-12 items-center justify-center gap-2 rounded-xl border px-4 text-sm font-bold transition disabled:opacity-60" :class="guestDetails.invitation_status === 'confirmed' ? 'border-emerald-600 bg-emerald-600 text-white' : 'border-emerald-200 text-emerald-700 hover:bg-emerald-50'" :aria-pressed="guestDetails.invitation_status === 'confirmed'" :disabled="Boolean(savingStatus)" @click="respond('confirmed')">
                            <LoadingSpinner v-if="savingStatus === 'confirmed'" :size="15" label="Confirmando" /><AppIcon v-else name="check" :size="16" />Confirmo asistencia
                        </button>
                        <button type="button" class="inline-flex min-h-12 items-center justify-center gap-2 rounded-xl border px-4 text-sm font-bold transition disabled:opacity-60" :class="guestDetails.invitation_status === 'rejected' ? 'border-rose-600 bg-rose-600 text-white' : 'border-rose-200 text-rose-700 hover:bg-rose-50'" :aria-pressed="guestDetails.invitation_status === 'rejected'" :disabled="Boolean(savingStatus)" @click="respond('rejected')">
                            <LoadingSpinner v-if="savingStatus === 'rejected'" :size="15" label="Registrando" /><AppIcon v-else name="x" :size="16" />No podré asistir
                        </button>
                    </div>
                    <p v-else class="mt-2 text-sm text-slate-600">Las confirmaciones ya están cerradas para este evento.</p>
                    <p v-if="responseError" class="mt-3 text-sm font-semibold text-rose-700" role="alert">{{ responseError }}</p>
                </section>
                <dl class="stagger-cards grid gap-4 sm:grid-cols-2">
                    <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm transition hover:-translate-y-0.5 hover:shadow-md">
                        <span class="grid size-9 place-items-center rounded-lg bg-blue-50 text-blue-600">
                            <AppIcon name="calendar" :size="17" />
                        </span>
                        <dt class="mt-3 text-xs font-bold uppercase tracking-wide text-slate-500">Fecha</dt>
                        <dd class="mt-1 text-lg font-bold">{{ formatDate(eventDetails.date) }}</dd>
                    </div>
                    <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm transition hover:-translate-y-0.5 hover:shadow-md">
                        <span class="grid size-9 place-items-center rounded-lg bg-violet-50 text-violet-600">
                            <AppIcon name="map-pin" :size="17" />
                        </span>
                        <dt class="mt-3 text-xs font-bold uppercase tracking-wide text-slate-500">Salón</dt>
                        <dd class="mt-1 text-lg font-bold">{{ venueDetails?.name ?? 'Por definir' }}</dd>
                        <dd class="mt-1 text-sm text-slate-500">{{ venueDetails?.address ?? 'Dirección por definir' }}</dd>
                        <div class="mt-3 flex flex-wrap gap-2">
                            <a v-if="mapUrl" :href="mapUrl" target="_blank" rel="noopener" class="inline-flex items-center gap-1.5 rounded-lg bg-violet-50 px-2.5 py-1.5 text-xs font-bold text-violet-700 transition hover:bg-violet-100">
                                <AppIcon name="map-pin" :size="12" />
                                Ver mapa
                            </a>
                            <button v-if="venueDetails?.address" type="button" class="inline-flex items-center gap-1.5 rounded-lg border border-slate-200 px-2.5 py-1.5 text-xs font-bold text-slate-600 transition hover:bg-slate-50" @click="copyAddress">
                                <AppIcon name="copy" :size="12" />
                                Copiar dirección
                            </button>
                        </div>
                    </div>
                </dl>

                <div class="grid gap-3 rounded-xl border border-slate-200 bg-white p-4 shadow-sm sm:grid-cols-2">
                    <button type="button" class="inline-flex items-center justify-center gap-2 rounded-xl bg-blue-600 px-4 py-3 text-sm font-bold text-white transition hover:-translate-y-0.5 hover:bg-blue-700 active:translate-y-0" @click="downloadCalendar">
                        <AppIcon name="calendar" :size="16" />
                        Agregar al calendario
                    </button>
                    <button type="button" class="inline-flex items-center justify-center gap-2 rounded-xl border border-slate-200 px-4 py-3 text-sm font-bold text-slate-700 transition hover:-translate-y-0.5 hover:border-blue-200 hover:bg-blue-50 hover:text-blue-700 active:translate-y-0" @click="shareInvitation">
                        <AppIcon name="external-link" :size="16" />
                        Compartir invitación
                    </button>
                </div>

                <div v-if="eventDetails.rules" class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
                    <h2 class="text-sm font-bold uppercase tracking-wide text-slate-500">Reglamento</h2>
                    <p class="mt-2 whitespace-pre-line text-sm leading-6 text-slate-600">{{ eventDetails.rules }}</p>
                </div>

                <div v-if="invitation.can_upload_photos" class="rounded-xl border border-violet-200 bg-violet-50 p-5 text-center">
                    <h2 class="font-bold text-slate-950">Comparte tus fotos</h2>
                    <p class="mt-1 text-sm text-slate-600">
                        Súbelas al álbum del evento hoy hasta las 23:59 (JPG, PNG o WebP, máximo 2 MB).
                        <span v-if="invitation.photo_quota" class="block font-semibold text-violet-700">
                            Te quedan {{ invitation.photo_quota.guest_remaining }} de {{ invitation.photo_quota.guest_limit }} fotos · álbum {{ invitation.photo_quota.used_total }}/{{ invitation.photo_quota.limit_total }}.
                        </span>
                    </p>
                    <input ref="photoInput" type="file" accept="image/jpeg,image/png,image/webp" multiple class="hidden" @change="uploadPhotos">
                    <button type="button" class="mt-3 inline-flex min-h-12 items-center gap-2 rounded-xl bg-violet-600 px-5 text-sm font-bold text-white hover:bg-violet-700 disabled:opacity-60" :disabled="isUploading" @click="photoInput.click()">
                        <LoadingSpinner v-if="isUploading" :size="15" label="Subiendo fotos" /><AppIcon v-else name="camera" :size="16" />
                        {{ isUploading ? 'Subiendo…' : 'Subir fotos' }}
                    </button>
                    <p v-if="uploadedCount" class="mt-2 text-sm font-semibold text-emerald-700" role="status">{{ plural(uploadedCount, 'foto enviada', 'fotos enviadas') }}. ¡Gracias!</p>
                    <p v-if="uploadError" class="mt-2 text-sm font-semibold text-rose-700" role="alert">{{ uploadError }}</p>
                </div>

                <div v-else-if="eventDetails.phase === 'event_day' && !invitation.checked_in" class="rounded-xl border border-slate-200 bg-slate-50 p-5 text-center text-sm text-slate-600">
                    Presenta este código QR en recepción al llegar. Al registrarse tu entrada se habilitará la cámara para compartir fotos hasta las 23:59.
                </div>

                <section v-if="invitation.can_view_photos" class="space-y-4 rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
                    <div class="flex items-center justify-between gap-2">
                        <h2 class="text-lg font-bold text-slate-950">Álbum del evento</h2>
                        <span class="text-xs font-semibold text-slate-500">{{ albumPhotos.length }} fotos</span>
                    </div>
                    <p v-if="isLoadingAlbum" class="py-6 text-center text-sm text-slate-500">
                        <LoadingSpinner :size="16" label="Cargando fotos" />
                    </p>
                    <div v-else-if="albumPhotos.length" class="grid gap-3 sm:grid-cols-2">
                        <a v-for="photo in albumPhotos" :key="photo.id" :href="photo.url" target="_blank" rel="noopener" class="overflow-hidden rounded-xl border border-slate-200 bg-slate-50">
                            <img :src="photo.url" alt="Recuerdo del evento" loading="lazy" class="aspect-[4/3] w-full object-cover">
                        </a>
                    </div>
                    <p v-else class="py-4 text-center text-sm text-slate-500">No se subieron fotografías en este evento.</p>
                </section>

                <div v-if="invitation.reservation" class="animate-pop-in flex items-start gap-3 rounded-xl border border-emerald-200 bg-emerald-50 p-5 text-sm text-emerald-900">
                    <span class="grid size-9 shrink-0 place-items-center rounded-lg bg-white text-emerald-600 shadow-sm">
                        <AppIcon name="chair" :size="17" />
                    </span>
                    <div>
                        <h2 class="font-bold">Tu lugar</h2>
                        <p class="mt-1">Mesa {{ invitation.reservation.table_number }} · Silla {{ invitation.reservation.seat_number }}</p>
                    </div>
                </div>
            </template>
            <PrivacyNotice data="tu nombre, correo, respuesta, asiento, asistencia y las fotos que subas" purpose="gestionar tu invitación a este evento" />
        </section>
    </main>
</template>
