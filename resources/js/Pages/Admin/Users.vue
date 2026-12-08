<script setup>
/**
 * @empresa Bigbitbyte
 * @autor Carlos González Laines
 * @creado 03/diciembre/2026
 * @modificado 05/diciembre/2026
 * @descripción Lista de cuentas del superadministrador con filtros y proveedores sin cuenta.
 */

import { computed, onBeforeUnmount, ref, watch } from 'vue';
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import AccountEditor from '../../Components/AccountEditor.vue';
import AppIcon from '../../Components/AppIcon.vue';
import AuthenticatedLayout from '../../Layouts/AuthenticatedLayout.vue';
import PageLinks from '../../Components/PageLinks.vue';
import StatusBadge from '../../Components/StatusBadge.vue';
import UnlinkedProviders from '../../Components/UnlinkedProviders.vue';
import { rememberUserList, roleLabels } from '../../composables/adminView';
import { plural } from '../../composables/text';

const props = defineProps({
    users: { type: Object, required: true },
    filters: { type: Object, required: true },
    pageSizes: { type: Array, required: true },
    unlinkedProviders: { type: Array, required: true },
    venues: { type: Array, default: () => [] },
    totals: { type: Object, required: true },
});

const page = usePage();
const currentUserId = computed(() => page.props.auth.user.id);
const form = ref({ ...props.filters });
const view = ref('accounts');
const editor = ref(null);
const editorKey = ref(0);
let searchTimer = null;

const accountTotal = computed(() => Object.values(props.totals).reduce((sum, total) => sum + Number(total), 0));
const roleTabs = computed(() => [
    { value: '', label: 'Todas', total: accountTotal.value },
    { value: 'organizer', label: 'Organizadores', total: props.totals.organizer ?? 0 },
    { value: 'provider', label: 'Proveedores', total: props.totals.provider ?? 0 },
    { value: 'venue_owner', label: 'Dueños de salón', total: props.totals.venue_owner ?? 0 },
    { value: 'superadmin', label: 'Administradores', total: props.totals.superadmin ?? 0 },
]);
const hasFilters = computed(() => Boolean(props.filters.search || props.filters.role || props.filters.status || props.filters.events));

watch(() => page.url, rememberUserList, { immediate: true });
onBeforeUnmount(() => window.clearTimeout(searchTimer));

/** Pide la primera página con los filtros elegidos; los valores por defecto no viajan en la dirección. */
function applyFilters() {
    window.clearTimeout(searchTimer);
    const query = Object.fromEntries(Object.entries(form.value).filter(([key, value]) => value !== ''
        && !(key === 'sort' && value === 'name')
        && !(key === 'per_page' && Number(value) === props.pageSizes[0])));

    router.get('/admin/users', query, { preserveState: true, preserveScroll: true, replace: true });
}

function searchSoon() {
    window.clearTimeout(searchTimer);
    searchTimer = window.setTimeout(applyFilters, 450);
}

function setRole(role) {
    form.value.role = role;
    applyFilters();
}

function clearFilters() {
    Object.assign(form.value, { search: '', role: '', status: '', events: '' });
    applyFilters();
}

function openEditor(next) {
    editor.value = next;
    editorKey.value += 1;
}

function openUser(user) {
    router.visit(`/admin/users/${user.id}`);
}

const controlClass = 'min-h-11 rounded-xl border border-slate-200 px-3 text-sm outline-none focus:border-blue-400 focus:ring-4 focus:ring-blue-50';
const viewClass = (value) => [
    'min-h-11 rounded-xl px-4 text-sm font-bold',
    view.value === value ? 'bg-slate-900 text-white' : 'border border-slate-200 bg-white text-slate-700 hover:border-blue-300',
];
</script>

