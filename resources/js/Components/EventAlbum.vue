<script setup>
/**
 * @empresa Bigbitbyte
 * @autor Carlos González Laines
 * @asistencia Claude (IA)
 * @creado 02/diciembre/2026
 * @modificado 05/diciembre/2026
 * @descripción Muestra el álbum del evento y permite subir y descargar fotografías.
 */

import { onMounted, ref } from 'vue';
import AppIcon from './AppIcon.vue';
import LoadingSpinner from './LoadingSpinner.vue';
import { requestApi } from '../composables/useApi';

const props = defineProps({
    eventId: { type: Number, required: true },
    canUpload: { type: Boolean, default: false },
});

const photos = ref([]);
const limit = ref(200);
const input = ref(null);
const isLoading = ref(true);
const isUploading = ref(false);
const error = ref('');

async function load() {
    try {
        const data = await requestApi(`/api/events/${props.eventId}/photos`);
        photos.value = data.photos;
        limit.value = data.limit;
    } catch (failure) {
        error.value = failure.message;
    } finally {
        isLoading.value = false;
    }
}

async function upload(event) {
    const files = Array.from(event.target.files ?? []);
    event.target.value = '';
    error.value = '';
    isUploading.value = true;

    try {
        for (const file of files) {
            const body = new FormData();
            body.append('photo', file);
            await requestApi(`/api/events/${props.eventId}/photos`, { method: 'POST', body });
        }
    } catch (failure) {
        error.value = failure.message;
    } finally {
        isUploading.value = false;
        await load();
    }
}

onMounted(load);
</script>

<template>
    <div class="space-y-5">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <h2 class="text-xl font-bold text-slate-950">Álbum de fotos</h2>
                <p class="mt-1 text-sm text-slate-500">{{ photos.length }} de {{ limit }} fotos. {{ canUpload ? 'Los invitados también pueden subir desde su invitación.' : 'Las fotos se suben el día del evento y al día siguiente.' }}</p>
            </div>
            <div class="flex flex-wrap gap-2">
                <a v-if="photos.length" :href="`/events/${eventId}/photos.zip`" class="inline-flex min-h-11 items-center gap-2 rounded-xl border border-slate-200 bg-white px-4 text-sm font-bold text-slate-700 hover:border-blue-200 hover:text-blue-700"><AppIcon name="archive" :size="15" /> Descargar todo</a>
                <template v-if="canUpload">
                    <input ref="input" type="file" accept="image/jpeg,image/png,image/webp" multiple class="hidden" @change="upload">
                    <button type="button" class="inline-flex min-h-11 items-center gap-2 rounded-xl bg-blue-600 px-5 text-sm font-bold text-white hover:bg-blue-700 disabled:opacity-60" :disabled="isUploading" @click="input.click()">
                        <LoadingSpinner v-if="isUploading" :size="15" label="Subiendo fotos" /><AppIcon v-else name="camera" :size="16" />
                        {{ isUploading ? 'Subiendo…' : 'Subir fotos' }}
                    </button>
                </template>
            </div>
        </div>
        <p v-if="error" class="rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800" role="alert">{{ error }}</p>
        <p v-if="isLoading" class="py-10 text-center text-sm text-slate-500"><LoadingSpinner :size="18" label="Cargando álbum" /></p>
        <div v-else-if="photos.length" class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
            <figure v-for="photo in photos" :key="photo.id" class="overflow-hidden rounded-xl border border-slate-200 bg-slate-50">
                <a :href="photo.url" target="_blank" rel="noopener"><img :src="photo.url" :alt="photo.name" loading="lazy" class="aspect-[4/3] w-full object-cover"></a>
                <figcaption class="truncate px-3 py-2 text-sm text-slate-500">{{ photo.name }}</figcaption>
            </figure>
        </div>
        <div v-else class="grid min-h-48 place-items-center rounded-xl border border-dashed border-slate-300 bg-slate-50 p-8 text-center">
            <div><AppIcon name="image" :size="26" class="mx-auto text-slate-400" /><p class="mt-3 font-semibold text-slate-700">Aún no hay fotos</p></div>
        </div>
    </div>
</template>
