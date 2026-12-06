<script setup>
/**
 * @empresa Bigbitbyte
 * @autor Carlos González Laines
 * @asistencia Claude (IA)
 * @creado 05/diciembre/2026
 * @modificado 05/diciembre/2026
 * @descripción Beneficios por tipo de evento con una invitación de ejemplo para cada uno.
 */

import { computed, ref } from 'vue';
import AppIcon from './AppIcon.vue';

const props = defineProps({
    types: { type: Array, required: true },
});

const activeIndex = ref(0);
const active = computed(() => props.types[activeIndex.value]);
</script>

<template>
    <div>
        <div class="flex flex-wrap justify-center gap-2" role="group" aria-label="Tipos de evento">
            <button
                v-for="(type, index) in types"
                :key="type.name"
                type="button"
                class="min-h-11 rounded-full border px-5 text-sm font-semibold transition-colors"
                :class="activeIndex === index ? 'border-brand-600 bg-brand-600 text-white' : 'border-slate-200 bg-white text-ink-body hover:border-brand-200 hover:text-brand-700'"
                :aria-pressed="activeIndex === index"
                @click="activeIndex = index"
            >
                {{ type.name }}
            </button>
        </div>

        <div :key="active.name" class="animate-fade-up mt-10 grid items-center gap-10 md:grid-cols-[1fr_auto]" aria-live="polite">
            <div>
                <h3 class="text-xl font-bold text-ink-heading sm:text-2xl">{{ active.headline }}</h3>
                <ul class="mt-6 space-y-4">
                    <li v-for="point in active.points" :key="point" class="flex gap-3 text-base text-ink-body">
                        <span class="grid size-7 shrink-0 place-items-center rounded-full bg-emerald-50 text-emerald-700"><AppIcon name="check" :size="15" /></span>
                        {{ point }}
                    </li>
                </ul>
            </div>

            <figure class="mx-auto w-full max-w-xs">
                <div class="rounded-3xl border border-slate-200 bg-white p-6 text-center shadow-loom">
                    <p class="text-xs font-bold tracking-widest text-brand-600 uppercase">Estás invitado</p>
                    <p class="mt-3 text-xl font-bold text-ink-heading">{{ active.sample.title }}</p>
                    <p class="mt-3 flex items-center justify-center gap-1.5 text-sm text-ink-muted"><AppIcon name="map-pin" :size="15" /> {{ active.sample.place }}</p>
                    <p class="mt-1 flex items-center justify-center gap-1.5 text-sm text-ink-muted"><AppIcon name="chair" :size="15" /> {{ active.sample.table }}</p>
                    <span class="mx-auto mt-5 grid size-28 place-items-center rounded-2xl bg-slate-900 text-white" aria-hidden="true"><AppIcon name="qr-code" :size="76" /></span>
                </div>
                <figcaption class="mt-3 text-center text-xs text-ink-muted">Ejemplo ilustrativo con datos ficticios</figcaption>
            </figure>
        </div>
    </div>
</template>
