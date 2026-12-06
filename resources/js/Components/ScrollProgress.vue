<script setup>
/**
 * @empresa Bigbitbyte
 * @autor Carlos González Laines
 * @asistencia Claude (IA)
 * @creado 02/diciembre/2026
 * @modificado 05/diciembre/2026
 * @descripción Barra de avance del desplazamiento.
 */

import { onBeforeUnmount, onMounted, ref } from 'vue';
import { router } from '@inertiajs/vue3';

const scrollProgress = ref(0);
const isNavigating = ref(false);
const navigationProgress = ref(0);
let ticking = false;
let navigationTimer = null;
let finishTimer = null;

function updateScrollProgress() {
    const scrollable = document.documentElement.scrollHeight - window.innerHeight;
    scrollProgress.value = scrollable > 0 ? Math.min(100, Math.max(0, (window.scrollY / scrollable) * 100)) : 0;
    ticking = false;
}

function onScroll() {
    if (!ticking) {
        ticking = true;
        window.requestAnimationFrame(updateScrollProgress);
    }
}

function startNavigation() {
    window.clearInterval(navigationTimer);
    window.clearTimeout(finishTimer);
    isNavigating.value = true;
    navigationProgress.value = 8;
    navigationTimer = window.setInterval(() => {
        navigationProgress.value = Math.min(88, navigationProgress.value + Math.max(1, (88 - navigationProgress.value) * 0.12));
    }, 120);
}

function finishNavigation() {
    window.clearInterval(navigationTimer);
    navigationProgress.value = 100;
    finishTimer = window.setTimeout(() => {
        isNavigating.value = false;
        navigationProgress.value = 0;
    }, 260);
}

const removeNavigationStart = router.on('start', startNavigation);
const removeNavigationFinish = router.on('finish', finishNavigation);

onMounted(() => {
    updateScrollProgress();
    window.addEventListener('scroll', onScroll, { passive: true });
    window.addEventListener('resize', onScroll, { passive: true });
});

onBeforeUnmount(() => {
    window.removeEventListener('scroll', onScroll);
    window.removeEventListener('resize', onScroll);
    window.clearInterval(navigationTimer);
    window.clearTimeout(finishTimer);
    removeNavigationStart();
    removeNavigationFinish();
});
</script>

<template>
    <div class="pointer-events-none fixed inset-x-0 top-0 z-[120] h-0.5 bg-transparent" aria-hidden="true">
        <div class="h-full bg-gradient-to-r from-blue-500 via-sky-400 to-emerald-400 transition-[width] duration-150 ease-out" :style="{ width: `${scrollProgress}%` }"></div>
    </div>
    <Transition name="nav-progress">
        <div v-if="isNavigating" class="pointer-events-none fixed inset-x-0 top-0 z-[121] h-0.5" aria-hidden="true">
            <div class="h-full bg-gradient-to-r from-blue-500 via-indigo-400 to-emerald-400 shadow-[0_0_10px_rgba(59,130,246,0.65)] transition-[width] duration-150 ease-out" :style="{ width: `${navigationProgress}%` }"></div>
        </div>
    </Transition>
</template>
