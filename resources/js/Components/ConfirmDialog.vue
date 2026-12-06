<script setup>
/**
 * @empresa Bigbitbyte
 * @autor Carlos González Laines
 * @asistencia Claude (IA)
 * @creado 02/diciembre/2026
 * @modificado 05/diciembre/2026
 * @descripción Diálogo de confirmación de acciones.
 */

import { nextTick, onBeforeUnmount, ref, watch } from 'vue';
import AppIcon from './AppIcon.vue';
import LoadingSpinner from './LoadingSpinner.vue';

const props = defineProps({
    open: {
        type: Boolean,
        default: false,
    },
    title: {
        type: String,
        default: 'Confirmar acción',
    },
    message: {
        type: String,
        default: '',
    },
    confirmLabel: {
        type: String,
        default: 'Eliminar',
    },
    cancelLabel: {
        type: String,
        default: 'Cancelar',
    },
    loading: {
        type: Boolean,
        default: false,
    },
});

const emit = defineEmits(['confirm', 'cancel']);
const cancelButton = ref(null);
const dialogRef = ref(null);
const focusableSelector = 'button:not([disabled]), [href], input:not([disabled]), select:not([disabled]), textarea:not([disabled]), [tabindex]:not([tabindex="-1"])';
let previousBodyOverflow = '';

function handleEscape(event) {
    if (event.key === 'Escape' && props.open && !props.loading) {
        emit('cancel');
    }
}

function handleKeydown(event) {
    if (event.key === 'Escape') {
        handleEscape(event);

        return;
    }

    if (event.key !== 'Tab' || !props.open || !dialogRef.value) {
        return;
    }

    const focusableElements = [...dialogRef.value.querySelectorAll(focusableSelector)];

    if (!focusableElements.length) {
        return;
    }

    const firstElement = focusableElements[0];
    const lastElement = focusableElements[focusableElements.length - 1];

    if (event.shiftKey && document.activeElement === firstElement) {
        event.preventDefault();
        lastElement.focus();
    } else if (!event.shiftKey && document.activeElement === lastElement) {
        event.preventDefault();
        firstElement.focus();
    }
}

watch(() => props.open, async (isOpen) => {
    if (isOpen) {
        previousBodyOverflow = document.body.style.overflow;
        document.body.style.overflow = 'hidden';
        document.addEventListener('keydown', handleKeydown);
        await nextTick();
        cancelButton.value?.focus();

        return;
    }

    document.body.style.overflow = previousBodyOverflow;
    document.removeEventListener('keydown', handleKeydown);
});

onBeforeUnmount(() => {
    document.body.style.overflow = previousBodyOverflow;
    document.removeEventListener('keydown', handleKeydown);
});
</script>

<template>
    <Teleport to="body">
        <Transition name="dialog">
            <div
                v-if="open"
                class="fixed inset-0 z-[90] flex items-center justify-center bg-slate-950/55 p-4 backdrop-blur-sm"
                role="presentation"
                @click.self="!loading && emit('cancel')"
            >
                <div ref="dialogRef" class="w-full max-w-md rounded-3xl border border-slate-200 bg-white p-6 shadow-2xl shadow-slate-950/20 sm:p-7" role="alertdialog" aria-modal="true" aria-labelledby="confirm-dialog-title" aria-describedby="confirm-dialog-message">
                    <div class="flex items-start gap-4">
                        <span class="grid size-11 shrink-0 place-items-center rounded-2xl bg-rose-50 text-rose-600">
                            <AppIcon name="alert-triangle" :size="21" />
                        </span>
                        <div class="min-w-0 flex-1">
                            <h2 id="confirm-dialog-title" class="text-lg font-bold text-slate-950">{{ title }}</h2>
                            <p v-if="message" id="confirm-dialog-message" class="mt-1.5 text-sm leading-6 text-slate-500">{{ message }}</p>
                        </div>
                    </div>
                    <div class="mt-6 flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
                        <button
                            ref="cancelButton"
                            type="button"
                            class="inline-flex items-center justify-center rounded-xl border border-slate-200 px-4 py-2.5 text-sm font-semibold text-slate-700 transition hover:bg-slate-50 focus:outline-none focus:ring-4 focus:ring-slate-100 disabled:cursor-not-allowed disabled:opacity-60"
                            :disabled="loading"
                            @click="emit('cancel')"
                        >
                            {{ cancelLabel }}
                        </button>
                        <button
                            type="button"
                            class="inline-flex items-center justify-center gap-2 rounded-xl bg-rose-600 px-4 py-2.5 text-sm font-bold text-white shadow-sm shadow-rose-200 transition hover:bg-rose-700 focus:outline-none focus:ring-4 focus:ring-rose-100 disabled:cursor-not-allowed disabled:bg-rose-300"
                            :disabled="loading"
                            @click="emit('confirm')"
                        >
                            <LoadingSpinner v-if="loading" :size="15" label="" class="text-white" />
                            {{ loading ? 'Eliminando…' : confirmLabel }}
                        </button>
                    </div>
                </div>
            </div>
        </Transition>
    </Teleport>
</template>
