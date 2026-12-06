<script setup>
/**
 * @empresa Bigbitbyte
 * @autor Carlos González Laines
 * @asistencia Claude (IA)
 * @creado 03/diciembre/2026
 * @modificado 05/diciembre/2026
 * @descripción Panel donde el proveedor mantiene su ficha publicada.
 */

import { Head, useForm } from '@inertiajs/vue3';
import AuthenticatedLayout from '../../Layouts/AuthenticatedLayout.vue';
import LoadingSpinner from '../../Components/LoadingSpinner.vue';
import ProviderFields from '../../Components/ProviderFields.vue';
import StatusBadge from '../../Components/StatusBadge.vue';
import { providerValues } from '../../composables/useProviderForm';
import { notify } from '../../composables/useToast';

const props = defineProps({
    provider: { type: Object, required: true },
    packages: { type: Array, required: true },
});

const form = useForm(providerValues(props.provider));

function save() {
    form.patch('/provider/profile', {
        preserveScroll: true,
        onSuccess: () => notify.success('Ficha actualizada', form.is_listed ? 'Ya está visible para los organizadores.' : 'Quedó oculta de la lista.'),
    });
}
</script>

<template>
    <Head title="Mi ficha de proveedor" />

    <AuthenticatedLayout>
        <div class="mx-auto max-w-3xl space-y-6">
            <div class="flex flex-wrap items-end justify-between gap-3">
                <div>
                    <p class="text-xs font-bold uppercase tracking-[0.16em] text-blue-600">Proveedor</p>
                    <h1 class="mt-1 text-3xl font-bold tracking-tight text-slate-950">Mi ficha</h1>
                    <p class="mt-2 text-sm text-slate-600">Estos datos ven los organizadores al elegir proveedores.</p>
                </div>
                <StatusBadge :status="provider.is_active ? 'success' : 'warning'" :label="provider.is_active ? 'Publicada' : 'Oculta'" show-icon />
            </div>

            <form class="space-y-5 rounded-3xl border border-slate-200 bg-white p-5 shadow-sm sm:p-7" @submit.prevent="save">
                <ProviderFields :form="form" />
                <button type="submit" class="inline-flex min-h-11 items-center gap-2 rounded-xl bg-blue-600 px-5 text-sm font-bold text-white hover:bg-blue-700 disabled:opacity-60" :disabled="form.processing">
                    <LoadingSpinner v-if="form.processing" :size="15" label="Guardando" />
                    {{ form.processing ? 'Guardando…' : 'Guardar cambios' }}
                </button>
            </form>

            <section class="rounded-3xl border border-slate-200 bg-white p-5 shadow-sm sm:p-7">
                <h2 class="text-lg font-bold text-slate-950">Paquetes que te incluyen</h2>
                <ul v-if="packages.length" class="mt-3 space-y-2">
                    <li v-for="item in packages" :key="item.id" class="flex justify-between gap-3 rounded-xl bg-slate-50 px-4 py-3 text-sm">
                        <span class="font-semibold text-slate-800">{{ item.name }}</span><span class="text-slate-500">{{ item.category }}</span>
                    </li>
                </ul>
                <p v-else class="mt-2 text-sm text-slate-500">Todavía no formas parte de un paquete. Igual apareces en la lista de proveedores disponibles.</p>
            </section>
        </div>
    </AuthenticatedLayout>
</template>
