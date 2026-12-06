<script setup>
/**
 * @empresa Bigbitbyte
 * @autor Carlos González Laines
 * @asistencia Claude (IA)
 * @creado 03/diciembre/2026
 * @modificado 05/diciembre/2026
 * @descripción Módulo del superadministrador para usuarios generales y proveedores.
 */

import { computed, nextTick, ref } from 'vue';
import { Head, Link, router, useForm, usePage } from '@inertiajs/vue3';
import AppIcon from '../../Components/AppIcon.vue';
import AuthenticatedLayout from '../../Layouts/AuthenticatedLayout.vue';
import LoadingSpinner from '../../Components/LoadingSpinner.vue';
import ProviderFields from '../../Components/ProviderFields.vue';
import StatusBadge from '../../Components/StatusBadge.vue';
import { providerValues } from '../../composables/useProviderForm';
import { notify } from '../../composables/useToast';

const props = defineProps({
    users: { type: Object, required: true },
    filters: { type: Object, required: true },
    unlinkedProviders: { type: Array, required: true },
    totals: { type: Object, required: true },
});

const roleLabels = { organizer: 'Organizador', provider: 'Proveedor', superadmin: 'Superadministrador' };
const currentUserId = computed(() => usePage().props.auth.user.id);
const search = ref(props.filters.search);
const role = ref(props.filters.role);
const editor = ref(null);
const editorRef = ref(null);
const form = useForm({});

const inputClass = 'mt-1 min-h-11 w-full rounded-xl border border-slate-200 bg-white px-3 text-sm font-normal text-slate-900 outline-none focus:border-blue-400 focus:ring-4 focus:ring-blue-50';
const isAccount = computed(() => editor.value?.mode !== 'listing');
const showsProviderFields = computed(() => !isAccount.value || form.role === 'provider');
const editorTitle = computed(() => ({
    create: 'Nueva cuenta',
    edit: `Editar a ${editor.value?.user?.name}`,
    listing: `Ficha de ${editor.value?.provider?.name}`,
}[editor.value?.mode]));

function applyFilters() {
    router.get('/admin/users', { search: search.value || undefined, role: role.value || undefined }, { preserveState: true, replace: true });
}

async function openEditor(next, values) {
    editor.value = next;
    form.defaults(values);
    form.reset();
    form.clearErrors();
    await nextTick();
    editorRef.value?.scrollIntoView({ behavior: 'smooth', block: 'start' });
    editorRef.value?.querySelector('input')?.focus({ preventScroll: true });
}

function createAccount(provider = null) {
    openEditor({ mode: 'create' }, {
        name: provider?.name ?? '', email: '', password: '', role: provider ? 'provider' : 'organizer', is_active: true,
        provider_id: provider?.id ?? null, ...providerValues(provider),
    });
}

function editUser(user) {
    openEditor({ mode: 'edit', user }, {
        name: user.name, email: user.email, password: '', role: user.role, is_active: Boolean(user.is_active),
        provider_id: null, ...providerValues(user.provider),
    });
}

function editListing(provider) {
    openEditor({ mode: 'listing', provider }, providerValues(provider));
}

