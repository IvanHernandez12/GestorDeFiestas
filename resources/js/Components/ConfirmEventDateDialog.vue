<script setup>
/**
 * @empresa Bigbitbyte
 * @autor Carlos González Laines
 * @asistencia Claude (IA)
 * @creado 02/diciembre/2026
 * @modificado 05/diciembre/2026
 * @descripción Pide confirmar la fecha irreversible del evento y permite corregirla en un calendario.
 */

import { computed, nextTick, ref, watch } from 'vue';
import AppIcon from './AppIcon.vue';
import LoadingSpinner from './LoadingSpinner.vue';

const props = defineProps({
    open: { type: Boolean, default: false },
    modelValue: { type: String, default: '' },
    min: { type: String, required: true },
    max: { type: String, required: true },
    loading: { type: Boolean, default: false },
});
const emit = defineEmits(['update:modelValue', 'confirm', 'cancel']);

const weekDays = ['L', 'M', 'M', 'J', 'V', 'S', 'D'];
const visibleMonth = ref(new Date());
const cancelButton = ref(null);

function parseDate(value) {
    return new Date(`${value}T12:00:00`);
}

function dateKey(date) {
    return [date.getFullYear(), String(date.getMonth() + 1).padStart(2, '0'), String(date.getDate()).padStart(2, '0')].join('-');
}

const monthLabel = computed(() => new Intl.DateTimeFormat('es-MX', { month: 'long', year: 'numeric' }).format(visibleMonth.value));
const selectedLabel = computed(() => props.modelValue
    ? new Intl.DateTimeFormat('es-MX', { weekday: 'long', day: 'numeric', month: 'long', year: 'numeric' }).format(parseDate(props.modelValue))
    : '');
const isSelectedValid = computed(() => props.modelValue >= props.min && props.modelValue <= props.max);
const canGoBack = computed(() => dateKey(visibleMonth.value).slice(0, 7) > props.min.slice(0, 7));
const canGoForward = computed(() => dateKey(visibleMonth.value).slice(0, 7) < props.max.slice(0, 7));
const days = computed(() => {
    const year = visibleMonth.value.getFullYear();
    const month = visibleMonth.value.getMonth();
    const offset = (new Date(year, month, 1).getDay() + 6) % 7;
    const length = new Date(year, month + 1, 0).getDate();

    return [
        ...Array.from({ length: offset }, (_, index) => ({ key: `blank-${index}`, day: null })),
        ...Array.from({ length }, (_, index) => {
            const key = dateKey(new Date(year, month, index + 1, 12));

            return { key, day: index + 1, disabled: key < props.min || key > props.max };
        }),
    ];
});

function moveMonth(step) {
    visibleMonth.value = new Date(visibleMonth.value.getFullYear(), visibleMonth.value.getMonth() + step, 1, 12);
}

watch(() => props.open, (open) => {
    if (!open) {
        return;
    }

    const base = parseDate(props.modelValue || props.min);
    visibleMonth.value = new Date(base.getFullYear(), base.getMonth(), 1, 12);
    nextTick(() => cancelButton.value?.focus());
});
</script>

<template>
    <Teleport to="body">
        <Transition name="dialog">
            <div v-if="open" class="fixed inset-0 z-50 grid place-items-center overflow-y-auto bg-slate-950/60 p-4" @click.self="!loading && emit('cancel')" @keydown.esc="!loading && emit('cancel')">
                <div class="animate-pop-in w-full max-w-md rounded-3xl bg-white p-6 shadow-2xl" role="alertdialog" aria-modal="true" aria-labelledby="date-dialog-title" aria-describedby="date-dialog-warning">
                    <h2 id="date-dialog-title" class="text-xl font-bold text-slate-950">¿La fecha es correcta?</h2>
                    <p class="mt-2 text-base font-bold text-blue-700 first-letter:uppercase" aria-live="polite">{{ selectedLabel }}</p>
                    <p id="date-dialog-warning" class="mt-3 flex items-start gap-2 rounded-xl border border-amber-200 bg-amber-50 p-3 text-sm leading-6 text-amber-900">
                        <AppIcon name="alert-triangle" :size="17" class="mt-1 shrink-0" />
                        Una vez confirmada la fecha, el evento será irreversible: no podrás eliminarlo ni modificar su fecha.
                    </p>

                    <div class="mt-4 rounded-2xl border border-slate-200 p-3">
                        <div class="flex items-center justify-between">
                            <button type="button" class="grid size-11 place-items-center rounded-xl text-slate-600 hover:bg-slate-100 disabled:opacity-30" :disabled="!canGoBack" aria-label="Mes anterior" @click="moveMonth(-1)"><AppIcon name="arrow-left" :size="16" /></button>
                            <p class="text-sm font-bold text-slate-900 first-letter:uppercase">{{ monthLabel }}</p>
                            <button type="button" class="grid size-11 place-items-center rounded-xl text-slate-600 hover:bg-slate-100 disabled:opacity-30" :disabled="!canGoForward" aria-label="Mes siguiente" @click="moveMonth(1)"><AppIcon name="arrow-right" :size="16" /></button>
                        </div>
                        <div class="mt-1 grid grid-cols-7 gap-1 text-center">
                            <span v-for="(day, index) in weekDays" :key="index" class="py-1 text-xs font-bold text-slate-400" aria-hidden="true">{{ day }}</span>
                            <template v-for="cell in days" :key="cell.key">
                                <span v-if="cell.day === null"></span>
                                <button v-else type="button" class="h-10 rounded-lg text-sm font-semibold tabular-nums transition-colors disabled:cursor-not-allowed disabled:text-slate-300" :class="cell.key === modelValue ? 'bg-blue-600 text-white' : 'text-slate-700 enabled:hover:bg-blue-50'" :disabled="cell.disabled" :aria-pressed="cell.key === modelValue" :aria-label="cell.key" @click="emit('update:modelValue', cell.key)">{{ cell.day }}</button>
                            </template>
                        </div>
                    </div>

                    <div class="mt-5 flex flex-col-reverse gap-3 sm:flex-row sm:justify-end">
                        <button ref="cancelButton" type="button" class="min-h-12 rounded-xl border border-slate-200 px-5 text-sm font-bold text-slate-700 hover:bg-slate-50" :disabled="loading" @click="emit('cancel')">Seguir editando</button>
                        <button type="button" class="inline-flex min-h-12 items-center justify-center gap-2 rounded-xl bg-blue-600 px-5 text-sm font-bold text-white hover:bg-blue-700 disabled:cursor-not-allowed disabled:opacity-60" :disabled="loading || !isSelectedValid" @click="emit('confirm')">
                            <LoadingSpinner v-if="loading" :size="16" label="Creando evento" />
                            {{ loading ? 'Creando evento…' : 'Sí, confirmar fecha' }}
                        </button>
                    </div>
                </div>
            </div>
        </Transition>
    </Teleport>
</template>
