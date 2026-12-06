<script setup>
/**
 * @empresa Bigbitbyte
 * @autor Ivan Hernandez Hinojosa
 * @asistencia Claude (IA)
 * @creado 24/noviembre/2026
 * @modificado 05/diciembre/2026
 * @descripción Compara y contrata los planes por evento.
 */

import { computed, ref } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import AppIcon from '../../Components/AppIcon.vue';
import AuthenticatedLayout from '../../Layouts/AuthenticatedLayout.vue';
import LoadingSpinner from '../../Components/LoadingSpinner.vue';
import StatusBadge from '../../Components/StatusBadge.vue';
import { notify } from '../../composables/useToast';
import { moduleLabels } from '../../composables/planModules';

const props = defineProps({
    plans: { type: Array, required: true },
    currentPlanId: { type: Number, default: null },
    activeEvent: { type: Object, default: null },
});

const isSubmitting = ref(false);
const submittingPlanId = ref(null);
const errorMessage = ref('');
const comparisonRows = [
    { key: 'max_guests', label: 'Invitados por evento' },
    { key: 'max_events', label: 'Eventos a la vez' },
];
const currentPlan = computed(() => props.plans.find((plan) => plan.id === props.currentPlanId) ?? null);

function formatCurrency(value) {
    return new Intl.NumberFormat('es-MX', {
        style: 'currency',
        currency: 'MXN',
        maximumFractionDigits: 0,
    }).format(Number(value ?? 0));
}

function subscribe(plan) {
    if (isSubmitting.value || !plan.can_upgrade) {
        return;
    }

    isSubmitting.value = true;
    submittingPlanId.value = plan.id;
    errorMessage.value = '';

    router.post('/plans/' + plan.id + '/subscribe', {}, {
        onError: (errors) => {
            errorMessage.value = errors.subscribe ?? 'No fue posible iniciar la ampliación.';
            notify.error('No fue posible ampliar el plan', errorMessage.value);
        },
        onFinish: () => {
            isSubmitting.value = false;
            submittingPlanId.value = null;
        },
    });
}
</script>

