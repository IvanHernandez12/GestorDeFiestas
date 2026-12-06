<script setup>
/**
 * @empresa Bigbitbyte
 * @autor Carlos González Laines
 * @asistencia Claude (IA)
 * @creado 05/diciembre/2026
 * @modificado 05/diciembre/2026
 * @descripción Recorrido por capturas reales del sistema (con datos de demostración) para la página de presentación.
 */

import { computed, nextTick, onBeforeUnmount, onMounted, ref, watch } from 'vue';
import AppIcon from './AppIcon.vue';

const screens = [
    {
        id: 'panel',
        label: 'Mis eventos',
        icon: 'calendar',
        title: 'Un panel con todos tus eventos',
        text: 'Cuántos eventos permite tu plan, cuántos invitados sumas y el presupuesto acumulado, de un vistazo.',
        alt: 'Panel de eventos con el plan activo, totales de eventos, invitados y presupuesto.',
    },
    {
        id: 'invitados',
        label: 'Invitados',
        icon: 'users',
        title: 'Confirmaciones al día',
        text: 'Agrega invitados por categoría, sigue quién confirmó, exporta la lista y comparte el QR de cada persona.',
        alt: 'Lista de invitados con categoría, estado de confirmación, silla asignada y acceso al QR.',
    },
    {
        id: 'salon',
        label: 'Salón',
        icon: 'layout-grid',
        title: 'El salón en un plano 2D',
        text: 'Mueve mesas y espacios sin que se encimen, sienta invitados en su silla o usa el asistente de acomodo.',
        alt: 'Plano 2D del salón con escenario, mesas por categoría y sillas ocupadas.',
    },
    {
        id: 'qr',
        label: 'QR',
        icon: 'qr-code',
        title: 'Un código QR para cada quien',
        text: 'Muestra el código del evento o el personal de cada invitado, listo para copiar o compartir como enlace.',
        alt: 'Pestaña QR con el código personal de un invitado y los botones para copiar código y enlace.',
    },
    {
        id: 'seguimiento',
        label: 'Seguimiento',
        icon: 'chart',
        title: 'Proveedores bajo control',
        text: 'Elige un paquete que quepa en tu presupuesto y consulta cada proveedor con su estado y contacto.',
        alt: 'Seguimiento de proveedores de banquete, salón, sonido, pista y repostería.',
    },
];

const activeIndex = ref(0);
const isAutoplayEnabled = ref(false);
const isHovered = ref(false);
const isFocused = ref(false);
const isVisible = ref(false);
const isZoomed = ref(false);
const rootElement = ref(null);
const closeButton = ref(null);
const zoomButton = ref(null);
const tabElements = [];
let visibilityObserver = null;
let previousBodyOverflow = '';

const activeScreen = computed(() => screens[activeIndex.value]);
const isAutoplayRunning = computed(() => isVisible.value && !isHovered.value && !isFocused.value && !isZoomed.value);

function imagePath(id) {
    return `/images/landing/${id}.webp`;
}

function selectScreen(index) {
    activeIndex.value = index;
    isAutoplayEnabled.value = false;
}

function showNextScreen() {
    activeIndex.value = (activeIndex.value + 1) % screens.length;
}

function moveWithKeyboard(event) {
    const last = screens.length - 1;
    const targets = {
        ArrowRight: activeIndex.value === last ? 0 : activeIndex.value + 1,
        ArrowLeft: activeIndex.value === 0 ? last : activeIndex.value - 1,
        Home: 0,
        End: last,
    };

    if (!(event.key in targets)) {
        return;
    }

    event.preventDefault();
    selectScreen(targets[event.key]);
    tabElements[targets[event.key]]?.focus();
}

function handleFocusOut(event) {
    isFocused.value = rootElement.value?.contains(event.relatedTarget) ?? false;
}

function handleKeydown(event) {
    if (!isZoomed.value) {
        return;
    }

    if (event.key === 'Escape') {
        isZoomed.value = false;
    }

    // El diálogo solo tiene el botón de cierre: el foco permanece en él.
    if (event.key === 'Tab') {
        event.preventDefault();
        closeButton.value?.focus();
    }
}

watch(isZoomed, async (isOpen) => {
    if (isOpen) {
        previousBodyOverflow = document.body.style.overflow;
        document.body.style.overflow = 'hidden';
        await nextTick();
        closeButton.value?.focus();

        return;
    }

    document.body.style.overflow = previousBodyOverflow;
    await nextTick();
    zoomButton.value?.focus();
});

onMounted(() => {
    isAutoplayEnabled.value = !window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    window.addEventListener('keydown', handleKeydown);
    visibilityObserver = new IntersectionObserver(([entry]) => {
        isVisible.value = entry.isIntersecting;
    }, { threshold: 0.35 });
    visibilityObserver.observe(rootElement.value);
});

onBeforeUnmount(() => {
    if (isZoomed.value) {
        document.body.style.overflow = previousBodyOverflow;
    }

    window.removeEventListener('keydown', handleKeydown);
    visibilityObserver?.disconnect();
});
</script>

