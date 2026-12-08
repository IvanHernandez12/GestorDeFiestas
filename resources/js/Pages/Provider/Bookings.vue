<script setup>
/**
 * @empresa Bigbitbyte
 * @autor Antigravity
 * @creado 08/diciembre/2026
 * @descripción Bandeja del proveedor con tarjetas de próximos eventos, detalle con chat, confirmación de entrega y QR.
 */

import { computed, onBeforeUnmount, reactive, ref } from 'vue';
import { Head, Link } from '@inertiajs/vue3';
import QrcodeVue from 'qrcode.vue';
import AppIcon from '../../Components/AppIcon.vue';
import AuthenticatedLayout from '../../Layouts/AuthenticatedLayout.vue';
import StatusBadge from '../../Components/StatusBadge.vue';
import { requestApi } from '../../composables/useApi';
import { notify } from '../../composables/useToast';

const props = defineProps({
    provider: { type: Object, required: true },
    bookings: { type: Array, default: () => [] },
});

const list = ref([...props.bookings]);
const selectedId = ref(null);
const messages = ref([]);
const isLoadingDetail = ref(false);
const isSending = ref(false);
const isConfirming = ref(false);
const isAddingItem = ref(false);
const showQrModal = ref(false);
const messageDraft = ref('');
let pollTimer = null;

const scheduleForm = reactive({
    delivery_date: '',
    delivery_time: '12:00',
    delivery_notes: '',
});

const extraForm = reactive({
    mode: 'catalog',
    provider_service_id: '',
    name: '',
    unit_price: '',
    quantity: 1,
});

const selectedBooking = computed(() => list.value.find((item) => item.id === selectedId.value) ?? null);

function formatCurrency(value) {
    return new Intl.NumberFormat('es-MX', {
        style: 'currency',
        currency: 'MXN',
        maximumFractionDigits: 2,
    }).format(Number(value ?? 0));
}

function statusVariant(status) {
    return {
        requested: 'warning',
        confirmed: 'info',
        paid: 'success',
        delivered: 'success',
        cancelled: 'neutral',
    }[status] ?? 'neutral';
}

function replaceBooking(updated) {
    list.value = list.value.map((item) => (item.id === updated.id ? updated : item));
}

async function openBooking(booking) {
    selectedId.value = booking.id;
    scheduleForm.delivery_date = booking.delivery_date || booking.min_delivery_date;
    scheduleForm.delivery_time = booking.delivery_time || '12:00';
    scheduleForm.delivery_notes = booking.delivery_notes || '';
    extraForm.provider_service_id = booking.provider.services?.[0]?.id ?? '';
    isLoadingDetail.value = true;
    showQrModal.value = false;

    try {
        const data = await requestApi(`/api/provider/bookings/${booking.id}`);
        if (data.booking) {
            replaceBooking(data.booking);
        }
        messages.value = data.messages ?? [];
        startPolling(booking.id);
    } catch (error) {
        notify.error('No se pudo abrir el evento', error.message);
    } finally {
        isLoadingDetail.value = false;
    }
}

function backToCards() {
    selectedId.value = null;
    showQrModal.value = false;
    stopPolling();
}

function startPolling(bookingId) {
    stopPolling();
    pollTimer = window.setInterval(async () => {
        if (selectedId.value !== bookingId) {
            return;
        }

        try {
            const data = await requestApi(`/api/provider/bookings/${bookingId}`);
            if (data.booking) {
                replaceBooking(data.booking);
            }
            messages.value = data.messages ?? [];
        } catch {
            // Silencioso
        }
    }, 5000);
}

function stopPolling() {
    if (pollTimer !== null) {
        window.clearInterval(pollTimer);
        pollTimer = null;
    }
}

async function sendMessage() {
    const body = messageDraft.value.trim();

    if (!body || !selectedBooking.value || isSending.value) {
        return;
    }

    isSending.value = true;

    try {
        const data = await requestApi(`/api/provider/bookings/${selectedBooking.value.id}/messages`, {
            method: 'POST',
            body: { body },
        });
        messages.value.push(data.message);
        messageDraft.value = '';
    } catch (error) {
        notify.error('No se pudo enviar', error.message);
    } finally {
        isSending.value = false;
    }
}

