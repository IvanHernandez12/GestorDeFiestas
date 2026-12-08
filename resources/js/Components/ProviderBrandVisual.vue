<script setup>
/**
 * @empresa Bigbitbyte
 * @autor Antigravity
 * @creado 08/diciembre/2026
 * @descripción Muestra la imagen general de marca del proveedor o el icono representativo de su servicio.
 */

import { computed, ref, watch } from 'vue';
import AppIcon from './AppIcon.vue';
import { providerVisual } from '../composables/providerVisuals';

const props = defineProps({
    provider: {
        type: Object,
        required: true,
    },
    categoryOverride: {
        type: String,
        default: '',
    },
    previewUrl: {
        type: String,
        default: '',
    },
    heightClass: {
        type: String,
        default: 'h-32',
    },
});

const imageFailed = ref(false);

const activeSrc = computed(() => {
    if (imageFailed.value) {
        return '';
    }

    return props.previewUrl || props.provider?.image_url || '';
});

watch(
    () => [props.previewUrl, props.provider?.image_url],
    () => {
        imageFailed.value = false;
    },
);

const displayCategory = computed(() => props.categoryOverride || props.provider?.category || 'Servicio');
const visual = computed(() => providerVisual(displayCategory.value, props.provider?.services ?? []));
</script>

<template>
    <div class="relative w-full overflow-hidden" :class="[heightClass, visual.surfaceClass]">
        <img
            v-if="activeSrc"
            :src="activeSrc"
            :alt="`Imagen de ${provider.name || 'proveedor'}`"
            class="h-full w-full object-cover transition duration-300 group-hover:scale-[1.03]"
            @error="imageFailed = true"
        >
        <div v-else class="flex h-full w-full items-center justify-center px-4">
            <div class="flex flex-col items-center gap-2 text-center">
                <span class="grid size-14 place-items-center rounded-2xl shadow-sm transition duration-300 group-hover:scale-105" :class="visual.badgeClass">
                    <AppIcon :name="visual.icon" :size="28" :stroke-width="1.8" />
                </span>
            </div>
        </div>

        <span
            class="absolute left-3 top-3 inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-[11px] font-bold shadow-xs backdrop-blur-xs"
            :class="activeSrc ? 'bg-white/90 text-slate-800 ring-1 ring-slate-200/70' : visual.pillClass"
        >
            <AppIcon :name="visual.icon" :size="12" :stroke-width="2" />
            {{ displayCategory }}
        </span>
    </div>
</template>
