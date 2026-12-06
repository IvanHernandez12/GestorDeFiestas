<script setup>
/**
 * @empresa Bigbitbyte
 * @autor Carlos González Laines
 * @asistencia Claude (IA)
 * @creado 02/diciembre/2026
 * @modificado 05/diciembre/2026
 * @descripción Muestra las notificaciones emergentes.
 */

import { onBeforeUnmount, onMounted } from 'vue';
import AppIcon from './AppIcon.vue';
import { dismissToast, toasts } from '../composables/useToast';

const variants = {
    success: {
        shell: 'border-emerald-200 bg-white',
        icon: 'bg-emerald-50 text-emerald-600',
        bar: 'bg-emerald-500',
        name: 'check',
    },
    error: {
        shell: 'border-rose-200 bg-white',
        icon: 'bg-rose-50 text-rose-600',
        bar: 'bg-rose-500',
        name: 'alert-triangle',
    },
    warning: {
        shell: 'border-amber-200 bg-white',
        icon: 'bg-amber-50 text-amber-600',
        bar: 'bg-amber-500',
        name: 'alert-triangle',
    },
    info: {
        shell: 'border-blue-200 bg-white',
        icon: 'bg-blue-50 text-blue-600',
        bar: 'bg-blue-500',
        name: 'info',
    },
};

// Un clic en cualquier parte de la página cierra los mensajes visibles.
function dismissAll() {
    toasts.map((toast) => toast.id).forEach(dismissToast);
}

onMounted(() => document.addEventListener('pointerdown', dismissAll, true));
onBeforeUnmount(() => document.removeEventListener('pointerdown', dismissAll, true));

function variant(type) {
    return variants[type] ?? variants.info;
}
</script>

<template>
    <div class="pointer-events-none fixed bottom-4 right-4 z-[100] flex w-[calc(100%-2rem)] max-w-sm flex-col gap-2 sm:bottom-6 sm:right-6" aria-live="polite" aria-atomic="false">
        <TransitionGroup name="toast" tag="div" class="flex flex-col gap-2">
            <div
                v-for="toast in toasts"
                :key="toast.id"
                class="pointer-events-auto overflow-hidden rounded-2xl border shadow-2xl shadow-slate-950/15"
                :class="variant(toast.type).shell"
                :role="toast.type === 'error' ? 'alert' : 'status'"
            >
                <div class="flex items-start gap-3 p-4">
                    <span class="grid size-9 shrink-0 place-items-center rounded-xl" :class="variant(toast.type).icon">
                        <AppIcon :name="variant(toast.type).name" :size="18" :stroke-width="2" />
                    </span>
                    <div class="min-w-0 flex-1 pt-0.5">
                        <p class="text-sm font-bold leading-5 text-slate-900">{{ toast.title }}</p>
                        <p v-if="toast.message" class="mt-0.5 text-xs leading-5 text-slate-500">{{ toast.message }}</p>
                    </div>
                    <button
                        type="button"
                        class="grid size-7 shrink-0 place-items-center rounded-lg text-slate-400 transition hover:bg-slate-100 hover:text-slate-700 focus:outline-none focus:ring-2 focus:ring-slate-300"
                        aria-label="Cerrar notificación"
                        @click="dismissToast(toast.id)"
                    >
                        <AppIcon name="x" :size="14" />
                    </button>
                </div>
                <div class="h-0.5 w-full origin-left toast-progress" :class="variant(toast.type).bar"></div>
            </div>
        </TransitionGroup>
    </div>
</template>
