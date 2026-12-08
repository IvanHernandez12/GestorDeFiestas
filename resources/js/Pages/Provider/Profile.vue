<script setup>
/**
 * @empresa Bigbitbyte
 * @autor Carlos González Laines
 * @creado 03/diciembre/2026
 * @modificado 08/diciembre/2026
 * @descripción Panel donde el proveedor mantiene su ficha publicada y administra sus servicios y precios.
 */

import { computed, onBeforeUnmount, reactive, ref } from 'vue';
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import AppIcon from '../../Components/AppIcon.vue';
import AuthenticatedLayout from '../../Layouts/AuthenticatedLayout.vue';
import LoadingSpinner from '../../Components/LoadingSpinner.vue';
import ProviderBrandVisual from '../../Components/ProviderBrandVisual.vue';
import ProviderFields from '../../Components/ProviderFields.vue';
import StatusBadge from '../../Components/StatusBadge.vue';
import { requestApi } from '../../composables/useApi';
import { providerValues } from '../../composables/useProviderForm';
import { notify } from '../../composables/useToast';

const props = defineProps({
    provider: { type: Object, required: true },
    services: { type: Array, default: () => [] },
    packages: { type: Array, required: true },
});

const form = useForm(providerValues(props.provider));
const imageInput = ref(null);
const localPreviewUrl = ref('');
const isUploadingImage = ref(false);
const imageError = ref('');
const previewProvider = computed(() => ({
    ...props.provider,
    name: form.business_name || props.provider.name,
    category: form.category || props.provider.category,
    services: serviceList.value,
}));
const serviceList = ref([...props.services]);
const isSavingService = ref(false);
const editingServiceId = ref(null);
const serviceForm = reactive({
    name: '',
    category: props.provider.category || '',
    description: '',
    price: '',
    is_active: true,
});

function formatCurrency(value) {
    return new Intl.NumberFormat('es-MX', {
        style: 'currency',
        currency: 'MXN',
        maximumFractionDigits: 2,
    }).format(Number(value ?? 0));
}

function clearPreviewUrl() {
    if (localPreviewUrl.value) {
        URL.revokeObjectURL(localPreviewUrl.value);
        localPreviewUrl.value = '';
    }
}

onBeforeUnmount(clearPreviewUrl);

function openImagePicker() {
    imageError.value = '';
    imageInput.value?.click();
}

function handleImageSelected(event) {
    const file = event.target?.files?.[0];

    if (!file) {
        return;
    }

    clearPreviewUrl();
    localPreviewUrl.value = URL.createObjectURL(file);
    imageError.value = '';
    isUploadingImage.value = true;

    router.post(
        '/provider/profile/image',
        { image: file },
        {
            forceFormData: true,
            preserveScroll: true,
            onSuccess: () => {
                clearPreviewUrl();
                notify.success('Imagen actualizada', 'Los organizadores ya verán tu imagen de marca.');
            },
            onError: (errors) => {
                clearPreviewUrl();
                imageError.value = errors.image || 'No se pudo subir la imagen.';
                notify.error('Imagen no válida', imageError.value);
            },
            onFinish: () => {
                isUploadingImage.value = false;

                if (imageInput.value) {
                    imageInput.value.value = '';
                }
            },
        },
    );
}

function removeBrandImage() {
    if (isUploadingImage.value || !props.provider.image_url) {
        return;
    }

    isUploadingImage.value = true;
    imageError.value = '';

    router.delete('/provider/profile/image', {
        preserveScroll: true,
        onSuccess: () => {
            clearPreviewUrl();
            notify.success('Imagen eliminada', 'Ahora se mostrará el icono representativo de tu servicio.');
        },
        onError: () => {
            notify.error('No fue posible eliminar la imagen');
        },
        onFinish: () => {
            isUploadingImage.value = false;
        },
    });
}

function save() {
    form.patch('/provider/profile', {
        preserveScroll: true,
        onSuccess: () => notify.success('Ficha actualizada', form.is_listed ? 'Ya está visible para los organizadores.' : 'Quedó oculta de la lista.'),
    });
}