<template>
    <Head title="Administrar usuarios" />

    <AuthenticatedLayout>
        <div class="space-y-5">
            <div class="flex flex-wrap items-end justify-between gap-4">
                <div>
                    <p class="text-xs font-bold uppercase tracking-[0.16em] text-blue-600">Superadministrador</p>
                    <h1 class="mt-1 text-3xl font-bold tracking-tight text-slate-950">Usuarios y proveedores</h1>
                    <p class="mt-2 text-sm text-slate-600">{{ plural(totals.organizer, 'organizador', 'organizadores') }} · {{ plural(totals.provider, 'proveedor', 'proveedores') }} con cuenta · {{ plural(totals.superadmin, 'administrador', 'administradores') }}</p>
                </div>
                <div class="flex flex-wrap gap-2">
                    <Link href="/admin/messages" class="inline-flex min-h-11 items-center gap-2 rounded-xl border border-slate-200 bg-white px-4 text-sm font-bold text-slate-700 hover:border-blue-300 hover:text-blue-700">
                        <AppIcon name="mail" :size="16" />Mensajes de contacto
                    </Link>
                    <button type="button" class="inline-flex min-h-11 items-center gap-2 rounded-xl bg-blue-600 px-5 text-sm font-bold text-white hover:bg-blue-700" @click="openEditor({ mode: 'create' })">
                        <AppIcon name="plus" :size="16" />Nueva cuenta
                    </button>
                </div>
            </div>

            <AccountEditor v-if="editor" :key="editorKey" :editor="editor" :venues="venues" @close="editor = null" />

            <div class="flex flex-wrap gap-2" role="group" aria-label="Sección">
                <button type="button" :class="viewClass('accounts')" :aria-pressed="view === 'accounts'" @click="view = 'accounts'">Cuentas · {{ accountTotal }}</button>
                <button type="button" :class="viewClass('listings')" :aria-pressed="view === 'listings'" @click="view = 'listings'">Proveedores sin cuenta · {{ unlinkedProviders.length }}</button>
            </div>

            <UnlinkedProviders v-if="view === 'listings'" :providers="unlinkedProviders" @edit="openEditor({ mode: 'listing', provider: $event })" @create-account="openEditor({ mode: 'create', provider: $event })" />

            <section v-else class="rounded-3xl border border-slate-200 bg-white shadow-sm" aria-label="Cuentas">
                <div class="flex flex-wrap gap-2 border-b border-slate-100 p-4" role="group" aria-label="Filtrar por tipo">
                    <button v-for="tab in roleTabs" :key="tab.value" type="button" class="min-h-11 rounded-full border px-4 text-xs font-bold" :class="filters.role === tab.value ? 'border-blue-600 bg-blue-600 text-white' : 'border-slate-200 text-slate-600 hover:border-blue-300'" :aria-pressed="filters.role === tab.value" @click="setRole(tab.value)">{{ tab.label }} · {{ tab.total }}</button>
                </div>
                <form class="flex flex-wrap items-center gap-3 border-b border-slate-100 p-4" role="search" @submit.prevent="applyFilters">
                    <input v-model="form.search" type="search" maxlength="100" placeholder="Buscar por nombre o correo…" aria-label="Buscar usuarios" class="min-w-56 flex-1 bg-slate-50 focus:bg-white" :class="controlClass" @input="searchSoon">
                    <select v-model="form.status" aria-label="Filtrar por estado" class="bg-white font-semibold text-slate-700" :class="controlClass" @change="applyFilters">
                        <option value="">Cualquier estado</option>
                        <option value="active">Activas</option>
                        <option value="inactive">Desactivadas</option>
                    </select>
                    <select v-model="form.events" aria-label="Filtrar por eventos" class="bg-white font-semibold text-slate-700" :class="controlClass" @change="applyFilters">
                        <option value="">Con o sin eventos</option>
                        <option value="with">Con eventos</option>
                        <option value="without">Sin eventos</option>
                    </select>
                    <select v-model="form.sort" aria-label="Ordenar" class="bg-white font-semibold text-slate-700" :class="controlClass" @change="applyFilters">
                        <option value="name">Nombre A–Z</option>
                        <option value="recent">Más recientes</option>
                        <option value="events">Con más eventos</option>
                    </select>
                    <select v-model.number="form.per_page" aria-label="Cuentas por página" class="bg-white font-semibold text-slate-700" :class="controlClass" @change="applyFilters">
                        <option v-for="size in pageSizes" :key="size" :value="size">{{ size }} por página</option>
                    </select>
                    <button v-if="hasFilters" type="button" class="inline-flex min-h-11 items-center gap-1.5 rounded-xl px-3 text-sm font-bold text-blue-700 hover:bg-blue-50" @click="clearFilters"><AppIcon name="x" :size="14" />Limpiar filtros</button>
                </form>
                <div class="overflow-x-auto">
                    <table class="w-full min-w-160 text-left text-sm">
                        <thead class="text-xs uppercase tracking-wide text-slate-500">
                            <tr><th class="px-4 py-3">Usuario</th><th class="px-4 py-3">Tipo</th><th class="px-4 py-3">Detalle</th><th class="px-4 py-3">Estado</th><th class="px-4 py-3"><span class="sr-only">Acciones</span></th></tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            <tr v-for="user in users.data" :key="user.id" class="cursor-pointer hover:bg-blue-50/60" @click="openUser(user)">
                                <td class="px-4 py-2">
                                    <Link :href="`/admin/users/${user.id}`" class="block font-semibold text-slate-900 hover:text-blue-700" @click.stop>{{ user.name }}<template v-if="user.id === currentUserId"> (tú)</template></Link>
                                    <span class="text-xs text-slate-500">{{ user.email }}</span>
                                </td>
                                <td class="px-4 py-2 text-slate-700">{{ roleLabels[user.role] }}</td>
                                <td class="px-4 py-2 text-slate-500">{{ user.provider ? `${user.provider.name} · ${user.provider.category}` : plural(user.events_count, 'evento') }}</td>
                                <td class="px-4 py-2"><StatusBadge :status="user.is_active ? 'success' : 'warning'" :label="user.is_active ? 'Activa' : 'Desactivada'" /></td>
                                <td class="px-4 py-2">
                                    <div class="flex items-center justify-end gap-2">
                                        <button type="button" class="inline-flex min-h-11 items-center gap-1.5 rounded-xl border border-slate-200 bg-white px-3 text-xs font-bold text-slate-700 hover:border-blue-300 hover:text-blue-700" :aria-label="`Editar a ${user.name}`" @click.stop="openEditor({ mode: 'edit', user })"><AppIcon name="edit" :size="14" />Editar</button>
                                        <AppIcon name="chevron-right" :size="16" class="text-slate-400" />
                                    </div>
                                </td>
                            </tr>
                            <tr v-if="!users.data.length"><td colspan="5" class="px-4 py-8 text-center text-slate-500">Ninguna cuenta coincide con los filtros.</td></tr>
                        </tbody>
                    </table>
                </div>
                <PageLinks :page="users" label="Páginas de cuentas" />
            </section>
        </div>
    </AuthenticatedLayout>
</template>
