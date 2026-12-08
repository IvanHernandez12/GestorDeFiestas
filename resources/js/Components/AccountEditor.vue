<script setup>
/**
 * @empresa Bigbitbyte
 * @autor Carlos González Laines
 * @creado 05/diciembre/2026
 * @modificado 05/diciembre/2026
 * @descripción Formulario del superadministrador para crear o editar cuentas y fichas de proveedor.
 */

import { computed, onMounted, ref } from 'vue';
import { useForm, usePage } from '@inertiajs/vue3';
import AppIcon from './AppIcon.vue';
import LoadingSpinner from './LoadingSpinner.vue';
import ProviderFields from './ProviderFields.vue';
import { roleLabels } from '../composables/adminView';
import { providerValues } from '../composables/useProviderForm';
import { notify } from '../composables/useToast';

const props = defineProps({
    /** { mode: 'create' | 'edit' | 'listing', user?, provider? } */
    editor: { type: Object, required: true },
    venues: { type: Array, default: () => [] },
});

const emit = defineEmits(['close']);

const { mode, user, provider } = props.editor;
const isAccount = mode !== 'listing';
const title = { create: 'Nueva cuenta', edit: `Editar a ${user?.name}`, listing: `Ficha de ${provider?.name}` }[mode];

/** Valores con los que abre el formulario según lo que se esté editando. */
function initialValues() {
    if (mode === 'listing') {
        return providerValues(provider);
    }

    if (mode === 'edit') {
        return {
            name: user.name,
            email: user.email,
            password: '',
            role: user.role,
            is_active: Boolean(user.is_active),
            provider_id: null,
            venue_id: user.venue?.id ?? '',
            ...providerValues(user.provider),
        };
    }

    return {
        name: provider?.name ?? '',
        email: '',
        password: '',
        role: provider ? 'provider' : 'organizer',
        is_active: true,
        provider_id: provider?.id ?? null,
        venue_id: '',
        ...providerValues(provider),
    };
}

const form = useForm(initialValues());
const formRef = ref(null);
const showsProviderFields = computed(() => !isAccount || form.role === 'provider');
const showsVenueFields = computed(() => isAccount && form.role === 'venue_owner');
const availableVenues = computed(() => props.venues.filter((venue) => !venue.user_id || (user && Number(venue.user_id) === Number(user.id))));
const isSelf = computed(() => mode === 'edit' && user.id === usePage().props.auth.user.id);
const inputClass = 'mt-1 min-h-11 w-full rounded-xl border border-slate-200 bg-white px-3 text-sm font-normal text-slate-900 outline-none focus:border-blue-400 focus:ring-4 focus:ring-blue-50';

onMounted(() => {
    formRef.value.scrollIntoView({ behavior: 'smooth', block: 'start' });
    formRef.value.querySelector('input')?.focus({ preventScroll: true });
});

function save() {
    const options = {
        preserveScroll: true,
        onSuccess: () => {
            notify.success('Cambios guardados', mode === 'create' ? 'La cuenta quedó creada.' : 'La información se actualizó.');
            emit('close');
        },
    };

    if (mode === 'create') {
        form.post('/admin/users', options);
    } else if (mode === 'edit') {
        form.patch(`/admin/users/${user.id}`, options);
    } else {
        form.patch(`/admin/providers/${provider.id}`, options);
    }
}
</script>

<template>
    <form ref="formRef" class="scroll-mt-24 space-y-5 rounded-3xl border border-blue-200 bg-white p-5 shadow-sm sm:p-7" @submit.prevent="save">
        <div class="flex items-center justify-between gap-3">
            <h2 class="text-lg font-bold text-slate-950">{{ title }}</h2>
            <button type="button" class="grid size-11 place-items-center rounded-xl bg-slate-100 text-slate-600 hover:bg-slate-200" aria-label="Cerrar formulario" @click="emit('close')"><AppIcon name="x" :size="18" /></button>
        </div>

        <div v-if="isAccount" class="grid gap-4 sm:grid-cols-2">
            <label class="text-sm font-semibold text-slate-700">Nombre *
                <input v-model="form.name" type="text" required autocomplete="off" :class="inputClass">
                <span v-if="form.errors.name" class="mt-1 block text-xs font-semibold text-rose-700" role="alert">{{ form.errors.name }}</span>
            </label>
            <label class="text-sm font-semibold text-slate-700">Correo *
                <input v-model="form.email" type="email" required autocomplete="off" :class="inputClass">
                <span v-if="form.errors.email" class="mt-1 block text-xs font-semibold text-rose-700" role="alert">{{ form.errors.email }}</span>
            </label>
            <label class="text-sm font-semibold text-slate-700">{{ mode === 'create' ? 'Contraseña *' : 'Contraseña nueva (opcional)' }}
                <input v-model="form.password" type="password" minlength="8" :required="mode === 'create'" autocomplete="new-password" :class="inputClass">
                <span v-if="form.errors.password" class="mt-1 block text-xs font-semibold text-rose-700" role="alert">{{ form.errors.password }}</span>
            </label>
            <label class="text-sm font-semibold text-slate-700">Tipo de cuenta
                <select v-model="form.role" :disabled="isSelf" :class="inputClass">
                    <option v-for="(label, value) in roleLabels" :key="value" :value="value">{{ label }}</option>
                </select>
                <span v-if="form.errors.role" class="mt-1 block text-xs font-semibold text-rose-700" role="alert">{{ form.errors.role }}</span>
            </label>
            <label class="flex min-h-11 items-center gap-2.5 text-sm font-semibold text-slate-700 sm:col-span-2">
                <input v-model="form.is_active" type="checkbox" :disabled="isSelf" class="size-4 rounded border-slate-300 text-blue-600">
                Cuenta activa (puede iniciar sesión)
            </label>
        </div>

        <fieldset v-if="showsProviderFields" class="space-y-3 border-t border-slate-100 pt-4">
            <legend class="text-sm font-bold text-slate-900">Ficha de proveedor</legend>
            <ProviderFields :form="form" />
        </fieldset>

        <fieldset v-if="showsVenueFields" class="space-y-3 border-t border-slate-100 pt-4">
            <legend class="text-sm font-bold text-slate-900">Salón asignado</legend>
            <label class="block text-sm font-semibold text-slate-700">Selecciona el salón que administra esta cuenta *
                <select v-model="form.venue_id" required :class="inputClass">
                    <option disabled value="">Elige un salón disponible…</option>
                    <option v-for="venue in availableVenues" :key="venue.id" :value="venue.id">
                        {{ venue.name }} ({{ venue.capacity }} personas)
                    </option>
                </select>
                <span v-if="form.errors.venue_id" class="mt-1 block text-xs font-semibold text-rose-700" role="alert">{{ form.errors.venue_id }}</span>
            </label>
        </fieldset>

        <button type="submit" class="inline-flex min-h-11 items-center gap-2 rounded-xl bg-blue-600 px-5 text-sm font-bold text-white hover:bg-blue-700 disabled:opacity-60" :disabled="form.processing">
            <LoadingSpinner v-if="form.processing" :size="15" label="Guardando" />
            {{ form.processing ? 'Guardando…' : 'Guardar' }}
        </button>
    </form>
</template>
