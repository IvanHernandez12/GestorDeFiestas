<script setup>
/**
 * @empresa Bigbitbyte
 * @autor Antigravity
 * @creado 08/diciembre/2026
 * @descripción Detalle del evento para el dueño del salón: entregas + escáner QR de proveedores y croquis 2D (1 semana antes).
 */

import { onBeforeUnmount, ref } from 'vue';
import { Head, Link } from '@inertiajs/vue3';
import AppIcon from '../../Components/AppIcon.vue';
import AuthenticatedLayout from '../../Layouts/AuthenticatedLayout.vue';
import StatusBadge from '../../Components/StatusBadge.vue';
import TableCanvas from '../../Components/TableCanvas.vue';
import { requestApi } from '../../composables/useApi';
import { notify } from '../../composables/useToast';

const props = defineProps({
    venue: { type: Object, required: true },
    event: { type: Object, required: true },
    detailsAvailable: { type: Boolean, default: false },
    detailsAvailableFrom: { type: String, required: true },
    deliveries: { type: Array, default: () => [] },
    tables: { type: Array, default: () => [] },
    spaces: { type: Array, default: () => [] },
    guests: { type: Array, default: () => [] },
});

const activeSection = ref('deliveries');
const deliveryList = ref([...props.deliveries]);
const showScanner = ref(false);
const manualToken = ref('');
const isScanning = ref(false);
const scanError = ref('');
const isCameraActive = ref(false);
const videoEl = ref(null);
const cameraSupported = typeof window !== 'undefined' && 'BarcodeDetector' in window && Boolean(navigator.mediaDevices?.getUserMedia);

let mediaStream = null;
let frameId = null;
let detector = null;

const UUID_REGEX = /[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}/i;

function statusVariant(status) {
    return {
        confirmed: 'warning',
        paid: 'info',
        delivered: 'success',
    }[status] ?? 'neutral';
}

async function submitProviderQr(raw) {
    const match = String(raw ?? '').trim().match(UUID_REGEX);

    if (!match) {
        scanError.value = 'Ingresa o escanea un código QR válido del proveedor.';

        return;
    }

    if (isScanning.value) {
        return;
    }

    isScanning.value = true;
    scanError.value = '';

    try {
        const data = await requestApi(`/api/venue/events/${props.event.id}/scan-provider-qr`, {
            method: 'POST',
            body: { qr_token: match[0].toLowerCase() },
        });

        deliveryList.value = deliveryList.value.map((item) => (
            item.booking_id === data.delivery.booking_id
                ? { ...item, status: 'delivered', status_label: 'Entregado y validado', delivered_at: data.delivery.delivered_at, can_scan_today: false }
                : item
        ));
        manualToken.value = '';
        notify.success('Entrega validada', data.message);
        stopCamera();
    } catch (error) {
        scanError.value = error.message;
        notify.error('QR no válido para entrega', error.message);
    } finally {
        isScanning.value = false;
    }
}

async function startCamera() {
    if (!cameraSupported) {
        return;
    }

    scanError.value = '';

    try {
        detector = new window.BarcodeDetector({ formats: ['qr_code'] });
        mediaStream = await navigator.mediaDevices.getUserMedia({ video: { facingMode: 'environment' } });
        isCameraActive.value = true;

        if (videoEl.value) {
            videoEl.value.srcObject = mediaStream;
            await videoEl.value.play();
            scanLoop();
        }
    } catch {
        scanError.value = 'No se pudo acceder a la cámara. Puedes ingresar el código manualmente.';
        stopCamera();
    }
}

function scanLoop() {
    if (!isCameraActive.value || !videoEl.value || !detector) {
        return;
    }

    detector.detect(videoEl.value)
        .then((codes) => {
            if (codes.length && codes[0].rawValue) {
                submitProviderQr(codes[0].rawValue);
            }
        })
        .catch(() => {})
        .finally(() => {
            if (isCameraActive.value) {
                frameId = window.requestAnimationFrame(scanLoop);
            }
        });
}

