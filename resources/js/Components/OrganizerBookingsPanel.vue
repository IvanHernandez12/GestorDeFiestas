<script setup>
/**
 * @empresa Bigbitbyte
 * @autor Antigravity
 * @creado 08/diciembre/2026
 * @descripción Panel del organizador en Seguimiento para chatear con proveedores, revisar entregas y pagar.
 */

import { onBeforeUnmount, ref, watch } from 'vue';
import AppIcon from './AppIcon.vue';
import LoadingSpinner from './LoadingSpinner.vue';
import StatusBadge from './StatusBadge.vue';
import { requestApi } from '../composables/useApi';
import { notify } from '../composables/useToast';

const props = defineProps({
    eventId: { type: Number, required: true },
    initialBookings: { type: Array, default: () => [] },
    canManage: { type: Boolean, default: false },
});

const bookings = ref([...props.initialBookings]);
const activeChatBookingId = ref(null);
const chatMessages = ref([]);
const isLoadingChat = ref(false);
const isSendingMessage = ref(false);
const messageDraft = ref('');
const payingBookingId = ref(null);
let pollTimer = null;

watch(() => props.initialBookings, (next) => {
    bookings.value = [...next];
});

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

async function refreshBookings() {
    try {
        const data = await requestApi(`/api/events/${props.eventId}/bookings`);
        bookings.value = data.bookings ?? [];
    } catch {
        // Silencioso en refresco de fondo
    }
}

async function openChat(booking) {
    if (activeChatBookingId.value === booking.id) {
        closeChat();

        return;
    }

    activeChatBookingId.value = booking.id;
    isLoadingChat.value = true;
    chatMessages.value = [];

    try {
        const data = await requestApi(`/api/events/${props.eventId}/bookings/${booking.id}/messages`);
        chatMessages.value = data.messages ?? [];
        if (data.booking) {
            replaceBooking(data.booking);
        }
        startPolling(booking.id);
    } catch (error) {
        notify.error('No se pudo abrir el chat', error.message);
    } finally {
        isLoadingChat.value = false;
    }
}

function closeChat() {
    activeChatBookingId.value = null;
    chatMessages.value = [];
    stopPolling();
}

function startPolling(bookingId) {
    stopPolling();
    pollTimer = window.setInterval(async () => {
        if (activeChatBookingId.value !== bookingId) {
            return;
        }

        try {
            const data = await requestApi(`/api/events/${props.eventId}/bookings/${bookingId}/messages`);
            chatMessages.value = data.messages ?? [];
            if (data.booking) {
                replaceBooking(data.booking);
            }
        } catch {
            // Ignorar fallos temporales de red
        }
    }, 5000);
}

function stopPolling() {
    if (pollTimer !== null) {
        window.clearInterval(pollTimer);
        pollTimer = null;
    }
}

function replaceBooking(updated) {
    bookings.value = bookings.value.map((item) => (item.id === updated.id ? updated : item));
}

async function sendMessage(booking) {
    const body = messageDraft.value.trim();

    if (!body || isSendingMessage.value) {
        return;
    }

    isSendingMessage.value = true;

    try {
        const data = await requestApi(`/api/events/${props.eventId}/bookings/${booking.id}/messages`, {
            method: 'POST',
            body: { body },
        });
        chatMessages.value.push(data.message);
        messageDraft.value = '';
    } catch (error) {
        notify.error('No se pudo enviar el mensaje', error.message);
    } finally {
        isSendingMessage.value = false;
    }
}

async function payBooking(booking) {
    if (payingBookingId.value !== null) {
        return;
    }

    payingBookingId.value = booking.id;

    try {
        const data = await requestApi(`/api/events/${props.eventId}/bookings/${booking.id}/pay`, {
            method: 'POST',
        });

        if (data.init_point) {
            window.location.assign(data.init_point);

            return;
        }

        notify.error('No se recibió enlace de pago', 'Intenta nuevamente.');
    } catch (error) {
        notify.error('No es posible pagar aún', error.message);
        await refreshBookings();
    } finally {
        payingBookingId.value = null;
    }
}

onBeforeUnmount(stopPolling);
</script>

