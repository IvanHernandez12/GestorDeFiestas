<script setup>
/**
 * @empresa Bigbitbyte
 * @autor Carlos González Laines
 * @asistencia Claude (IA)
 * @creado 02/diciembre/2026
 * @modificado 05/diciembre/2026
 * @descripción Indicador de carga.
 */

import { computed } from 'vue';

const props = defineProps({
    size: {
        type: [Number, String],
        default: 16,
    },
    label: {
        type: String,
        default: 'Cargando',
    },
});

const dimension = computed(() => typeof props.size === 'number' ? `${props.size}px` : props.size);
</script>

<template>
    <svg
        :width="dimension"
        :height="dimension"
        viewBox="0 0 24 24"
        fill="none"
        class="animate-spin"
        role="status"
        :aria-label="label"
    >
        <circle cx="12" cy="12" r="8" stroke="currentColor" stroke-opacity=".25" stroke-width="2.4" />
        <path d="M20 12a8 8 0 0 0-8-8" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" />
    </svg>
</template>
