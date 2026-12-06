<script setup>
/**
 * @empresa Bigbitbyte
 * @autor Carlos González Laines
 * @asistencia Claude (IA)
 * @creado 05/diciembre/2026
 * @modificado 05/diciembre/2026
 * @descripción Resumen y enlaces de una lista paginada por el servidor.
 */

import { Link } from '@inertiajs/vue3';

defineProps({
    page: { type: Object, required: true },
    label: { type: String, required: true },
});

const linkClass = 'inline-flex min-h-11 items-center rounded-xl border border-slate-200 px-4 font-bold text-slate-700 hover:border-blue-300 hover:text-blue-700';
</script>

<template>
    <nav v-if="page.total" class="flex flex-wrap items-center justify-between gap-3 border-t border-slate-100 p-4 text-sm" :aria-label="label">
        <span class="text-slate-500">{{ page.from }}–{{ page.to }} de {{ page.total }} · página {{ page.current_page }} de {{ page.last_page }}</span>
        <div v-if="page.last_page > 1" class="flex gap-2">
            <Link v-if="page.prev_page_url" :href="page.prev_page_url" preserve-scroll preserve-state :class="linkClass">Anterior</Link>
            <Link v-if="page.next_page_url" :href="page.next_page_url" preserve-scroll preserve-state :class="linkClass">Siguiente</Link>
        </div>
    </nav>
</template>