<template>
    <div v-if="bookings.length" class="space-y-4">
        <article
            v-for="booking in bookings"
            :key="booking.id"
            class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm transition hover:border-blue-200"
        >
            <div class="flex flex-wrap items-start justify-between gap-3">
                <div>
                    <p class="text-xs font-bold uppercase tracking-wide text-blue-600">{{ booking.provider.category }}</p>
                    <h3 class="mt-0.5 text-lg font-bold text-slate-950">{{ booking.provider.name }}</h3>
                    <p class="mt-0.5 text-xs text-slate-500">{{ booking.provider.contact_info }}</p>
                </div>
                <StatusBadge :status="statusVariant(booking.status)" :label="booking.status_label" show-icon />
            </div>

            <div class="mt-4 rounded-xl bg-slate-50 p-3.5 text-sm">
                <p class="text-xs font-bold uppercase tracking-wide text-slate-500">Servicios y paquetes incluidos</p>
                <ul class="mt-2 divide-y divide-slate-200/70">
                    <li v-for="item in booking.items" :key="item.id" class="flex items-center justify-between gap-3 py-1.5">
                        <span class="text-slate-800">
                            <span class="font-semibold">{{ item.name }}</span>
                            <span v-if="item.quantity > 1" class="ml-1 text-xs text-slate-500">×{{ item.quantity }}</span>
                            <span v-if="item.added_by === 'provider'" class="ml-2 rounded-full bg-blue-100 px-2 py-0.5 text-[10px] font-bold text-blue-700">Cotizado en chat</span>
                        </span>
                        <span class="shrink-0 font-semibold text-slate-900">{{ formatCurrency(item.subtotal) }}</span>
                    </li>
                </ul>
                <div class="mt-2 flex items-center justify-between border-t border-slate-200 pt-2 font-bold text-slate-950">
                    <span>Total acordado</span>
                    <span>{{ formatCurrency(booking.total_amount) }}</span>
                </div>
            </div>

            <dl class="mt-4 grid gap-3 text-sm sm:grid-cols-2">
                <div class="rounded-xl border border-slate-100 px-3.5 py-2.5">
                    <dt class="text-xs text-slate-500">Entrega en salón</dt>
                    <dd class="mt-0.5 font-semibold text-slate-900">
                        {{ booking.delivery_date ? `${booking.delivery_date} a las ${booking.delivery_time || '—'} hrs` : 'Por acordar en el chat con el proveedor' }}
                    </dd>
                    <p v-if="booking.delivery_notes" class="mt-1 text-xs text-slate-500">{{ booking.delivery_notes }}</p>
                </div>
                <div class="rounded-xl border border-slate-100 px-3.5 py-2.5">
                    <dt class="text-xs text-slate-500">Estado de pago y QR</dt>
                    <dd class="mt-0.5 font-semibold text-slate-900">
                        <template v-if="booking.status === 'delivered'">Entrega validada por QR ({{ booking.delivered_at }})</template>
                        <template v-else-if="booking.status === 'paid'">Pagado · QR habilitado para el proveedor</template>
                        <template v-else-if="booking.payment_deadline">Pagar a más tardar el {{ booking.payment_deadline }}</template>
                        <template v-else>Esperando confirmación de entrega del proveedor</template>
                    </dd>
                </div>
            </dl>

            <div class="mt-4 flex flex-wrap items-center justify-between gap-2 border-t border-slate-100 pt-4">
                <button
                    type="button"
                    class="inline-flex min-h-10 items-center gap-2 rounded-xl border border-slate-200 bg-white px-4 text-xs font-bold text-slate-700 transition hover:border-blue-300 hover:text-blue-700"
                    @click="openChat(booking)"
                >
                    <AppIcon name="mail" :size="15" />
                    {{ activeChatBookingId === booking.id ? 'Ocultar chat' : 'Abrir chat y acordar entrega' }}
                    <span v-if="booking.unread_count > 0" class="rounded-full bg-rose-600 px-2 py-0.5 text-[10px] font-bold text-white">{{ booking.unread_count }}</span>
                </button>

                <button
                    v-if="canManage && booking.status === 'confirmed'"
                    type="button"
                    :disabled="!booking.can_pay || payingBookingId !== null"
                    class="inline-flex min-h-10 items-center gap-2 rounded-xl bg-emerald-600 px-4 text-xs font-bold text-white transition hover:bg-emerald-700 disabled:cursor-not-allowed disabled:bg-slate-300"
                    @click="payBooking(booking)"
                >
                    <LoadingSpinner v-if="payingBookingId === booking.id" :size="14" label="Iniciando pago" />
                    <AppIcon v-else name="credit-card" :size="15" />
                    {{ booking.can_pay ? `Pagar servicio (${formatCurrency(booking.total_amount)})` : 'Plazo de pago previo vencido' }}
                </button>
            </div>

            <div v-if="activeChatBookingId === booking.id" class="mt-4 space-y-3 rounded-2xl border border-blue-100 bg-blue-50/40 p-4">
                <div class="flex items-center justify-between">
                    <p class="text-xs font-bold uppercase tracking-wide text-blue-700">Chat directo con {{ booking.provider.name }}</p>
                    <p class="text-[11px] text-slate-500">Acuerden dudas, paquetes adicionales y día/hora de entrega</p>
                </div>

                <div v-if="isLoadingChat" class="py-6 text-center text-xs text-slate-500">Cargando conversación…</div>
                <div v-else class="max-h-64 space-y-2 overflow-y-auto rounded-xl bg-white p-3">
                    <p v-if="!chatMessages.length" class="py-4 text-center text-xs text-slate-400">
                        Aún no hay mensajes. Escríbele al proveedor para acordar la entrega (entre 1 semana antes y el día del evento) o cotizar extras.
                    </p>
                    <div
                        v-for="msg in chatMessages"
                        :key="msg.id"
                        class="flex flex-col rounded-xl px-3.5 py-2 text-sm"
                        :class="msg.sender_role === 'organizer' ? 'ml-auto max-w-[82%] bg-blue-600 text-white' : 'mr-auto max-w-[82%] bg-slate-100 text-slate-800'"
                    >
                        <div class="flex items-center justify-between gap-3 text-[10px] opacity-80">
                            <span class="font-bold">{{ msg.sender_role === 'organizer' ? 'Tú' : msg.sender_name }}</span>
                            <span>{{ msg.created_at }}</span>
                        </div>
                        <p class="mt-0.5 whitespace-pre-line">{{ msg.body }}</p>
                    </div>
                </div>

                <form v-if="canManage" class="flex gap-2" @submit.prevent="sendMessage(booking)">
                    <input
                        v-model="messageDraft"
                        type="text"
                        maxlength="2000"
                        placeholder="Escribe un mensaje al proveedor…"
                        class="min-h-10 flex-1 rounded-xl border border-slate-200 bg-white px-3.5 text-sm text-slate-900 outline-none focus:border-blue-400 focus:ring-4 focus:ring-blue-50"
                    >
                    <button
                        type="submit"
                        :disabled="isSendingMessage || !messageDraft.trim()"
                        class="inline-flex min-h-10 items-center gap-1.5 rounded-xl bg-blue-600 px-4 text-xs font-bold text-white hover:bg-blue-700 disabled:opacity-50"
                    >
                        Enviar
                    </button>
                </form>
            </div>
        </article>
    </div>
</template>
