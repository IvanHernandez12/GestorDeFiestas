<script setup>
/**
 * @empresa Bigbitbyte
 * @autor Ivan Hernandez Hinojosa
 * @creado 24/noviembre/2026
 * @modificado 05/diciembre/2026
 * @descripción Página de pago de prueba.
 */

import { computed, ref } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import AppIcon from '../../Components/AppIcon.vue';
import AuthenticatedLayout from '../../Layouts/AuthenticatedLayout.vue';
import LoadingSpinner from '../../Components/LoadingSpinner.vue';
import { notify } from '../../composables/useToast';

const props = defineProps({
    type: { type: String, required: true },
    id: { type: Number, required: true },
    token: { type: String, required: true },
    title: { type: String, required: true },
    referenceAmount: { type: Number, required: true },
    chargeAmount: { type: Number, required: true },
});

const isConfirming = ref(false);
const errorMessage = ref('');
const referenceSavings = computed(() => Math.max(0, Number(props.referenceAmount ?? 0) - Number(props.chargeAmount ?? 0)));

function formatCurrency(value) {
    return new Intl.NumberFormat('es-MX', {
        style: 'currency',
        currency: 'MXN',
        minimumFractionDigits: 2,
    }).format(Number(value ?? 0));
}

function confirmPayment() {
    if (isConfirming.value) {
        return;
    }

    isConfirming.value = true;
    errorMessage.value = '';

    router.post('/simulate-payment/confirm', { type: props.type, id: props.id, token: props.token }, {
        onError: (errors) => {
            errorMessage.value = Object.values(errors)[0] ?? 'No fue posible confirmar el pago simulado.';
            notify.error('No fue posible confirmar el pago', errorMessage.value);
        },
        onFinish: () => {
            isConfirming.value = false;
        },
    });
}
</script>

<template>
    <Head title="Confirmar pago de prueba" />

    <AuthenticatedLayout>
        <div class="animate-fade-in fixed inset-0 z-50 grid place-items-center bg-slate-950/70 p-5 backdrop-blur-sm" role="dialog" aria-modal="true" aria-labelledby="payment-title">
            <section class="animate-pop-in relative w-full max-w-xl overflow-hidden rounded-3xl border border-slate-200 bg-white p-6 shadow-2xl shadow-slate-950/25 sm:p-9">
                <div class="absolute inset-x-0 top-0 h-1 bg-gradient-to-r from-blue-500 via-violet-400 to-emerald-400"></div>
                <div class="mx-auto grid size-14 place-items-center rounded-2xl bg-blue-50 text-blue-700">
                    <AppIcon name="credit-card" :size="28" :stroke-width="1.7" />
                </div>
                <p class="mt-5 text-center text-xs font-bold uppercase tracking-[0.18em] text-blue-600">Modo simulación</p>
                <h1 id="payment-title" class="mt-2 text-center text-3xl font-bold text-slate-950">Confirma tu pago</h1>
                <p class="mt-2 text-center text-sm text-slate-600">{{ title }}</p>

                <ol class="mt-6 flex items-center justify-center gap-2 text-[11px] font-bold text-slate-400" aria-label="Pasos del pago">
                    <li class="inline-flex items-center gap-1.5 rounded-full bg-emerald-50 px-2.5 py-1 text-emerald-700"><AppIcon name="check" :size="11" /> Revisar</li>
                    <li class="h-px w-5 bg-slate-200"></li>
                    <li class="inline-flex items-center gap-1.5 rounded-full bg-blue-50 px-2.5 py-1 text-blue-700"><span class="size-1.5 animate-pulse rounded-full bg-blue-500"></span> Confirmar</li>
                    <li class="h-px w-5 bg-slate-200"></li>
                    <li class="inline-flex items-center gap-1.5 rounded-full bg-slate-50 px-2.5 py-1">Listo</li>
                </ol>

                <dl class="mt-6 space-y-4 rounded-2xl bg-slate-50 p-5">
                    <div class="flex items-center justify-between gap-4 text-sm">
                        <dt class="text-slate-600">Monto real de referencia</dt>
                        <dd class="font-semibold text-slate-900">{{ formatCurrency(referenceAmount) }}</dd>
                    </div>
                    <div class="flex items-center justify-between gap-4 border-t border-slate-200 pt-4 text-sm">
                        <dt class="font-semibold text-slate-800">Monto de prueba</dt>
                        <dd class="text-lg font-bold text-blue-700">{{ formatCurrency(chargeAmount) }}</dd>
                    </div>
                    <div v-if="referenceSavings > 0" class="flex items-center justify-between gap-4 rounded-xl bg-emerald-50 px-3 py-2 text-xs font-semibold text-emerald-700">
                        <dt class="inline-flex items-center gap-1.5"><AppIcon name="shield" :size="13" /> Ahorro simulado</dt>
                        <dd>{{ formatCurrency(referenceSavings) }}</dd>
                    </div>
                </dl>

                <div class="mt-4 grid gap-2 rounded-xl border border-slate-100 bg-white p-3 text-[11px] font-medium text-slate-500 sm:grid-cols-2">
                    <span class="inline-flex items-center gap-1.5"><AppIcon name="lock" :size="12" class="text-emerald-600" /> Sin cargo real</span>
                    <span class="inline-flex items-center gap-1.5"><AppIcon name="shield" :size="12" class="text-blue-600" /> Confirmación segura</span>
                </div>
                <p class="mt-3 text-center text-xs leading-5 text-slate-500">La confirmación es de prueba. Se guardará el estado del pago sin procesar un cargo real.</p>
                <div v-if="errorMessage" class="animate-pop-in mt-4 flex items-start gap-2.5 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800" role="alert">
                    <AppIcon name="alert-triangle" :size="17" class="mt-0.5 shrink-0" />
                    {{ errorMessage }}
                </div>

                <div class="mt-7 flex flex-col-reverse gap-3 sm:flex-row">
                    <Link href="/events" class="inline-flex flex-1 items-center justify-center rounded-xl border border-slate-200 px-4 py-3 text-sm font-semibold text-slate-600 transition-all duration-200 hover:bg-slate-50 active:scale-[.98]">Cancelar</Link>
                    <button type="button" class="btn-sheen inline-flex flex-1 items-center justify-center gap-2 rounded-xl bg-blue-600 px-4 py-3 text-sm font-bold text-white shadow-md shadow-blue-500/15 transition-all duration-200 hover:-translate-y-0.5 hover:bg-blue-700 hover:shadow-lg active:translate-y-0 active:scale-[.98] disabled:cursor-wait disabled:opacity-60 disabled:hover:translate-y-0" :disabled="isConfirming" @click="confirmPayment">
                        <LoadingSpinner v-if="isConfirming" :size="15" label="Confirmando pago" />
                        <AppIcon v-else name="shield" :size="16" />
                        {{ isConfirming ? 'Confirmando…' : 'Confirmar pago de prueba' }}
                    </button>
                </div>
            </section>
        </div>
    </AuthenticatedLayout>
</template>
