<script setup>
/**
 * @empresa Bigbitbyte
 * @autor Ivan Hernandez Hinojosa
 * @creado 06/diciembre/2026
 * @descripción Escáner web de códigos QR para registrar la asistencia de invitados el día del evento.
 */

import { onBeforeUnmount, ref } from 'vue';
import AppIcon from './AppIcon.vue';
import LoadingSpinner from './LoadingSpinner.vue';
import { requestApi } from '../composables/useApi';
import { notify } from '../composables/useToast';

const props = defineProps({
    eventId: { type: Number, required: true },
});

const emit = defineEmits(['checkedIn']);

const UUID_REGEX = /[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}/i;

const videoEl = ref(null);
const manualCode = ref('');
const isSubmitting = ref(false);
const isCameraActive = ref(false);
const cameraSupported = ref(typeof window !== 'undefined' && 'BarcodeDetector' in window && Boolean(navigator.mediaDevices?.getUserMedia));
const cameraError = ref('');
const scanError = ref('');
const lastCheckIn = ref(null);

let mediaStream = null;
let scanFrameId = null;
let detector = null;
let lastScannedToken = '';
let lastScannedAt = 0;

function extractUuid(rawValue) {
    const match = String(rawValue ?? '').trim().match(UUID_REGEX);

    return match ? match[0].toLowerCase() : '';
}

async function submitToken(rawValue) {
    const qrToken = extractUuid(rawValue);

    if (!qrToken) {
        scanError.value = 'No se encontró un código QR válido. Pega el token UUID o el enlace personal del invitado.';

        return;
    }

    scanError.value = '';
    isSubmitting.value = true;

    try {
        const data = await requestApi(`/api/events/${props.eventId}/check-in-qr`, {
            method: 'POST',
            body: { qr_token: qrToken },
        });

        lastCheckIn.value = data;
        manualCode.value = '';
        emit('checkedIn', data.guest);

        if (data.already_checked_in) {
            notify.info('Asistencia ya registrada', `${data.guest.name} ya había ingresado al evento.`);
        } else {
            notify.success('Asistencia confirmada', `${data.guest.name} ya tiene acceso al álbum de la app.`);
        }
    } catch (error) {
        scanError.value = error.message || 'No fue posible validar el código QR.';
    } finally {
        isSubmitting.value = false;
    }
}

async function scanLoop() {
    if (!isCameraActive.value || !videoEl.value || !detector) {
        return;
    }

    if (videoEl.value.readyState >= 2 && !isSubmitting.value) {
        try {
            const barcodes = await detector.detect(videoEl.value);
            const firstRaw = barcodes[0]?.rawValue;
            const token = extractUuid(firstRaw);
            const now = Date.now();

            if (token && (token !== lastScannedToken || now - lastScannedAt > 3500)) {
                lastScannedToken = token;
                lastScannedAt = now;
                await submitToken(token);
            }
        } catch {
            // Ignora cuadros intermedios con lectura incompleta.
        }
    }

    if (isCameraActive.value) {
        scanFrameId = requestAnimationFrame(scanLoop);
    }
}

async function startCamera() {
    cameraError.value = '';
    scanError.value = '';

    if (!cameraSupported.value) {
        cameraError.value = 'Tu navegador no soporta lectura nativa con BarcodeDetector. Usa la captura manual o un lector USB.';

        return;
    }

    try {
        detector = new window.BarcodeDetector({ formats: ['qr_code'] });
        mediaStream = await navigator.mediaDevices.getUserMedia({
            video: { facingMode: 'environment' },
            audio: false,
        });
        isCameraActive.value = true;

        if (videoEl.value) {
            videoEl.value.srcObject = mediaStream;
            await videoEl.value.play();
        }

        scanFrameId = requestAnimationFrame(scanLoop);
    } catch {
        stopCamera();
        cameraError.value = 'No se pudo acceder a la cámara. Verifica permisos o usa el campo de código manual.';
    }
}

function stopCamera() {
    isCameraActive.value = false;

    if (scanFrameId !== null) {
        cancelAnimationFrame(scanFrameId);
        scanFrameId = null;
    }

    if (mediaStream) {
        mediaStream.getTracks().forEach((track) => track.stop());
        mediaStream = null;
    }

    if (videoEl.value) {
        videoEl.value.srcObject = null;
    }
}