async function addItem() {
    if (!selectedBooking.value || isAddingItem.value) {
        return;
    }

    isAddingItem.value = true;

    try {
        const body = extraForm.mode === 'catalog'
            ? { provider_service_id: Number(extraForm.provider_service_id), quantity: Number(extraForm.quantity || 1) }
            : { name: extraForm.name.trim(), unit_price: Number(extraForm.unit_price), quantity: Number(extraForm.quantity || 1) };

        const data = await requestApi(`/api/provider/bookings/${selectedBooking.value.id}/items`, {
            method: 'POST',
            body,
        });
        replaceBooking(data.booking);
        extraForm.name = '';
        extraForm.unit_price = '';
        extraForm.quantity = 1;
        notify.success('Concepto agregado', 'El organizador verá el nuevo total en su panel.');
    } catch (error) {
        notify.error('No se pudo agregar', error.message);
    } finally {
        isAddingItem.value = false;
    }
}

async function removeItem(itemId) {
    if (!selectedBooking.value) {
        return;
    }

    try {
        const data = await requestApi(`/api/provider/bookings/${selectedBooking.value.id}/items/${itemId}`, {
            method: 'DELETE',
        });
        replaceBooking(data.booking);
    } catch (error) {
        notify.error('No se pudo quitar', error.message);
    }
}

async function confirmSchedule() {
    if (!selectedBooking.value || isConfirming.value) {
        return;
    }

    isConfirming.value = true;

    try {
        const data = await requestApi(`/api/provider/bookings/${selectedBooking.value.id}/confirm`, {
            method: 'PATCH',
            body: {
                delivery_date: scheduleForm.delivery_date,
                delivery_time: scheduleForm.delivery_time,
                delivery_notes: scheduleForm.delivery_notes.trim() || null,
            },
        });
        replaceBooking(data.booking);
        notify.success('Entrega confirmada', 'Cuando el organizador realice el pago previo se activará tu QR.');
    } catch (error) {
        notify.error('Revisa la fecha de entrega', error.message);
    } finally {
        isConfirming.value = false;
    }
}

onBeforeUnmount(stopPolling);
</script>