function save() {
    const { mode, user, provider } = editor.value;
    const options = {
        preserveScroll: true,
        onSuccess: () => {
            editor.value = null;
            notify.success('Cambios guardados', mode === 'create' ? 'La cuenta quedó creada.' : 'La información se actualizó.');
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
    <Head title="Administrar usuarios" />

    <AuthenticatedLayout>
        <div class="space-y-6">
            <div class="flex flex-wrap items-end justify-between gap-4">
                <div>
                    <p class="text-xs font-bold uppercase tracking-[0.16em] text-blue-600">Superadministrador</p>
                    <h1 class="mt-1 text-3xl font-bold tracking-tight text-slate-950">Usuarios y proveedores</h1>
                    <p class="mt-2 text-sm text-slate-600">{{ totals.organizer ?? 0 }} organizadores · {{ totals.provider ?? 0 }} proveedores con cuenta · {{ totals.superadmin ?? 0 }} administradores</p>
                </div>
                <button type="button" class="inline-flex min-h-11 items-center gap-2 rounded-xl bg-blue-600 px-5 text-sm font-bold text-white hover:bg-blue-700" @click="createAccount()">
                    <AppIcon name="plus" :size="16" />Nueva cuenta
                </button>
            </div>

            <form v-if="editor" ref="editorRef" class="scroll-mt-24 space-y-5 rounded-3xl border border-blue-200 bg-white p-5 shadow-sm sm:p-7" @submit.prevent="save">
                <div class="flex items-center justify-between gap-3">
                    <h2 class="text-lg font-bold text-slate-950">{{ editorTitle }}</h2>
                    <button type="button" class="grid size-11 place-items-center rounded-xl bg-slate-100 text-slate-600 hover:bg-slate-200" aria-label="Cerrar formulario" @click="editor = null"><AppIcon name="x" :size="18" /></button>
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
                    <label class="text-sm font-semibold text-slate-700">{{ editor.mode === 'create' ? 'Contraseña *' : 'Contraseña nueva (opcional)' }}
                        <input v-model="form.password" type="password" minlength="8" :required="editor.mode === 'create'" autocomplete="new-password" :class="inputClass">
                        <span v-if="form.errors.password" class="mt-1 block text-xs font-semibold text-rose-700" role="alert">{{ form.errors.password }}</span>
                    </label>
                    <label class="text-sm font-semibold text-slate-700">Tipo de cuenta
                        <select v-model="form.role" :class="inputClass">
                            <option v-for="(label, value) in roleLabels" :key="value" :value="value">{{ label }}</option>
                        </select>
                        <span v-if="form.errors.role" class="mt-1 block text-xs font-semibold text-rose-700" role="alert">{{ form.errors.role }}</span>
                    </label>
                    <label class="flex min-h-11 items-center gap-2.5 text-sm font-semibold text-slate-700 sm:col-span-2">
                        <input v-model="form.is_active" type="checkbox" class="size-4 rounded border-slate-300 text-blue-600">
                        Cuenta activa (puede iniciar sesión)
                    </label>
                </div>

                <fieldset v-if="showsProviderFields" class="space-y-3 border-t border-slate-100 pt-4">
                    <legend class="text-sm font-bold text-slate-900">Ficha de proveedor</legend>
                    <ProviderFields :form="form" />
                </fieldset>

                <button type="submit" class="inline-flex min-h-11 items-center gap-2 rounded-xl bg-blue-600 px-5 text-sm font-bold text-white hover:bg-blue-700 disabled:opacity-60" :disabled="form.processing">
                    <LoadingSpinner v-if="form.processing" :size="15" label="Guardando" />
                    {{ form.processing ? 'Guardando…' : 'Guardar' }}
                </button>
            </form>

            <section class="rounded-3xl border border-slate-200 bg-white shadow-sm">
                <form class="flex flex-wrap gap-3 border-b border-slate-100 p-4" role="search" @submit.prevent="applyFilters">
                    <input v-model="search" type="search" placeholder="Buscar por nombre o correo…" aria-label="Buscar usuarios" class="min-h-11 min-w-56 flex-1 rounded-xl border border-slate-200 bg-slate-50 px-3 text-sm outline-none focus:border-blue-400 focus:bg-white focus:ring-4 focus:ring-blue-50">
                    <select v-model="role" aria-label="Filtrar por tipo" class="min-h-11 rounded-xl border border-slate-200 bg-white px-3 text-sm font-semibold text-slate-700" @change="applyFilters">
                        <option value="">Todos los tipos</option>
                        <option v-for="(label, value) in roleLabels" :key="value" :value="value">{{ label }}</option>
                    </select>
                    <button type="submit" class="min-h-11 rounded-xl border border-slate-200 px-4 text-sm font-bold text-slate-700 hover:border-blue-300">Buscar</button>
                </form>
                <div class="overflow-x-auto">
                    <table class="w-full min-w-160 text-left text-sm">
                        <thead class="text-xs uppercase tracking-wide text-slate-500">
                            <tr><th class="px-4 py-3">Usuario</th><th class="px-4 py-3">Tipo</th><th class="px-4 py-3">Detalle</th><th class="px-4 py-3">Estado</th><th class="px-4 py-3"><span class="sr-only">Acciones</span></th></tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            <tr v-for="user in users.data" :key="user.id">
                                <td class="px-4 py-3"><span class="block font-semibold text-slate-900">{{ user.name }}<template v-if="user.id === currentUserId"> (tú)</template></span><span class="text-xs text-slate-500">{{ user.email }}</span></td>
                                <td class="px-4 py-3 text-slate-700">{{ roleLabels[user.role] }}</td>
                                <td class="px-4 py-3 text-slate-500">{{ user.provider ? `${user.provider.name} · ${user.provider.category}` : `${user.events_count} eventos` }}</td>
                                <td class="px-4 py-3"><StatusBadge :status="user.is_active ? 'success' : 'warning'" :label="user.is_active ? 'Activa' : 'Desactivada'" /></td>
                                <td class="px-4 py-3 text-right"><button type="button" class="inline-flex min-h-11 items-center gap-1.5 rounded-xl border border-slate-200 px-3 text-xs font-bold text-slate-700 hover:border-blue-300 hover:text-blue-700" :aria-label="`Editar a ${user.name}`" @click="editUser(user)"><AppIcon name="edit" :size="14" />Editar</button></td>
                            </tr>
                            <tr v-if="!users.data.length"><td colspan="5" class="px-4 py-8 text-center text-slate-500">Ninguna cuenta coincide con la búsqueda.</td></tr>
                        </tbody>
                    </table>
                </div>
                <nav v-if="users.last_page > 1" class="flex items-center justify-between gap-3 border-t border-slate-100 p-4 text-sm" aria-label="Paginación">
                    <Link v-if="users.prev_page_url" :href="users.prev_page_url" class="font-bold text-blue-700">Anterior</Link><span v-else></span>
                    <span class="text-slate-500">Página {{ users.current_page }} de {{ users.last_page }}</span>
                    <Link v-if="users.next_page_url" :href="users.next_page_url" class="font-bold text-blue-700">Siguiente</Link><span v-else></span>
                </nav>
            </section>

            <section v-if="unlinkedProviders.length" class="rounded-3xl border border-slate-200 bg-white p-5 shadow-sm">
                <h2 class="text-lg font-bold text-slate-950">Proveedores del catálogo sin cuenta · {{ unlinkedProviders.length }}</h2>
                <p class="mt-1 text-sm text-slate-500">Puedes editar su ficha o crearles una cuenta para que la administren.</p>
                <ul class="mt-4 grid gap-3 md:grid-cols-2">
                    <li v-for="provider in unlinkedProviders" :key="provider.id" class="flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-slate-100 px-4 py-3">
                        <div class="min-w-0">
                            <p class="truncate text-sm font-semibold text-slate-900">{{ provider.name }}</p>
                            <p class="text-xs text-slate-500">{{ provider.category }} · {{ provider.is_active ? 'Publicado' : 'Oculto' }}</p>
                        </div>
                        <div class="flex gap-2">
                            <button type="button" class="min-h-11 rounded-xl border border-slate-200 px-3 text-xs font-bold text-slate-700 hover:border-blue-300" @click="editListing(provider)">Editar ficha</button>
                            <button type="button" class="min-h-11 rounded-xl bg-slate-900 px-3 text-xs font-bold text-white hover:bg-slate-700" @click="createAccount(provider)">Crear cuenta</button>
                        </div>
                    </li>
                </ul>
            </section>
        </div>
    </AuthenticatedLayout>
</template>