function resetServiceForm() {
    editingServiceId.value = null;
    serviceForm.name = '';
    serviceForm.category = props.provider.category || '';
    serviceForm.description = '';
    serviceForm.price = '';
    serviceForm.is_active = true;
}

function startEditService(service) {
    editingServiceId.value = service.id;
    serviceForm.name = service.name;
    serviceForm.category = service.category;
    serviceForm.description = service.description || '';
    serviceForm.price = Number(service.price);
    serviceForm.is_active = Boolean(service.is_active);
}

async function submitService() {
    if (isSavingService.value) {
        return;
    }

    isSavingService.value = true;

    try {
        const payload = {
            name: serviceForm.name.trim(),
            category: serviceForm.category.trim() || props.provider.category,
            description: serviceForm.description.trim() || null,
            price: Number(serviceForm.price),
            is_active: Boolean(serviceForm.is_active),
        };

        if (editingServiceId.value) {
            const data = await requestApi(`/api/provider/services/${editingServiceId.value}`, {
                method: 'PATCH',
                body: payload,
            });
            serviceList.value = serviceList.value.map((item) => (item.id === editingServiceId.value ? data.service : item));
            notify.success('Servicio actualizado', data.service.name);
        } else {
            const data = await requestApi('/api/provider/services', {
                method: 'POST',
                body: payload,
            });
            serviceList.value.push(data.service);
            notify.success('Servicio registrado', data.service.name);
        }

        resetServiceForm();
    } catch (error) {
        notify.error('No se pudo guardar el servicio', error.message);
    } finally {
        isSavingService.value = false;
    }
}

async function removeService(service) {
    try {
        await requestApi(`/api/provider/services/${service.id}`, { method: 'DELETE' });
        serviceList.value = serviceList.value.filter((item) => item.id !== service.id);
        notify.success('Servicio eliminado', service.name);
    } catch (error) {
        notify.error('No fue posible eliminar', error.message);
    }
}
</script>