<template>
    <Head title="Próximos eventos · Proveedor" />

    <AuthenticatedLayout>
        <div class="mx-auto max-w-5xl space-y-6">
            <div v-if="!selectedBooking" class="space-y-6">
                <div class="flex flex-wrap items-end justify-between gap-3">
                    <div>
                        <p class="text-xs font-bold uppercase tracking-[0.16em] text-blue-600">Panel de proveedor</p>
                        <h1 class="mt-1 text-3xl font-bold tracking-tight text-slate-950">Próximos eventos en puerta</h1>
                        <p class="mt-2 text-sm text-slate-600">{{ provider.name }} · Solicitudes enviadas por organizadores.</p>
                    </div>
                    <Link href="/provider/profile" class="inline-flex min-h-10 items-center gap-1.5 rounded-xl border border-slate-200 bg-white px-4 text-xs font-bold text-slate-700 hover:border-blue-300 hover:text-blue-700">
                        <AppIcon name="building" :size="15" />
                        Mis servicios y precios
                    </Link>
                </div>

                <div v-if="!list.length" class="rounded-3xl border border-dashed border-slate-300 bg-white px-6 py-14 text-center">
                    <p class="text-base font-bold text-slate-900">Aún no tienes solicitudes de eventos</p>
                    <p class="mt-1 text-sm text-slate-500">Cuando un organizador agregue alguno de tus servicios o paquetes a su evento, aparecerá aquí en tarjeta.</p>
                </div>

                <div v-else class="grid gap-4 md:grid-cols-2">
                    <article
                        v-for="booking in list"
                        :key="booking.id"
                        class="group flex cursor-pointer flex-col justify-between rounded-3xl border border-slate-200 bg-white p-5 shadow-sm transition hover:-translate-y-0.5 hover:border-blue-300 hover:shadow-md"
                        @click="openBooking(booking)"
                    >
                        <div>
                            <div class="flex items-start justify-between gap-3">
                                <div>
                                    <p class="text-xs font-bold uppercase tracking-wide text-blue-600">{{ booking.event.category }} · {{ booking.event.event_date }} · {{ booking.event.event_time }} hrs</p>
                                    <h2 class="mt-1 text-xl font-bold text-slate-950">{{ booking.event.name }}</h2>
                                </div>
                                <StatusBadge :status="statusVariant(booking.status)" :label="booking.status_label" />
                            </div>

                            <dl class="mt-4 space-y-1.5 text-sm text-slate-600">
                                <div class="flex justify-between gap-2"><dt class="text-slate-500">Cliente:</dt><dd class="font-semibold text-slate-900">{{ booking.event.organizer_name }}</dd></div>
                                <div class="flex justify-between gap-2"><dt class="text-slate-500">Salón:</dt><dd class="truncate font-semibold text-slate-900">{{ booking.event.venue_name }}</dd></div>
                                <div class="flex justify-between gap-2"><dt class="text-slate-500">Servicio:</dt><dd class="truncate font-semibold text-slate-900">{{ booking.items.map((i) => i.name).join(', ') }}</dd></div>
                                <div class="flex justify-between gap-2"><dt class="text-slate-500">Entrega:</dt><dd class="font-semibold text-slate-900">{{ booking.delivery_date ? `${booking.delivery_date} · ${booking.delivery_time}` : 'Pendiente de acordar' }}</dd></div>
                            </dl>
                        </div>

                        <div class="mt-5 flex items-center justify-between border-t border-slate-100 pt-4">
                            <div class="flex items-center gap-2">
                                <span class="text-lg font-bold text-slate-950">{{ formatCurrency(booking.total_amount) }}</span>
                                <span v-if="booking.unread_count > 0" class="rounded-full bg-rose-600 px-2.5 py-0.5 text-[11px] font-bold text-white">{{ booking.unread_count }} mensajes</span>
                            </div>
                            <span class="inline-flex items-center gap-1.5 text-xs font-bold text-blue-600 group-hover:translate-x-0.5 transition">
                                Ver detalles y chat
                                <AppIcon name="arrow-right" :size="16" />
                            </span>
                        </div>
                    </article>
                </div>
            </div>

            <div v-else class="space-y-6">
                <button type="button" class="inline-flex items-center gap-2 text-sm font-bold text-blue-700 hover:text-blue-900" @click="backToCards">
                    <AppIcon name="arrow-left" :size="16" />
                    Volver a tarjetas de eventos
                </button>

                <header class="flex flex-wrap items-start justify-between gap-4 rounded-3xl border border-slate-200 bg-white p-6 shadow-sm">
                    <div>
                        <p class="text-xs font-bold uppercase tracking-wide text-blue-600">{{ selectedBooking.event.category }} · Evento: {{ selectedBooking.event.event_date }} ({{ selectedBooking.event.event_time }} hrs)</p>
                        <h1 class="mt-1 text-2xl font-bold text-slate-950">{{ selectedBooking.event.name }}</h1>
                        <p class="mt-1 text-sm text-slate-600">Organizador: <strong>{{ selectedBooking.event.organizer_name }}</strong> · {{ selectedBooking.event.guest_count }} invitados</p>
                        <p class="mt-0.5 text-xs text-slate-500">Ubicación: {{ selectedBooking.event.venue_name }} ({{ selectedBooking.event.venue_address }})</p>
                    </div>
                    <div class="flex flex-col items-end gap-2">
                        <StatusBadge :status="statusVariant(selectedBooking.status)" :label="selectedBooking.status_label" show-icon />
                        <button
                            type="button"
                            :disabled="!selectedBooking.qr_enabled"
                            class="inline-flex min-h-11 items-center gap-2 rounded-xl bg-emerald-600 px-4 text-xs font-bold text-white transition hover:bg-emerald-700 disabled:cursor-not-allowed disabled:bg-slate-200 disabled:text-slate-500"
                            @click="showQrModal = !showQrModal"
                        >
                            <AppIcon name="qr-code" :size="16" />
                            {{ showQrModal ? 'Ocultar mi QR' : 'Mostrar mi QR de entrega' }}
                        </button>
                        <p class="max-w-xs text-right text-[11px] text-slate-500">{{ selectedBooking.qr_reason }}</p>
                    </div>
                </header>

                <div v-if="showQrModal && selectedBooking.qr_enabled && selectedBooking.qr_token" class="flex flex-col items-center rounded-3xl border-2 border-emerald-200 bg-emerald-50/60 p-6 text-center">
                    <p class="text-xs font-bold uppercase tracking-wide text-emerald-700">Pase QR de Entrega en Salón</p>
                    <h2 class="mt-1 text-lg font-bold text-slate-950">{{ provider.name }}</h2>
                    <p class="mt-1 text-xs text-slate-600">Entrega programada: {{ selectedBooking.delivery_date }} a las {{ selectedBooking.delivery_time }} hrs</p>
                    <div class="mt-4 rounded-2xl bg-white p-4 shadow-sm">
                        <QrcodeVue :value="selectedBooking.qr_token" :size="210" level="M" render-as="svg" />
                    </div>
                    <p class="mt-3 font-mono text-xs text-slate-600">{{ selectedBooking.qr_token }}</p>
                    <p class="mt-1 text-xs text-slate-500">Muéstralo al encargado del salón al llegar para validar tu entrega.</p>
                </div>

                <div class="grid gap-6 lg:grid-cols-2">
                    <section class="space-y-5 rounded-3xl border border-slate-200 bg-white p-5 shadow-sm">
                        <div>
                            <h2 class="text-base font-bold text-slate-950">Paquetes y servicios de este evento</h2>
                            <p class="text-xs text-slate-500">Puedes agregar servicios o ajustes cotizados mientras aún no se haya pagado.</p>
                        </div>

                        <ul class="divide-y divide-slate-100 rounded-2xl bg-slate-50 p-3.5 text-sm">
                            <li v-for="item in selectedBooking.items" :key="item.id" class="flex items-center justify-between gap-2 py-2">
                                <div>
                                    <p class="font-semibold text-slate-900">{{ item.name }} <span v-if="item.quantity > 1" class="text-xs text-slate-500">×{{ item.quantity }}</span></p>
                                    <p class="text-xs text-slate-500">{{ formatCurrency(item.unit_price) }} c/u</p>
                                </div>
                                <div class="flex items-center gap-3">
                                    <span class="font-bold text-slate-900">{{ formatCurrency(item.subtotal) }}</span>
                                    <button v-if="selectedBooking.can_edit_items && selectedBooking.items.length > 1" type="button" class="text-xs font-bold text-rose-600" @click="removeItem(item.id)">Quitar</button>
                                </div>
                            </li>
                            <li class="flex justify-between pt-2.5 text-base font-bold text-slate-950">
                                <span>Total</span>
                                <span>{{ formatCurrency(selectedBooking.total_amount) }}</span>
                            </li>
                        </ul>

                        <form v-if="selectedBooking.can_edit_items" class="space-y-3 rounded-2xl border border-slate-100 p-3.5" @submit.prevent="addItem">
                            <div class="flex gap-2 text-xs font-bold">
                                <button type="button" class="rounded-lg px-3 py-1.5" :class="extraForm.mode === 'catalog' ? 'bg-blue-600 text-white' : 'bg-slate-100 text-slate-600'" @click="extraForm.mode = 'catalog'">De mi catálogo</button>
                                <button type="button" class="rounded-lg px-3 py-1.5" :class="extraForm.mode === 'custom' ? 'bg-blue-600 text-white' : 'bg-slate-100 text-slate-600'" @click="extraForm.mode = 'custom'">Cotización especial</button>
                            </div>
                            <div v-if="extraForm.mode === 'catalog'" class="grid grid-cols-[1fr_5rem] gap-2">
                                <select v-model="extraForm.provider_service_id" required class="min-h-10 rounded-xl border border-slate-200 px-3 text-sm">
                                    <option v-for="srv in selectedBooking.provider.services" :key="srv.id" :value="srv.id">{{ srv.name }} ({{ formatCurrency(srv.price) }})</option>
                                </select>
                                <input v-model="extraForm.quantity" type="number" min="1" max="100" required class="min-h-10 rounded-xl border border-slate-200 px-2.5 text-sm">
                            </div>
                            <div v-else class="grid grid-cols-1 gap-2 sm:grid-cols-[1fr_7rem]">
                                <input v-model="extraForm.name" type="text" required placeholder="Concepto cotizado" class="min-h-10 rounded-xl border border-slate-200 px-3 text-sm">
                                <input v-model="extraForm.unit_price" type="number" min="1" step="0.01" required placeholder="Precio" class="min-h-10 rounded-xl border border-slate-200 px-3 text-sm">
                            </div>
                            <button type="submit" :disabled="isAddingItem" class="min-h-9 rounded-xl bg-slate-900 px-4 text-xs font-bold text-white hover:bg-slate-800">Agregar al evento</button>
                        </form>

                        <form v-if="selectedBooking.status !== 'delivered'" class="space-y-3 border-t border-slate-100 pt-4" @submit.prevent="confirmSchedule">
                            <div>
                                <h3 class="text-sm font-bold text-slate-950">Acuerdo de entrega y confirmación</h3>
                                <p class="text-xs text-slate-500">Avisa cuándo entregarás (máximo 1 semana antes, un día antes o el día del evento). Fecha límite de aviso: {{ selectedBooking.notice_deadline }}.</p>
                            </div>
                            <p v-if="selectedBooking.notice_expired" class="rounded-xl bg-rose-50 px-3 py-2 text-xs font-semibold text-rose-700">El plazo de aviso de 1 semana antes venció sin confirmar.</p>
                            <div class="grid grid-cols-2 gap-3">
                                <label class="text-xs font-bold text-slate-700">Fecha de entrega *
                                    <input v-model="scheduleForm.delivery_date" type="date" :min="selectedBooking.min_delivery_date" :max="selectedBooking.max_delivery_date" required class="mt-1 min-h-10 w-full rounded-xl border border-slate-200 px-3 text-sm font-normal">
                                </label>
                                <label class="text-xs font-bold text-slate-700">Hora de entrega *
                                    <input v-model="scheduleForm.delivery_time" type="time" required class="mt-1 min-h-10 w-full rounded-xl border border-slate-200 px-3 text-sm font-normal">
                                </label>
                            </div>
                            <label class="block text-xs font-bold text-slate-700">Notas de entrega (opcional)
                                <input v-model="scheduleForm.delivery_notes" type="text" maxlength="500" placeholder="Ej. Llegamos con camión para montaje…" class="mt-1 min-h-10 w-full rounded-xl border border-slate-200 px-3 text-sm font-normal">
                            </label>
                            <button type="submit" :disabled="isConfirming || selectedBooking.notice_expired" class="min-h-11 w-full rounded-xl bg-blue-600 px-4 text-xs font-bold text-white hover:bg-blue-700 disabled:bg-slate-300">
                                {{ isConfirming ? 'Confirmando…' : 'Confirmar paquete y fecha de entrega' }}
                            </button>
                        </form>
                    </section>

                    <section class="flex flex-col justify-between rounded-3xl border border-slate-200 bg-white p-5 shadow-sm">
                        <div>
                            <h2 class="text-base font-bold text-slate-950">Chat con {{ selectedBooking.event.organizer_name }}</h2>
                            <p class="text-xs text-slate-500">Resuelvan dudas, coticen servicios extra y acuerden el horario de entrega.</p>
                        </div>

                        <div class="my-4 h-96 space-y-2.5 overflow-y-auto rounded-2xl bg-slate-50 p-3.5">
                            <p v-if="isLoadingDetail" class="py-10 text-center text-xs text-slate-400">Cargando mensajes…</p>
                            <p v-else-if="!messages.length" class="py-10 text-center text-xs text-slate-400">Inicia la conversación con el organizador para ponerse de acuerdo en la entrega.</p>
                            <div
                                v-for="msg in messages"
                                :key="msg.id"
                                class="flex flex-col rounded-2xl px-3.5 py-2.5 text-sm"
                                :class="msg.sender_role === 'provider' ? 'ml-auto max-w-[82%] bg-blue-600 text-white' : 'mr-auto max-w-[82%] bg-white text-slate-800 shadow-sm'"
                            >
                                <div class="flex items-center justify-between gap-3 text-[10px] opacity-80">
                                    <span class="font-bold">{{ msg.sender_role === 'provider' ? 'Tú' : msg.sender_name }}</span>
                                    <span>{{ msg.created_at }}</span>
                                </div>
                                <p class="mt-0.5 whitespace-pre-line">{{ msg.body }}</p>
                            </div>
                        </div>

                        <form class="flex gap-2" @submit.prevent="sendMessage">
                            <input v-model="messageDraft" type="text" maxlength="2000" placeholder="Escribe un mensaje al organizador…" class="min-h-11 flex-1 rounded-xl border border-slate-200 px-3.5 text-sm outline-none focus:border-blue-400 focus:ring-4 focus:ring-blue-50">
                            <button type="submit" :disabled="isSending || !messageDraft.trim()" class="min-h-11 rounded-xl bg-blue-600 px-5 text-xs font-bold text-white hover:bg-blue-700 disabled:opacity-50">Enviar</button>
                        </form>
                    </section>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