<template>
    <div
        ref="rootElement"
        @mouseenter="isHovered = true"
        @mouseleave="isHovered = false"
        @focusin="isFocused = true"
        @focusout="handleFocusOut"
    >
        <div class="flex gap-2 overflow-x-auto pb-2 md:justify-center" role="tablist" aria-label="Pantallas del sistema" @keydown="moveWithKeyboard">
            <button
                v-for="(screen, index) in screens"
                :id="`showcase-tab-${screen.id}`"
                :key="screen.id"
                :ref="(element) => (tabElements[index] = element)"
                type="button"
                role="tab"
                aria-controls="showcase-panel"
                :aria-selected="index === activeIndex"
                :tabindex="index === activeIndex ? 0 : -1"
                class="relative inline-flex min-h-11 shrink-0 items-center gap-2 overflow-hidden rounded-xl border px-4 py-2.5 text-sm font-semibold transition-colors duration-200"
                :class="index === activeIndex ? 'border-blue-600 bg-blue-600 text-white shadow-pill' : 'border-slate-200 bg-white text-slate-600 hover:border-blue-200 hover:text-blue-700'"
                @click="selectScreen(index)"
            >
                <AppIcon :name="screen.icon" :size="16" />
                {{ screen.label }}
                <span
                    v-if="index === activeIndex && isAutoplayEnabled"
                    class="showcase-progress absolute inset-x-0 bottom-0 h-1 origin-left bg-white/70"
                    :style="{ animationPlayState: isAutoplayRunning ? 'running' : 'paused' }"
                    aria-hidden="true"
                    @animationend="showNextScreen"
                ></span>
            </button>
        </div>

        <div id="showcase-panel" role="tabpanel" :aria-labelledby="`showcase-tab-${activeScreen.id}`" class="mt-6">
            <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-loom-lg sm:rounded-3xl">
                <div class="flex items-center justify-between gap-3 border-b border-slate-200 bg-slate-50 px-4 py-2">
                    <div class="flex items-center gap-2" aria-hidden="true">
                        <span class="size-3 rounded-full bg-rose-400"></span>
                        <span class="size-3 rounded-full bg-amber-400"></span>
                        <span class="size-3 rounded-full bg-emerald-400"></span>
                    </div>
                    <span class="truncate text-xs font-semibold text-slate-500">Captura real con datos de demostración</span>
                    <button type="button" class="min-h-9 text-xs font-semibold text-blue-700 hover:underline" @click="isAutoplayEnabled = !isAutoplayEnabled">
                        {{ isAutoplayEnabled ? 'Pausar' : 'Reproducir' }}
                    </button>
                </div>
                <button ref="zoomButton" type="button" class="group relative block aspect-[8/5] w-full cursor-zoom-in bg-slate-50" :aria-label="`Ampliar captura: ${activeScreen.label}`" @click="isZoomed = true">
                    <img
                        v-for="(screen, index) in screens"
                        :key="screen.id"
                        :src="imagePath(screen.id)"
                        :alt="index === activeIndex ? screen.alt : ''"
                        :aria-hidden="index !== activeIndex"
                        width="1600"
                        height="1000"
                        loading="lazy"
                        decoding="async"
                        class="absolute inset-0 h-full w-full object-cover transition-[opacity,scale] duration-500 ease-out"
                        :class="index === activeIndex ? 'scale-100 opacity-100' : 'scale-[1.02] opacity-0'"
                    >
                    <span class="absolute right-3 bottom-3 inline-flex items-center gap-1.5 rounded-full bg-slate-900/85 px-3 py-1.5 text-xs font-semibold text-white opacity-0 transition-opacity group-hover:opacity-100 group-focus-visible:opacity-100">
                        <AppIcon name="search" :size="13" /> Ampliar
                    </span>
                </button>
            </div>

            <div :key="activeScreen.id" class="animate-fade-up mx-auto mt-6 max-w-2xl text-center">
                <h3 class="text-xl font-bold text-slate-950">{{ activeScreen.title }}</h3>
                <p class="mt-2 text-sm leading-6 text-slate-600 sm:text-base">{{ activeScreen.text }}</p>
            </div>
        </div>

        <Teleport to="body">
            <Transition name="dialog">
                <div v-if="isZoomed" class="fixed inset-0 z-[60] flex items-center justify-center bg-slate-950/85 p-4 backdrop-blur-sm" role="dialog" aria-modal="true" :aria-label="activeScreen.title" @click="isZoomed = false">
                    <button ref="closeButton" type="button" class="absolute top-4 right-4 grid size-11 place-items-center rounded-xl bg-white text-slate-900 shadow-lg hover:bg-slate-100" aria-label="Cerrar captura ampliada" @click="isZoomed = false">
                        <AppIcon name="x" :size="20" />
                    </button>
                    <img :src="imagePath(activeScreen.id)" :alt="activeScreen.alt" width="1600" height="1000" class="animate-pop-in h-auto max-h-[85dvh] w-auto max-w-full rounded-xl shadow-2xl">
                </div>
            </Transition>
        </Teleport>
    </div>
</template>
