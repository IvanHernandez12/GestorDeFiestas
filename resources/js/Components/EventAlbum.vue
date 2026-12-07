<script setup>
/**
 * @empresa Bigbitbyte
 * @autor Carlos González Laines
 * @asistencia Claude (IA)
 * @creado 02/diciembre/2026
 * @modificado 06/diciembre/2026
 * @descripción Muestra el álbum del evento para el administrador con metadatos privados y descarga ZIP.
 */

import { computed, onMounted, ref } from 'vue';
import AppIcon from './AppIcon.vue';
import LoadingSpinner from './LoadingSpinner.vue';
import { requestApi } from '../composables/useApi';

const props = defineProps({
    eventId: { type: Number, required: true },
});

const photos = ref([]);
const limit = ref(200);
const isLoading = ref(true);
const error = ref('');
const categoryFilter = ref('all');
const guestSearch = ref('');

const categories = computed(() => {
    const names = new Set(photos.value.map((photo) => photo.category_name || 'General'));

    return Array.from(names).sort((a, b) => a.localeCompare(b, 'es'));
});

const filteredPhotos = computed(() => {
    const query = guestSearch.value.trim().toLowerCase();

    return photos.value.filter((photo) => {
        const category = photo.category_name || 'General';
        const matchesCategory = categoryFilter.value === 'all' || category === categoryFilter.value;
        const matchesGuest = !query || String(photo.guest_name ?? '').toLowerCase().includes(query);

        return matchesCategory && matchesGuest;
    });
});

function formatTakenAt(value) {
    if (!value) {
        return 'Fecha no disponible';
    }

    return new Intl.DateTimeFormat('es-MX', {
        dateStyle: 'medium',
        timeStyle: 'short',
        timeZone: 'America/Mexico_City',
    }).format(new Date(value));
}

async function load() {
    try {
        const data = await requestApi(`/api/events/${props.eventId}/photos`);
        photos.value = data.photos ?? [];
        limit.value = data.limit ?? 200;
    } catch (failure) {
        error.value = failure.message;
    } finally {
        isLoading.value = false;
    }
}

onMounted(load);
</script>

<template>
    <div class="space-y-5">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <h2 class="text-xl font-bold text-slate-950">Álbum de fotos del evento</h2>
                <p class="mt-1 text-sm text-slate-500">
                    {{ photos.length }} de {{ limit }} fotos capturadas por invitados. Los datos de autor, categoría y fecha son visibles únicamente para el administrador.
                </p>
            </div>
            <div class="flex flex-wrap gap-2">
                <a
                    v-if="photos.length"
                    :href="`/events/${eventId}/photos.zip`"
                    class="inline-flex min-h-11 items-center gap-2 rounded-xl border border-slate-200 bg-white px-4 text-sm font-bold text-slate-700 hover:border-blue-200 hover:text-blue-700"
                >
                    <AppIcon name="archive" :size="15" />
                    Descargar todo (.zip)
                </a>
            </div>
        </div>

        <div v-if="photos.length" class="flex flex-col gap-2 sm:flex-row sm:items-center">
            <div class="relative min-w-0 flex-1">
                <AppIcon name="search" :size="14" class="pointer-events-none absolute top-1/2 left-3 -translate-y-1/2 text-slate-400" />
                <input
                    v-model="guestSearch"
                    type="search"
                    placeholder="Filtrar por nombre de invitado…"
                    class="w-full rounded-xl border border-slate-200 bg-slate-50 py-2 pr-3 pl-8 text-xs text-slate-800 outline-none focus:border-blue-400 focus:bg-white focus:ring-4 focus:ring-blue-50"
                >
            </div>
            <select
                v-model="categoryFilter"
                aria-label="Filtrar fotos por categoría"
                class="rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs font-semibold text-slate-600 outline-none focus:border-blue-400 focus:ring-4 focus:ring-blue-50"
            >
                <option value="all">Todas las categorías</option>
                <option v-for="category in categories" :key="category" :value="category">{{ category }}</option>
            </select>
        </div>

        <p v-if="error" class="rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800" role="alert">{{ error }}</p>
        <p v-if="isLoading" class="py-10 text-center text-sm text-slate-500"><LoadingSpinner :size="18" label="Cargando álbum" /></p>

        <div v-else-if="filteredPhotos.length" class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
            <figure v-for="photo in filteredPhotos" :key="photo.id" class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
                <a :href="photo.url" target="_blank" rel="noopener">
                    <img :src="photo.url" :alt="`Foto tomada por ${photo.guest_name}`" loading="lazy" class="aspect-[4/3] w-full bg-slate-100 object-cover">
                </a>
                <figcaption class="space-y-1.5 border-t border-slate-100 px-3.5 py-2.5 text-xs">
                    <div class="flex items-center justify-between gap-2">
                        <span class="truncate font-bold text-slate-900">{{ photo.guest_name }}</span>
                        <span class="inline-flex shrink-0 items-center gap-1.5 rounded-full bg-slate-100 px-2 py-0.5 text-[11px] font-semibold text-slate-700">
                            <span class="size-2 rounded-full" :style="{ backgroundColor: photo.category_color || '#64748b' }"></span>
                            {{ photo.category_name || 'General' }}
                        </span>
                    </div>
                    <p class="flex items-center gap-1 text-[11px] text-slate-500">
                        <AppIcon name="clock" :size="12" />
                        {{ formatTakenAt(photo.taken_at) }}
                    </p>
                </figcaption>
            </figure>
        </div>

        <div v-else class="grid min-h-48 place-items-center rounded-xl border border-dashed border-slate-300 bg-slate-50 p-8 text-center">
            <div>
                <AppIcon name="image" :size="26" class="mx-auto text-slate-400" />
                <p class="mt-3 font-semibold text-slate-700">{{ photos.length ? 'Ninguna foto coincide con el filtro' : 'Aún no hay fotos en este evento' }}</p>
            </div>
        </div>
    </div>
</template>