onBeforeUnmount(stopCamera);
</script>

<template>
    <div class="rounded-2xl border border-emerald-200 bg-emerald-50/60 p-5 space-y-4">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div class="flex items-start gap-3">
                <span class="grid size-10 shrink-0 place-items-center rounded-xl bg-emerald-600 text-white shadow-sm">
                    <AppIcon name="qr-code" :size="19" />
                </span>
                <div>
                    <h3 class="text-base font-bold text-slate-950">Escáner QR de acceso (Administrador)</h3>
                    <p class="text-xs text-slate-600">Escanea el QR del invitado o pega su enlace/token para registrar asistencia y activar su cámara móvil.</p>
                </div>
            </div>
            <button
                v-if="cameraSupported"
                type="button"
                class="inline-flex min-h-10 items-center gap-2 rounded-xl px-4 text-xs font-bold transition"
                :class="isCameraActive ? 'border border-rose-200 bg-white text-rose-700 hover:bg-rose-50' : 'bg-emerald-600 text-white hover:bg-emerald-700'"
                @click="isCameraActive ? stopCamera() : startCamera()"
            >
                <AppIcon :name="isCameraActive ? 'x' : 'camera'" :size="15" />
                {{ isCameraActive ? 'Detener cámara' : 'Activar cámara' }}
            </button>
        </div>

        <div v-if="isCameraActive" class="overflow-hidden rounded-xl border border-emerald-200 bg-slate-950">
            <video ref="videoEl" playsinline muted class="mx-auto max-h-64 w-full object-cover"></video>
        </div>
        <p v-if="cameraError" class="rounded-xl border border-amber-200 bg-amber-50 px-3.5 py-2.5 text-xs font-medium text-amber-800">
            {{ cameraError }}
        </p>

        <form class="flex flex-col gap-2 sm:flex-row" @submit.prevent="submitToken(manualCode)">
            <input
                v-model.trim="manualCode"
                type="text"
                required
                placeholder="Pega enlace de invitación o código UUID del QR (también compatible con lector USB)…"
                class="min-w-0 flex-1 rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 font-mono text-xs text-slate-800 outline-none focus:border-emerald-500 focus:ring-4 focus:ring-emerald-100"
            >
            <button
                type="submit"
                :disabled="isSubmitting || !manualCode"
                class="inline-flex min-h-11 shrink-0 items-center justify-center gap-2 rounded-xl bg-emerald-600 px-5 text-xs font-bold text-white transition hover:bg-emerald-700 disabled:cursor-not-allowed disabled:opacity-60"
            >
                <LoadingSpinner v-if="isSubmitting" :size="14" label="Validando QR" />
                <AppIcon v-else name="check" :size="15" />
                {{ isSubmitting ? 'Registrando…' : 'Validar asistencia' }}
            </button>
        </form>

        <p v-if="scanError" class="rounded-xl border border-rose-200 bg-rose-50 px-3.5 py-2.5 text-xs font-semibold text-rose-700" role="alert">
            {{ scanError }}
        </p>

        <div v-if="lastCheckIn" class="flex flex-wrap items-center justify-between gap-3 rounded-xl border border-emerald-200 bg-white px-4 py-3 text-xs">
            <div class="flex items-center gap-2.5">
                <span class="grid size-7 place-items-center rounded-full bg-emerald-100 text-emerald-700">
                    <AppIcon name="check" :size="14" />
                </span>
                <div>
                    <p class="font-bold text-slate-900">{{ lastCheckIn.guest.name }}</p>
                    <p class="text-slate-500">
                        {{ lastCheckIn.guest.category?.name ?? 'General' }}
                        <span v-if="lastCheckIn.guest.table"> · Mesa {{ lastCheckIn.guest.table.table_number }} · Silla {{ lastCheckIn.guest.seat_number }}</span>
                    </p>
                </div>
            </div>
            <span class="rounded-full px-2.5 py-1 font-bold" :class="lastCheckIn.already_checked_in ? 'bg-amber-50 text-amber-700' : 'bg-emerald-50 text-emerald-700'">
                {{ lastCheckIn.already_checked_in ? 'Ya registrado' : 'Check-in exitoso · Cámara habilitada' }}
            </span>
        </div>
    </div>
</template>