function stopCamera() {
    isCameraActive.value = false;
    if (frameId !== null) {
        window.cancelAnimationFrame(frameId);
        frameId = null;
    }
    if (mediaStream) {
        mediaStream.getTracks().forEach((track) => track.stop());
        mediaStream = null;
    }
}

function toggleScanner() {
    showScanner.value = !showScanner.value;
    if (!showScanner.value) {
        stopCamera();
    }
}

onBeforeUnmount(stopCamera);
</script>

<template>
    <Head :title="`${event.name} · ${venue.name}`" />

    <AuthenticatedLayout>
        <div class="mx-auto max-w-6xl space-y-6">
            <Link href="/venue/events" class="inline-flex items-center gap-2 text-sm font-bold text-blue-700 hover:text-blue-900">
                <AppIcon name="arrow-left" :size="16" />
                Volver a eventos de {{ venue.name }}
            </Link>

            <header class="rounded-3xl border border-slate-200 bg-white p-6 shadow-sm">
                <p class="text-xs font-bold uppercase tracking-wide text-blue-600">{{ event.category }} · {{ event.event_date }} · {{ event.event_time }} hrs</p>
                <h1 class="mt-1 text-2xl font-bold text-slate-950">{{ event.name }}</h1>
                <p class="mt-1 text-sm text-slate-600">Organizador: <strong>{{ event.organizer_name }}</strong> · {{ event.guest_count }} invitados · Salón: {{ venue.name }}</p>
            </header>

            <section v-if="!detailsAvailable" class="rounded-3xl border border-amber-200 bg-amber-50 p-8 text-center">
                <span class="mx-auto grid size-12 place-items-center rounded-2xl bg-white text-amber-600 shadow-sm">
                    <AppIcon name="lock" :size="22" />
                </span>
                <h2 class="mt-4 text-lg font-bold text-slate-950">Consulta habilitada una semana antes del evento</h2>
                <p class="mx-auto mt-2 max-w-xl text-sm text-slate-700">
                    La lista de proveedores que entregarán en tu salón, el escáner QR de entregas y el acomodo de mesas y sillas estarán disponibles a partir del <strong>{{ detailsAvailableFrom }}</strong>.
                </p>
            </section>

            <template v-else>
                <div class="flex flex-wrap gap-2" role="tablist" aria-label="Opciones del evento en salón">
                    <button
                        type="button"
                        role="tab"
                        :aria-selected="activeSection === 'deliveries'"
                        class="inline-flex min-h-11 items-center gap-2 rounded-xl px-5 text-sm font-bold transition"
                        :class="activeSection === 'deliveries' ? 'bg-blue-600 text-white shadow-sm' : 'border border-slate-200 bg-white text-slate-700 hover:border-blue-300'"
                        @click="activeSection = 'deliveries'"
                    >
                        <AppIcon name="qr-code" :size="16" />
                        Proveedores y Escáner QR
                    </button>
                    <button
                        type="button"
                        role="tab"
                        :aria-selected="activeSection === 'layout'"
                        class="inline-flex min-h-11 items-center gap-2 rounded-xl px-5 text-sm font-bold transition"
                        :class="activeSection === 'layout' ? 'bg-blue-600 text-white shadow-sm' : 'border border-slate-200 bg-white text-slate-700 hover:border-blue-300'"
                        @click="activeSection = 'layout'; stopCamera()"
                    >
                        <AppIcon name="layout-grid" :size="16" />
                        Acomodo de mesas y sillas
                    </button>
                </div>

                <section v-if="activeSection === 'deliveries'" class="space-y-5 rounded-3xl border border-slate-200 bg-white p-6 shadow-sm">
                    <div>
                        <h2 class="text-lg font-bold text-slate-950">Proveedores programados para entregar en el salón</h2>
                        <p class="mt-1 text-sm text-slate-500">Revisa quién entregará, a qué hora y qué servicio dará antes de escanear su código QR al llegar.</p>
                    </div>

                    <div v-if="!deliveryList.length" class="rounded-2xl border border-dashed border-slate-300 bg-slate-50 px-5 py-10 text-center text-sm text-slate-500">
                        Todavía no hay proveedores con entrega confirmada para este evento.
                    </div>

                    <ul v-else class="divide-y divide-slate-100 rounded-2xl border border-slate-100">
                        <li v-for="item in deliveryList" :key="item.booking_id" class="flex flex-wrap items-center justify-between gap-4 p-4">
                            <div class="space-y-1">
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="text-xs font-bold uppercase tracking-wide text-blue-600">{{ item.category }}</span>
                                    <h3 class="font-bold text-slate-950">{{ item.provider_name }}</h3>
                                </div>
                                <p class="text-sm text-slate-700">Servicio: <strong>{{ item.services.join(', ') }}</strong></p>
                                <p class="text-xs text-slate-500">
                                    Entrega programada: <strong>{{ item.delivery_date }}</strong> a las <strong>{{ item.delivery_time }} hrs</strong>
                                    <template v-if="item.delivery_notes"> · {{ item.delivery_notes }}</template>
                                </p>
                            </div>
                            <div class="flex flex-col items-end gap-1">
                                <StatusBadge :status="statusVariant(item.status)" :label="item.status_label" show-icon />
                                <span v-if="item.delivered_at" class="text-[11px] text-emerald-700">Recibido: {{ item.delivered_at }}</span>
                            </div>
                        </li>
                    </ul>

                    <div class="border-t border-slate-100 pt-4">
                        <button
                            type="button"
                            class="inline-flex min-h-12 items-center gap-2 rounded-xl bg-emerald-600 px-6 text-sm font-bold text-white shadow-sm transition hover:bg-emerald-700"
                            @click="toggleScanner"
                        >
                            <AppIcon name="qr-code" :size="18" />
                            {{ showScanner ? 'Cerrar escáner de proveedor' : 'Escanear QR de proveedor' }}
                        </button>

                        <div v-if="showScanner" class="mt-4 space-y-4 rounded-2xl border border-emerald-200 bg-emerald-50/50 p-5">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <p class="text-sm font-bold text-slate-950">Validar llegada de proveedor</p>
                                <button
                                    v-if="cameraSupported"
                                    type="button"
                                    class="rounded-lg bg-slate-900 px-3.5 py-2 text-xs font-bold text-white"
                                    @click="isCameraActive ? stopCamera() : startCamera()"
                                >
                                    {{ isCameraActive ? 'Detener cámara' : 'Activar cámara QR' }}
                                </button>
                            </div>

                            <video v-show="isCameraActive" ref="videoEl" class="mx-auto max-h-64 w-full max-w-md rounded-xl bg-black object-cover" playsinline muted></video>

                            <form class="flex flex-wrap gap-2" @submit.prevent="submitProviderQr(manualToken)">
                                <input
                                    v-model="manualToken"
                                    type="text"
                                    placeholder="O pega/escribe el código UUID del QR del proveedor…"
                                    class="min-h-11 flex-1 rounded-xl border border-slate-200 bg-white px-3.5 text-sm outline-none focus:border-emerald-500"
                                >
                                <button
                                    type="submit"
                                    :disabled="isScanning || !manualToken.trim()"
                                    class="min-h-11 rounded-xl bg-emerald-600 px-5 text-xs font-bold text-white hover:bg-emerald-700 disabled:opacity-50"
                                >
                                    {{ isScanning ? 'Validando…' : 'Validar entrega' }}
                                </button>
                            </form>
                            <p v-if="scanError" class="text-xs font-semibold text-rose-700" role="alert">{{ scanError }}</p>
                        </div>
                    </div>
                </section>

                <section v-else class="rounded-3xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
                    <TableCanvas
                        :event="event"
                        :tables="tables"
                        :spaces="spaces"
                        :guests="guests"
                        :read-only="true"
                        @close="activeSection = 'deliveries'"
                    />
                </section>
            </template>
        </div>
    </AuthenticatedLayout>
</template>