<template>
    <Head title="Mis servicios y precios" />

    <AuthenticatedLayout>
        <div class="mx-auto max-w-4xl space-y-6">
            <div class="flex flex-wrap items-end justify-between gap-3">
                <div>
                    <p class="text-xs font-bold uppercase tracking-[0.16em] text-blue-600">Proveedor</p>
                    <h1 class="mt-1 text-3xl font-bold tracking-tight text-slate-950">Mis servicios y precios</h1>
                    <p class="mt-2 text-sm text-slate-600">Administra los servicios que ofreces, sus precios y tu ficha comercial.</p>
                </div>
                <div class="flex items-center gap-2">
                    <StatusBadge :status="provider.is_active ? 'success' : 'warning'" :label="provider.is_active ? 'Publicada' : 'Oculta'" show-icon />
                    <Link href="/provider/bookings" class="inline-flex min-h-10 items-center gap-1.5 rounded-xl bg-blue-600 px-4 text-xs font-bold text-white hover:bg-blue-700">
                        <AppIcon name="calendar" :size="15" />
                        Ver próximos eventos
                    </Link>
                </div>
            </div>

            <section class="space-y-4 rounded-3xl border border-slate-200 bg-white p-5 shadow-sm sm:p-7">
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div>
                        <h2 class="text-lg font-bold text-slate-950">Imagen general de tu marca (opcional)</h2>
                        <p class="mt-1 text-sm text-slate-500">Si subes tu logotipo o fotografía de portada aparecerá en tus tarjetas. Si la dejas vacía, mostraremos el icono del servicio automáticamente.</p>
                    </div>
                </div>

                <div class="grid items-center gap-5 sm:grid-cols-[240px_1fr]">
                    <div class="overflow-hidden rounded-2xl border border-slate-200 bg-slate-50 shadow-xs">
                        <ProviderBrandVisual
                            :provider="previewProvider"
                            :category-override="form.category || provider.category"
                            :preview-url="localPreviewUrl"
                            height-class="h-36"
                        />
                    </div>

                    <div class="space-y-3">
                        <p class="text-xs text-slate-600">
                            <template v-if="provider.image_url || localPreviewUrl">
                                Imagen personalizada activa para <strong>{{ form.business_name || provider.name }}</strong>.
                            </template>
                            <template v-else>
                                Sin imagen personalizada: los organizadores verán el icono representativo de <strong>{{ form.category || provider.category || 'tu servicio' }}</strong>.
                            </template>
                        </p>

                        <input
                            ref="imageInput"
                            type="file"
                            accept="image/jpeg,image/png,image/webp"
                            class="sr-only"
                            @change="handleImageSelected"
                        >

                        <div class="flex flex-wrap items-center gap-2.5">
                            <button
                                type="button"
                                :disabled="isUploadingImage"
                                class="inline-flex min-h-10 items-center gap-2 rounded-xl bg-blue-600 px-4 text-xs font-bold text-white transition hover:bg-blue-700 disabled:opacity-60"
                                @click="openImagePicker"
                            >
                                <LoadingSpinner v-if="isUploadingImage" :size="14" label="Subiendo" />
                                <AppIcon v-else name="upload" :size="14" />
                                {{ provider.image_url ? 'Cambiar imagen' : 'Subir imagen de marca' }}
                            </button>

                            <button
                                v-if="provider.image_url"
                                type="button"
                                :disabled="isUploadingImage"
                                class="inline-flex min-h-10 items-center gap-1.5 rounded-xl border border-slate-200 bg-white px-4 text-xs font-bold text-rose-700 transition hover:border-rose-200 hover:bg-rose-50 disabled:opacity-60"
                                @click="removeBrandImage"
                            >
                                <AppIcon name="trash" :size="14" />
                                Usar icono del servicio
                            </button>
                        </div>

                        <p class="text-[11px] text-slate-400">Formatos JPG, PNG o WebP · Tamaño máximo 2 MB.</p>
                        <p v-if="imageError" class="text-xs font-semibold text-rose-700" role="alert">{{ imageError }}</p>
                    </div>
                </div>
            </section>

            <section class="space-y-5 rounded-3xl border border-slate-200 bg-white p-5 shadow-sm sm:p-7">
                <div>
                    <h2 class="text-lg font-bold text-slate-950">Catálogo de servicios que ofreces</h2>
                    <p class="mt-1 text-sm text-slate-500">Sube cada servicio o paquete con el precio que cobras; también podrás gestionarlos desde la app móvil.</p>
                </div>

                <form class="grid gap-3 rounded-2xl border border-slate-100 bg-slate-50 p-4 sm:grid-cols-2" @submit.prevent="submitService">
                    <label class="text-xs font-bold text-slate-700">Nombre del servicio o paquete *
                        <input v-model="serviceForm.name" type="text" required maxlength="255" placeholder="Ej. Banquete 3 tiempos premium" class="mt-1 min-h-10 w-full rounded-xl border border-slate-200 bg-white px-3 text-sm font-normal">
                    </label>
                    <div class="grid grid-cols-2 gap-3">
                        <label class="text-xs font-bold text-slate-700">Categoría *
                            <input v-model="serviceForm.category" type="text" required maxlength="100" class="mt-1 min-h-10 w-full rounded-xl border border-slate-200 bg-white px-3 text-sm font-normal">
                        </label>
                        <label class="text-xs font-bold text-slate-700">Precio (MXN) *
                            <input v-model="serviceForm.price" type="number" min="1" max="10000000" step="0.01" required placeholder="5500" class="mt-1 min-h-10 w-full rounded-xl border border-slate-200 bg-white px-3 text-sm font-normal">
                        </label>
                    </div>
                    <label class="text-xs font-bold text-slate-700 sm:col-span-2">Descripción (opcional)
                        <input v-model="serviceForm.description" type="text" maxlength="500" placeholder="Qué incluye este servicio…" class="mt-1 min-h-10 w-full rounded-xl border border-slate-200 bg-white px-3 text-sm font-normal">
                    </label>
                    <div class="flex flex-wrap items-center justify-between gap-3 sm:col-span-2">
                        <label class="inline-flex items-center gap-2 text-xs font-semibold text-slate-700">
                            <input v-model="serviceForm.is_active" type="checkbox" class="size-4 rounded border-slate-300 text-blue-600">
                            Servicio activo para contratación
                        </label>
                        <div class="flex gap-2">
                            <button v-if="editingServiceId" type="button" class="min-h-10 rounded-xl border border-slate-200 bg-white px-4 text-xs font-bold text-slate-700" @click="resetServiceForm">Cancelar</button>
                            <button type="submit" :disabled="isSavingService" class="inline-flex min-h-10 items-center gap-1.5 rounded-xl bg-blue-600 px-4 text-xs font-bold text-white hover:bg-blue-700 disabled:opacity-50">
                                <AppIcon name="plus" :size="14" />
                                {{ editingServiceId ? 'Actualizar servicio' : 'Agregar servicio' }}
                            </button>
                        </div>
                    </div>
                </form>

                <ul v-if="serviceList.length" class="divide-y divide-slate-100">
                    <li v-for="service in serviceList" :key="service.id" class="flex flex-wrap items-center justify-between gap-3 py-3.5">
                        <div class="min-w-0">
                            <div class="flex items-center gap-2">
                                <p class="font-bold text-slate-900">{{ service.name }}</p>
                                <StatusBadge :status="service.is_active ? 'success' : 'neutral'" :label="service.is_active ? 'Activo' : 'Inactivo'" />
                            </div>
                            <p class="mt-0.5 text-xs text-slate-500">{{ service.category }}<template v-if="service.description"> · {{ service.description }}</template></p>
                        </div>
                        <div class="flex items-center gap-3">
                            <span class="text-base font-bold text-slate-900">{{ formatCurrency(service.price) }}</span>
                            <button type="button" class="text-xs font-bold text-blue-600 hover:text-blue-800" @click="startEditService(service)">Editar</button>
                            <button v-if="serviceList.length > 1" type="button" class="text-xs font-bold text-rose-600 hover:text-rose-800" @click="removeService(service)">Eliminar</button>
                        </div>
                    </li>
                </ul>
            </section>

            <form class="space-y-5 rounded-3xl border border-slate-200 bg-white p-5 shadow-sm sm:p-7" @submit.prevent="save">
                <h2 class="text-lg font-bold text-slate-950">Datos generales de tu ficha</h2>
                <ProviderFields :form="form" />
                <button type="submit" class="inline-flex min-h-11 items-center gap-2 rounded-xl bg-blue-600 px-5 text-sm font-bold text-white hover:bg-blue-700 disabled:opacity-60" :disabled="form.processing">
                    <LoadingSpinner v-if="form.processing" :size="15" label="Guardando" />
                    {{ form.processing ? 'Guardando…' : 'Guardar cambios' }}
                </button>
            </form>

            <section class="rounded-3xl border border-slate-200 bg-white p-5 shadow-sm sm:p-7">
                <h2 class="text-lg font-bold text-slate-950">Paquetes recomendados que te incluyen</h2>
                <ul v-if="packages.length" class="mt-3 space-y-2">
                    <li v-for="item in packages" :key="item.id" class="flex justify-between gap-3 rounded-xl bg-slate-50 px-4 py-3 text-sm">
                        <span class="font-semibold text-slate-800">{{ item.name }}</span><span class="text-slate-500">{{ item.category }}</span>
                    </li>
                </ul>
                <p v-else class="mt-2 text-sm text-slate-500">Todavía no formas parte de un paquete grupal, pero tus servicios aparecen disponibles individualmente.</p>
            </section>
        </div>
    </AuthenticatedLayout>
</template>
