<script setup>
/**
 * @empresa Bigbitbyte
 * @autor Carlos González Laines
 * @asistencia Claude (IA)
 * @creado 02/diciembre/2026
 * @modificado 05/diciembre/2026
 * @descripción Botón para regresar al inicio de la página.
 */

import { onBeforeUnmount, onMounted, ref } from 'vue';
import AppIcon from './AppIcon.vue';

const isVisible = ref(false);

function handleScroll() {
    isVisible.value = window.scrollY > 640;
}

function scrollToTop() {
    window.scrollTo({ top: 0, behavior: 'smooth' });
}

onMounted(() => {
    handleScroll();
    window.addEventListener('scroll', handleScroll, { passive: true });
});

onBeforeUnmount(() => {
    window.removeEventListener('scroll', handleScroll);
});
</script>

<template>
    <Transition name="pop">
        <button v-if="isVisible" type="button" class="fixed bottom-5 left-5 z-40 grid size-11 place-items-center rounded-full border border-slate-200 bg-white/95 text-slate-600 shadow-lg shadow-slate-950/10 backdrop-blur transition hover:-translate-y-1 hover:border-blue-200 hover:text-blue-700 focus:outline-none focus:ring-4 focus:ring-blue-100 sm:bottom-6 sm:left-6" aria-label="Volver arriba" title="Volver arriba" @click="scrollToTop">
            <AppIcon name="arrow-up-right" :size="18" class="-rotate-45" />
        </button>
    </Transition>
</template>
