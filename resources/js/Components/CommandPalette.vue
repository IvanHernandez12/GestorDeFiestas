<script setup>
/**
 * @empresa Bigbitbyte
 * @autor Carlos González Laines
 * @asistencia Claude (IA)
 * @creado 02/diciembre/2026
 * @modificado 05/diciembre/2026
 * @descripción Búsqueda rápida de acciones con el teclado.
 */

import { computed, nextTick, onBeforeUnmount, onMounted, ref, watch } from 'vue';
import { router, usePage } from '@inertiajs/vue3';
import AppIcon from './AppIcon.vue';
import { searchable } from '../composables/text';

const page = usePage();
const isOpen = ref(false);
const query = ref('');
const selectedIndex = ref(0);
const searchInput = ref(null);
let previousOverflow = '';

const actions = [
    { label: 'Mis eventos', description: 'Abrir el panel de eventos', href: '/events', icon: 'calendar', group: 'Navegar', keywords: 'dashboard inicio panel' },
    { label: 'Crear evento', description: 'Comenzar un evento nuevo', href: '/events/create', icon: 'plus', group: 'Acciones', keywords: 'nuevo agregar' },
    { label: 'Planes y precios', description: 'Comparar planes disponibles', href: '/plans', icon: 'sparkles', group: 'Navegar', keywords: 'suscripción premium pago' },
    { label: 'Página de inicio', description: 'Ver la landing pública', href: '/', icon: 'home', group: 'Navegar', keywords: 'landing inicio' },
    { label: 'Centro de ayuda', description: 'Guías de uso', href: '/ayuda', icon: 'info', group: 'Navegar', keywords: 'ayuda guia soporte' },
    { label: 'Cerrar sesión', description: 'Salir de tu cuenta', action: () => router.post('/logout'), icon: 'logout', group: 'Cuenta', keywords: 'salir logout' },
];

const availableActions = computed(() => {
    const event = page.props.eventQuota?.canCreate === false ? page.props.activeEvent : null;
    const role = page.props.auth?.user?.role;
    const roleActions = {
        superadmin: [{ label: 'Usuarios y proveedores', description: 'Administrar cuentas', href: '/admin/users', icon: 'users', group: 'Navegar', keywords: 'admin superadministrador proveedores' }, { label: 'Mensajes de contacto', description: 'Atender consultas', href: '/admin/messages', icon: 'mail', group: 'Navegar', keywords: 'contacto bandeja' }],
        provider: [{ label: 'Mi ficha', description: 'Editar mis datos de proveedor', href: '/provider/profile', icon: 'building', group: 'Navegar', keywords: 'proveedor perfil precio' }],
    };
    const organizerPaths = ['/events', '/events/create', '/plans'];
    const allowed = [...(roleActions[role] ?? []), ...actions.filter((action) => role !== 'provider' || !organizerPaths.includes(action.href))];

    return allowed.map((action) => (event && action.href === '/events/create'
        ? { ...action, label: 'Mi evento en curso', description: event.name, href: `/events/${event.id}`, icon: 'ticket', keywords: 'actual evento' }
        : action));
});

const filteredActions = computed(() => {
    const normalized = searchable(query.value);

    if (!normalized) {
        return availableActions.value;
    }

    return availableActions.value.filter((action) => searchable(`${action.label} ${action.description} ${action.keywords}`)
        .includes(normalized));
});

watch(query, () => {
    selectedIndex.value = 0;
});

watch(isOpen, (open) => {
    document.body.style.overflow = open ? 'hidden' : previousOverflow;

    if (open) {
        query.value = '';
        selectedIndex.value = 0;
        nextTick(() => searchInput.value?.focus());
    }
});

function openPalette() {
    previousOverflow = document.body.style.overflow;
    isOpen.value = true;
}

function closePalette() {
    isOpen.value = false;
    document.body.style.overflow = previousOverflow;
}

function moveSelection(direction) {
    if (!filteredActions.value.length) {
        return;
    }

    selectedIndex.value = (selectedIndex.value + direction + filteredActions.value.length) % filteredActions.value.length;
}

function runAction(action) {
    if (!action) {
        return;
    }

    closePalette();

    if (action.action) {
        action.action();

        return;
    }

    router.visit(action.href);
}

