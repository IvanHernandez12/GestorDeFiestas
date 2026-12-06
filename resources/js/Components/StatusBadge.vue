<script setup>
/**
 * @empresa Bigbitbyte
 * @autor Carlos González Laines
 * @asistencia Claude (IA)
 * @creado 02/diciembre/2026
 * @modificado 05/diciembre/2026
 * @descripción Etiqueta visual de estados.
 */

import { computed } from 'vue';
import AppIcon from './AppIcon.vue';

const props = defineProps({
    status: {
        type: String,
        default: 'neutral',
    },
    label: {
        type: String,
        default: '',
    },
    showIcon: {
        type: Boolean,
        default: false,
    },
    pulse: {
        type: Boolean,
        default: false,
    },
});

const variants = {
    planning: { classes: 'border-blue-200 bg-blue-50 text-blue-700', dot: 'bg-blue-500', icon: 'clock', label: 'Planificando' },
    upcoming: { classes: 'border-amber-200 bg-amber-50 text-amber-700', dot: 'bg-amber-500', icon: 'calendar', label: 'Próximo' },
    today: { classes: 'border-rose-200 bg-rose-50 text-rose-700', dot: 'bg-rose-500', icon: 'sparkles', label: 'Hoy' },
    completed: { classes: 'border-slate-200 bg-slate-50 text-slate-600', dot: 'bg-slate-400', icon: 'check', label: 'Finalizado' },
    archived: { classes: 'border-slate-200 bg-slate-100 text-slate-600', dot: 'bg-slate-400', icon: 'archive', label: 'Archivado' },
    pending: { classes: 'border-amber-200 bg-amber-50 text-amber-700', dot: 'bg-amber-500', icon: 'clock', label: 'Pendiente' },
    confirmed: { classes: 'border-emerald-200 bg-emerald-50 text-emerald-700', dot: 'bg-emerald-500', icon: 'check', label: 'Confirmado' },
    rejected: { classes: 'border-rose-200 bg-rose-50 text-rose-700', dot: 'bg-rose-500', icon: 'x', label: 'Rechazado' },
    paid: { classes: 'border-emerald-200 bg-emerald-50 text-emerald-700', dot: 'bg-emerald-500', icon: 'credit-card', label: 'Pagado' },
    current: { classes: 'border-blue-200 bg-blue-50 text-blue-700', dot: 'bg-blue-500', icon: 'check', label: 'Actual' },
    premium: { classes: 'border-violet-200 bg-violet-50 text-violet-700', dot: 'bg-violet-500', icon: 'star', label: 'Más completo' },
    success: { classes: 'border-emerald-200 bg-emerald-50 text-emerald-700', dot: 'bg-emerald-500', icon: 'check', label: 'Correcto' },
    warning: { classes: 'border-amber-200 bg-amber-50 text-amber-700', dot: 'bg-amber-500', icon: 'alert-triangle', label: 'Atención' },
    danger: { classes: 'border-rose-200 bg-rose-50 text-rose-700', dot: 'bg-rose-500', icon: 'alert-triangle', label: 'Error' },
    info: { classes: 'border-sky-200 bg-sky-50 text-sky-700', dot: 'bg-sky-500', icon: 'info', label: 'Información' },
    neutral: { classes: 'border-slate-200 bg-slate-50 text-slate-600', dot: 'bg-slate-400', icon: 'info', label: 'Sin estado' },
};

const variant = computed(() => variants[props.status] ?? variants.neutral);
const shouldPulse = computed(() => props.pulse || props.status === 'today');
</script>

<template>
    <span
        class="inline-flex items-center gap-1.5 rounded-full border px-2.5 py-1 text-[11px] font-bold leading-none"
        :class="variant.classes"
        :title="label || variant.label"
    >
        <span class="relative flex size-2 shrink-0">
            <span
                v-if="shouldPulse"
                class="absolute inline-flex size-full animate-ping rounded-full opacity-60"
                :class="variant.dot"
            ></span>
            <span class="relative inline-flex size-2 rounded-full" :class="variant.dot"></span>
        </span>
        <AppIcon v-if="showIcon" :name="variant.icon" :size="12" :stroke-width="2" />
        {{ label || variant.label }}
    </span>
</template>
