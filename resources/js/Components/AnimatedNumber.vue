<script setup>
/**
 * @empresa Bigbitbyte
 * @autor Carlos González Laines
 * @asistencia Claude (IA)
 * @creado 02/diciembre/2026
 * @modificado 05/diciembre/2026
 * @descripción Anima el cambio de un valor numérico.
 */

import { computed, onBeforeUnmount, onMounted, ref, watch } from 'vue';

const props = defineProps({
    value: {
        type: Number,
        default: 0,
    },
    duration: {
        type: Number,
        default: 1400,
    },
    decimals: {
        type: Number,
        default: 0,
    },
    prefix: {
        type: String,
        default: '',
    },
    suffix: {
        type: String,
        default: '',
    },
});

const displayValue = ref(0);
let animationFrame = null;

const formattedValue = computed(() => new Intl.NumberFormat('es-MX', {
    minimumFractionDigits: props.decimals,
    maximumFractionDigits: props.decimals,
}).format(displayValue.value));

function stopAnimation() {
    if (animationFrame !== null) {
        window.cancelAnimationFrame(animationFrame);
        animationFrame = null;
    }
}

function animateTo(target) {
    stopAnimation();

    if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
        displayValue.value = target;

        return;
    }

    const from = Number(displayValue.value) || 0;
    const startedAt = window.performance.now();

    function tick(now) {
        const elapsed = Math.min(1, (now - startedAt) / props.duration);
        const eased = 1 - Math.pow(1 - elapsed, 3);
        displayValue.value = from + (target - from) * eased;

        if (elapsed < 1) {
            animationFrame = window.requestAnimationFrame(tick);

            return;
        }

        displayValue.value = target;
        animationFrame = null;
    }

    animationFrame = window.requestAnimationFrame(tick);
}

watch(() => props.value, (value) => animateTo(Number(value) || 0));

onMounted(() => animateTo(Number(props.value) || 0));

onBeforeUnmount(stopAnimation);
</script>

<template>
    <span>{{ prefix }}{{ formattedValue }}{{ suffix }}</span>
</template>