function handleGlobalKeydown(event) {
    if ((event.metaKey || event.ctrlKey) && event.key.toLowerCase() === 'k') {
        event.preventDefault();
        isOpen.value ? closePalette() : openPalette();

        return;
    }

    if (!isOpen.value) {
        return;
    }

    if (event.key === 'Escape') {
        event.preventDefault();
        closePalette();
    } else if (event.key === 'ArrowDown') {
        event.preventDefault();
        moveSelection(1);
    } else if (event.key === 'ArrowUp') {
        event.preventDefault();
        moveSelection(-1);
    } else if (event.key === 'Enter') {
        event.preventDefault();
        runAction(filteredActions.value[selectedIndex.value]);
    }
}

onMounted(() => {
    document.addEventListener('keydown', handleGlobalKeydown);
    window.addEventListener('open-command-palette', openPalette);
});

onBeforeUnmount(() => {
    document.removeEventListener('keydown', handleGlobalKeydown);
    window.removeEventListener('open-command-palette', openPalette);
    document.body.style.overflow = previousOverflow;
});
</script>

<template>
    <Transition name="dialog">
        <div v-if="isOpen" class="fixed inset-0 z-[140] flex items-start justify-center bg-slate-950/55 p-4 pt-[10vh] backdrop-blur-sm" role="dialog" aria-modal="true" aria-label="Búsqueda rápida" @click.self="closePalette">
            <div class="w-full max-w-xl overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-2xl shadow-slate-950/30">
                <div class="flex items-center gap-3 border-b border-slate-100 px-4">
                    <AppIcon name="search" :size="18" class="shrink-0 text-slate-400" />
                    <input ref="searchInput" v-model="query" type="search" placeholder="Buscar páginas y acciones…" class="w-full bg-transparent py-4 text-sm text-slate-900 outline-none placeholder:text-slate-400" aria-label="Buscar acciones" autocomplete="off">
                    <kbd class="hidden rounded-md border border-slate-200 bg-slate-50 px-1.5 py-0.5 text-[10px] font-bold text-slate-400 sm:block">ESC</kbd>
                </div>

                <div class="max-h-[55vh] overflow-y-auto p-2" role="listbox" aria-label="Resultados">
                    <template v-if="filteredActions.length">
                        <button v-for="(action, index) in filteredActions" :key="action.label" type="button" role="option" :aria-selected="selectedIndex === index" class="flex w-full items-center gap-3 rounded-xl px-3 py-3 text-left transition" :class="selectedIndex === index ? 'bg-blue-50 text-blue-900' : 'text-slate-700 hover:bg-slate-50'" @mouseenter="selectedIndex = index" @click="runAction(action)">
                            <span class="grid size-9 shrink-0 place-items-center rounded-lg" :class="selectedIndex === index ? 'bg-blue-100 text-blue-700' : 'bg-slate-100 text-slate-500'">
                                <AppIcon :name="action.icon" :size="17" />
                            </span>
                            <span class="min-w-0 flex-1">
                                <span class="block text-sm font-bold">{{ action.label }}</span>
                                <span class="block truncate text-xs text-slate-500">{{ action.description }}</span>
                            </span>
                            <span class="text-[10px] font-bold uppercase tracking-wide text-slate-400">{{ action.group }}</span>
                        </button>
                    </template>
                    <div v-else class="px-4 py-10 text-center text-sm text-slate-500">
                        No encontramos acciones para “{{ query }}”.
                    </div>
                </div>

                <div class="flex items-center justify-between gap-3 border-t border-slate-100 bg-slate-50 px-4 py-2.5 text-[11px] font-medium text-slate-500">
                    <span><kbd class="font-bold">↑</kbd> <kbd class="font-bold">↓</kbd> navegar · <kbd class="font-bold">Enter</kbd> abrir</span>
                    <span class="inline-flex items-center gap-1"><kbd class="rounded border border-slate-200 bg-white px-1.5 py-0.5 font-bold">Ctrl</kbd><kbd class="rounded border border-slate-200 bg-white px-1.5 py-0.5 font-bold">K</kbd></span>
                </div>
            </div>
        </div>
    </Transition>
</template>