<template>
    <Head title="Planes" />

    <AuthenticatedLayout>
        <div class="mx-auto max-w-6xl space-y-8">
            <header class="relative max-w-2xl overflow-hidden rounded-3xl border border-blue-100 bg-gradient-to-br from-white via-blue-50/40 to-violet-50/50 p-6 shadow-sm sm:p-8">
                <AppIcon name="sparkles" :size="120" :stroke-width="1" class="pointer-events-none absolute -right-4 -top-7 text-blue-200/60" />
                <p class="relative text-xs font-bold uppercase tracking-[0.18em] text-blue-600">Planes</p>
                <h1 class="relative mt-2 text-3xl font-bold tracking-tight text-slate-950">Un plan para todos tus eventos</h1>
                <p class="relative mt-2 max-w-xl text-sm leading-6 text-slate-600">Cada plan cubre varios eventos a la vez y fija cuántos invitados admite cada uno. Al ampliar pagas solo la diferencia, se actualizan tus eventos en curso y conservas tus datos. La cobertura dura mientras esté en curso el evento desde el que se pagó.</p>
                <p v-if="activeEvent" class="relative mt-3 text-sm text-slate-700">Evento en curso: <Link :href="`/events/${activeEvent.id}`" class="font-bold text-blue-700 hover:underline">{{ activeEvent.name }}</Link> · {{ activeEvent.phase_label }}</p>
                <p v-else class="relative mt-3 text-sm text-slate-700">Crea un evento para poder ampliar su plan. <Link href="/events/create" class="font-bold text-blue-700 hover:underline">Crear evento</Link></p>
                <div v-if="currentPlan" class="relative mt-4 inline-flex items-center gap-2 rounded-full border border-emerald-200 bg-emerald-50 px-3 py-1.5 text-xs font-bold text-emerald-700">
                    <AppIcon name="check" :size="13" />
                    {{ activeEvent ? 'Plan de tu evento' : 'Plan inicial' }}: {{ currentPlan.name }}
                </div>
            </header>

            <div v-if="errorMessage" class="animate-pop-in flex items-start gap-3 rounded-2xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800" role="alert">
                <AppIcon name="alert-triangle" :size="18" class="mt-0.5 shrink-0" />
                {{ errorMessage }}
            </div>

            <div v-if="plans.length" class="stagger-cards grid gap-5 md:grid-cols-2 xl:grid-cols-4">
                <article
                    v-for="plan in plans"
                    :key="plan.id"
                    class="group relative flex flex-col overflow-hidden rounded-3xl border bg-white p-6 shadow-sm transition-all duration-300 hover:-translate-y-1 hover:shadow-xl hover:shadow-blue-950/5"
                    :class="plan.id === currentPlanId ? 'border-blue-400 ring-4 ring-blue-50' : (plan.slug === 'advanced' ? 'border-violet-300 ring-4 ring-violet-50' : 'border-slate-200')"
                >
                    <div class="absolute inset-x-0 top-0 h-1 bg-gradient-to-r from-blue-500 via-violet-400 to-emerald-400 opacity-0 transition-opacity duration-300 group-hover:opacity-100"></div>
                    <div class="flex flex-wrap items-start justify-between gap-3">
                        <div>
                            <h2 class="flex items-center gap-2 text-xl font-bold text-slate-950">
                                <AppIcon :name="plan.is_free ? 'star' : (plan.slug === 'advanced' ? 'sparkles' : 'ticket')" :size="19" :class="plan.slug === 'advanced' ? 'text-violet-500' : 'text-blue-500'" />
                                {{ plan.name }}
                            </h2>
                            <p class="mt-3 text-3xl font-bold tracking-tight text-slate-950">{{ formatCurrency(plan.price) }}</p>
                            <p class="mt-1 text-xs text-slate-500">{{ plan.is_free ? 'Sin costo' : 'MXN · pago simulado' }}</p>
                        </div>
                        <StatusBadge v-if="plan.id === currentPlanId" status="current" show-icon />
                        <StatusBadge v-else-if="plan.slug === 'advanced'" status="premium" show-icon />
                    </div>

                    <ul class="mt-7 flex-1 space-y-3 text-sm text-slate-600">
                        <li v-for="feature in plan.features" :key="feature" class="flex gap-2.5">
                            <span class="mt-0.5 text-emerald-600" aria-hidden="true">
                                <AppIcon name="check" :size="15" :stroke-width="2.2" />
                            </span>
                            <span>{{ feature }}</span>
                        </li>
                    </ul>

                    <button
                        v-if="!plan.is_free"
                        type="button"
                        class="btn-sheen mt-8 inline-flex w-full items-center justify-center gap-2 rounded-xl bg-blue-600 px-4 py-3 text-sm font-bold text-white shadow-md shadow-blue-500/15 transition-all duration-200 hover:-translate-y-0.5 hover:bg-blue-700 hover:shadow-lg active:translate-y-0 active:scale-[.98] disabled:cursor-not-allowed disabled:opacity-60 disabled:hover:translate-y-0"
                        :disabled="isSubmitting || !plan.can_upgrade"
                        @click="subscribe(plan)"
                    >
                        <LoadingSpinner v-if="submittingPlanId === plan.id" :size="15" label="Abriendo pago" />
                        <AppIcon v-else :name="plan.id === currentPlanId ? 'check' : 'credit-card'" :size="16" />
                        {{ plan.id === currentPlanId ? 'Plan actual' : submittingPlanId === plan.id ? 'Abriendo pago…' : plan.can_upgrade ? `Ampliar por ${formatCurrency(plan.amount_due)}` : 'No disponible' }}
                    </button>
                    <div v-else class="mt-8 inline-flex items-center justify-center gap-2 rounded-xl bg-slate-100 px-4 py-3 text-center text-sm font-semibold text-slate-600">
                        <AppIcon :name="plan.id === currentPlanId ? 'check' : 'calendar'" :size="15" />
                        {{ plan.id === currentPlanId ? 'Plan actual' : 'Disponible para comenzar' }}
                    </div>
                </article>
            </div>
            <section v-if="plans.length" class="overflow-hidden rounded-3xl border border-slate-200 bg-white shadow-sm">
                <div class="border-b border-slate-100 px-5 py-4 sm:px-6">
                    <h2 class="text-lg font-bold text-slate-950">Comparación rápida</h2>
                    <p class="mt-1 text-sm text-slate-500">Consulta qué incluye cada plan antes de ampliar.</p>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full min-w-[620px] text-left text-sm">
                        <thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-500">
                            <tr>
                                <th class="px-5 py-3 font-semibold sm:px-6">Característica</th>
                                <th v-for="plan in plans" :key="plan.id" class="px-5 py-3 text-center font-semibold sm:px-6">
                                    {{ plan.name }}
                                    <span v-if="plan.id === currentPlanId" class="ml-1 rounded-full bg-emerald-100 px-1.5 py-0.5 text-[10px] text-emerald-700">Actual</span>
                                </th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            <tr v-for="row in comparisonRows" :key="row.key" class="transition hover:bg-slate-50/70">
                                <th scope="row" class="px-5 py-3 font-medium text-slate-700 sm:px-6">{{ row.label }}</th>
                                <td v-for="plan in plans" :key="plan.id" class="px-5 py-3 text-center font-semibold text-slate-900 sm:px-6">{{ plan[row.key] }}</td>
                            </tr>
                            <tr v-for="(label, module) in moduleLabels" :key="module" class="transition hover:bg-slate-50/70">
                                <th scope="row" class="px-5 py-3 font-medium text-slate-700 sm:px-6">{{ label }}</th>
                                <td v-for="plan in plans" :key="plan.id" class="px-5 py-3 text-center sm:px-6">
                                    <span v-if="plan.modules.includes(module)" class="inline-grid size-6 place-items-center rounded-full bg-emerald-50 text-emerald-600"><AppIcon name="check" :size="13" :stroke-width="2.5" /><span class="sr-only">Incluido</span></span>
                                    <span v-else class="text-slate-400">—<span class="sr-only">No incluido</span></span>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </section>

            <div v-if="!plans.length" class="flex items-start gap-3 rounded-2xl border border-amber-200 bg-amber-50 p-5 text-sm text-amber-900" role="alert">
                <AppIcon name="alert-triangle" :size="18" class="mt-0.5 shrink-0" />
                Los planes todavía no están cargados. Reinicia la aplicación para ejecutar el seeder de planes.
            </div>
        </div>
    </AuthenticatedLayout>
</template>
