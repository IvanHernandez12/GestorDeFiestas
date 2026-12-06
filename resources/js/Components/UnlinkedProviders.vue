<script setup>
/**
 * @empresa Bigbitbyte
 * @autor Carlos González Laines
 * @asistencia Claude (IA)
 * @creado 05/diciembre/2026
 * @modificado 05/diciembre/2026
 * @descripción Proveedores del catálogo sin cuenta, con búsqueda, filtro por categoría y páginas.
 */

import { computed, ref, watch } from 'vue';
import { searchable } from '../composables/text';

const props = defineProps({
    providers: { type: Array, required: true },
});

const emit = defineEmits(['edit', 'create-account']);

const PAGE_SIZE = 8;
const search = ref('');
const category = ref('');
const page = ref(1);
const categories = computed(() => [...new Set(props.providers.map((provider) => provider.category))].sort((first, second) => first.localeCompare(second, 'es')));
const matches = computed(() => props.providers.filter((provider) => (!category.value || provider.category === category.value)
    && searchable(provider.name).includes(searchable(search.value))));
const pageCount = computed(() => Math.max(1, Math.ceil(matches.value.length / PAGE_SIZE)));
const visible = computed(() => matches.value.slice((page.value - 1) * PAGE_SIZE, page.value * PAGE_SIZE));

watch([search, category], () => (page.value = 1));
watch(pageCount, (count) => (page.value = Math.min(page.value, count)));

const controlClass = 'min-h-11 rounded-xl border border-slate-200 px-3 text-sm outline-none focus:border-blue-400 focus:ring-4 focus:ring-blue-50';
</script>

<template>
    <section class="rounded-3xl border border-slate-200 bg-white shadow-sm" aria-label="Proveedores del catálogo sin cuenta">
        <div class="flex flex-wrap gap-3 border-b border-slate-100 p-4">
            <input v-model="search" type="search" placeholder="Buscar proveedor…" aria-label="Buscar proveedor" class="min-w-56 flex-1 bg-slate-50" :class="controlClass">
            <select v-model="category" aria-label="Filtrar por categoría" class="bg-white font-semibold text-slate-700" :class="controlClass">
                <option value="">Todas las categorías</option>
                <option v-for="name in categories" :key="name" :value="name">{{ name }}</option>
            </select>
        </div>
        <ul class="grid gap-3 p-4 md:grid-cols-2">
            <li v-for="provider in visible" :key="provider.id" class="flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-slate-100 px-4 py-3">
                <div class="min-w-0">
                    <p class="truncate text-sm font-semibold text-slate-900">{{ provider.name }}</p>
                    <p class="text-xs text-slate-500">{{ provider.category }} · {{ provider.is_active ? 'Publicado' : 'Oculto' }}</p>
                </div>
                <div class="flex gap-2">
                    <button type="button" class="min-h-11 rounded-xl border border-slate-200 px-3 text-xs font-bold text-slate-700 hover:border-blue-300" @click="emit('edit', provider)">Editar ficha</button>
                    <button type="button" class="min-h-11 rounded-xl bg-slate-900 px-3 text-xs font-bold text-white hover:bg-slate-700" @click="emit('create-account', provider)">Crear cuenta</button>
                </div>
            </li>
        </ul>
        <p v-if="!matches.length" class="px-4 pb-6 text-center text-sm text-slate-500">Ningún proveedor coincide.</p>
        <nav v-if="pageCount > 1" class="flex items-center justify-between gap-3 border-t border-slate-100 p-4 text-sm" aria-label="Páginas de proveedores">
            <button type="button" class="min-h-11 rounded-xl border border-slate-200 px-4 font-bold text-slate-700 disabled:opacity-40" :disabled="page === 1" @click="page -= 1">Anterior</button>
            <span class="text-slate-500">Página {{ page }} de {{ pageCount }}</span>
            <button type="button" class="min-h-11 rounded-xl border border-slate-200 px-4 font-bold text-slate-700 disabled:opacity-40" :disabled="page === pageCount" @click="page += 1">Siguiente</button>
        </nav>
    </section>
</template>
