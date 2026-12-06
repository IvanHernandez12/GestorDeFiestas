<script setup>
/**
 * @empresa Bigbitbyte
 * @autor Carlos González Laines
 * @asistencia Claude (IA)
 * @creado 05/diciembre/2026
 * @modificado 05/diciembre/2026
 * @descripción Recomienda un plan según las necesidades y compara todos los planes.
 */

import { computed, ref } from 'vue';
import AppIcon from './AppIcon.vue';
import { moduleLabels } from '../composables/planModules';

const props = defineProps({
    plans: { type: Array, required: true },
});

const optionalModules = ['layout', 'budget', 'reports', 'photos'];

const guestCount = ref(40);
const eventCount = ref(1);
const needs = ref([]);

const recommended = computed(() => [...props.plans]
    .sort((first, second) => first.price - second.price)
    .find((plan) => plan.max_guests >= (Number(guestCount.value) || 1)
        && plan.max_events >= (Number(eventCount.value) || 1)
        && needs.value.every((module) => plan.modules.includes(module))));

const formatPrice = (price) => `$${new Intl.NumberFormat('es-MX').format(price)} MXN`;
const inputClass = 'mt-1.5 min-h-11 w-full rounded-xl border border-slate-200 bg-white px-3 text-base font-normal text-ink-heading outline-none focus:border-brand-500 focus:ring-4 focus:ring-brand-100';
</script>

<template>
    <div class="space-y-10">
        <div class="grid gap-6 rounded-3xl border border-slate-200 bg-surface-canvas p-6 sm:p-8 lg:grid-cols-[1.4fr_1fr]">
            <fieldset class="space-y-5">
                <legend class="text-xl font-bold text-ink-heading">¿Qué plan te conviene?</legend>
                <div class="grid gap-4 pt-4 sm:grid-cols-2">
                    <label class="text-sm font-semibold text-ink-heading">Invitados por evento
                        <input v-model.number="guestCount" type="number" min="1" max="2000" inputmode="numeric" :class="inputClass">
                    </label>
                    <label class="text-sm font-semibold text-ink-heading">Eventos al mismo tiempo
                        <input v-model.number="eventCount" type="number" min="1" max="50" inputmode="numeric" :class="inputClass">
                    </label>
                </div>
                <div class="flex flex-wrap gap-2">
                    <label v-for="module in optionalModules" :key="module" class="inline-flex min-h-11 cursor-pointer items-center gap-2 rounded-xl border border-slate-200 bg-white px-3 text-sm font-medium text-ink-body">
                        <input v-model="needs" type="checkbox" :value="module" class="size-4 rounded border-slate-300 text-brand-600">
                        {{ moduleLabels[module] }}
                    </label>
                </div>
            </fieldset>

            <div class="flex flex-col justify-center rounded-2xl border border-brand-100 bg-white p-6 text-center" role="status">
                <template v-if="recommended">
                    <p class="text-xs font-bold tracking-wider text-ink-muted uppercase">Te recomendamos</p>
                    <p class="mt-2 text-2xl font-bold text-brand-600">Plan {{ recommended.name }}</p>
                    <p class="mt-1 text-sm text-ink-body">{{ formatPrice(recommended.price) }} · hasta {{ recommended.max_guests }} invitados y {{ recommended.max_events }} {{ recommended.max_events === 1 ? 'evento' : 'eventos' }} a la vez</p>
                </template>
                <p v-else class="text-sm font-semibold text-ink-heading">Ningún plan cubre esa combinación. Escríbenos desde el formulario de contacto.</p>
            </div>
        </div>

        <div>
            <p class="mb-2 text-center text-xs text-ink-muted sm:hidden">Desliza la tabla para ver todos los planes.</p>
            <div class="overflow-x-auto rounded-3xl border border-slate-200 bg-white" tabindex="0" role="region" aria-label="Tabla comparativa de planes">
                <table class="w-full min-w-140 text-sm">
                    <caption class="sr-only">Comparación de planes</caption>
                    <thead>
                        <tr class="border-b border-slate-200">
                            <th scope="col" class="sticky left-0 bg-white px-4 py-4 text-left font-bold text-ink-heading">Comparar</th>
                            <th v-for="plan in plans" :key="plan.slug" scope="col" class="px-4 py-4 text-center font-bold" :class="recommended?.slug === plan.slug ? 'bg-brand-50 text-brand-700' : 'text-ink-heading'">{{ plan.name }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <tr v-for="row in [{ key: 'price', label: 'Precio' }, { key: 'max_guests', label: 'Invitados por evento' }, { key: 'max_events', label: 'Eventos a la vez' }]" :key="row.key">
                            <th scope="row" class="sticky left-0 w-40 bg-white px-4 py-3 text-left font-medium text-ink-body sm:w-auto">{{ row.label }}</th>
                            <td v-for="plan in plans" :key="plan.slug" class="px-4 py-3 text-center font-semibold text-ink-heading" :class="{ 'bg-brand-50': recommended?.slug === plan.slug }">{{ row.key === 'price' ? formatPrice(plan.price) : plan[row.key] }}</td>
                        </tr>
                        <tr v-for="(label, module) in moduleLabels" :key="module">
                            <th scope="row" class="sticky left-0 w-40 bg-white px-4 py-3 text-left font-medium text-ink-body sm:w-auto">{{ label }}</th>
                            <td v-for="plan in plans" :key="plan.slug" class="px-4 py-3 text-center" :class="{ 'bg-brand-50': recommended?.slug === plan.slug }">
                                <span v-if="plan.modules.includes(module)" class="inline-grid place-items-center text-emerald-600"><AppIcon name="check" :size="18" /><span class="sr-only">Incluido</span></span>
                                <span v-else class="text-slate-400">—<span class="sr-only">No incluido</span></span>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</template>
