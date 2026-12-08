<script setup>
/**
 * @empresa Bigbitbyte
 * @autor Ivan Hernandez Hinojosa
 * @creado 24/noviembre/2026
 * @modificado 05/diciembre/2026
 * @descripción Define el layout autenticado y la navegación principal del organizador.
 */

import { computed, nextTick, onBeforeUnmount, onMounted, ref, watch } from 'vue';
import { Link, router, usePage } from '@inertiajs/vue3';
import AppIcon from '../Components/AppIcon.vue';
import { notify } from '../composables/useToast';

const page = usePage();
const user = computed(() => page.props.auth?.user ?? null);
const userInitials = computed(() => {
    const nameParts = (user.value?.name ?? 'Bigbitbyte').trim().split(/\s+/);

    return nameParts.slice(0, 2).map((part) => part.charAt(0)).join('').toUpperCase();
});
const isUserMenuOpen = ref(false);
const isMobileMenuOpen = ref(false);
const isScrolled = ref(false);
const isOffline = ref(false);
const routeAnnouncement = ref('');
const userMenuRef = ref(null);
const canCreateEvent = computed(() => page.props.eventQuota?.canCreate ?? true);
const isProvider = computed(() => user.value?.role === 'provider');
const isVenueOwner = computed(() => user.value?.role === 'venue_owner');
const showsOrganizerNav = computed(() => !isProvider.value && !isVenueOwner.value);
const homeHref = computed(() => {
    if (isProvider.value) {
        return '/provider/profile';
    }

    if (isVenueOwner.value) {
        return '/venue/events';
    }

    return '/events';
});
const roleLinks = computed(() => {
    if (user.value?.role === 'superadmin') {
        return [{ href: '/admin/users', label: 'Usuarios', icon: 'users' }, { href: '/admin/messages', label: 'Mensajes', icon: 'mail', menuOnly: true }];
    }

    if (isProvider.value) {
        return [
            { href: '/provider/bookings', label: 'Próximos eventos', icon: 'calendar' },
            { href: '/provider/profile', label: 'Mis servicios y precios', icon: 'building' },
        ];
    }

    if (isVenueOwner.value) {
        return [{ href: '/venue/events', label: 'Eventos en mi salón', icon: 'building' }];
    }

    return [];
});
// Confirmaciones que el servidor deja en sesión, por ejemplo al terminar un pago.
watch(() => page.props.flash?.status, (status) => status && notify.success('Listo', status, 9000), { immediate: true });
const currentPath = computed(() => page.url.split('?')[0]);

function closeMenus() {
    isUserMenuOpen.value = false;
    isMobileMenuOpen.value = false;
}

function handleEscape(event) {
    if (event.key === 'Escape') {
        closeMenus();
    }
}

function handlePointerDown(event) {
    if (isUserMenuOpen.value && userMenuRef.value && !userMenuRef.value.contains(event.target)) {
        isUserMenuOpen.value = false;
    }
}

function handleScroll() {
    isScrolled.value = window.scrollY > 8;
}

watch(() => page.url, () => {
    closeMenus();
    nextTick(() => {
        routeAnnouncement.value = document.title;
    });
});

function openCommandPalette() {
    closeMenus();
    window.dispatchEvent(new Event('open-command-palette'));
}

function handleOnline() {
    isOffline.value = false;
}

function handleOffline() {
    isOffline.value = true;
}

onMounted(() => {
    handleScroll();
    isOffline.value = !navigator.onLine;
    routeAnnouncement.value = document.title;
    document.addEventListener('keydown', handleEscape);
    document.addEventListener('pointerdown', handlePointerDown);
    window.addEventListener('scroll', handleScroll, { passive: true });
    window.addEventListener('online', handleOnline);
    window.addEventListener('offline', handleOffline);
});

onBeforeUnmount(() => {
    document.removeEventListener('keydown', handleEscape);
    document.removeEventListener('pointerdown', handlePointerDown);
    window.removeEventListener('scroll', handleScroll);
    window.removeEventListener('online', handleOnline);
    window.removeEventListener('offline', handleOffline);
});

function isActive(path) {
    if (path === '/events') {
        return currentPath.value === '/events' || (currentPath.value.startsWith('/events/') && currentPath.value !== '/events/create');
    }

    if (path === '/admin/users') {
        return currentPath.value.startsWith('/admin/users');
    }

    if (path === '/venue/events') {
        return currentPath.value.startsWith('/venue/events');
    }

    return currentPath.value === path;
}

function logOut() {
    closeMenus();
    router.post('/logout');
}
</script>

<template>
    <div class="app-surface flex min-h-dvh flex-col text-slate-900">
        <p class="sr-only" aria-live="polite" aria-atomic="true">{{ routeAnnouncement }}</p>
        <a href="#main-content" class="sr-only focus:not-sr-only focus:fixed focus:left-4 focus:top-4 focus:z-[100] focus:rounded-xl focus:bg-slate-950 focus:px-4 focus:py-2.5 focus:text-sm focus:font-bold focus:text-white">
            Saltar al contenido
        </a>
        <header class="sticky top-0 z-30 border-b backdrop-blur-xl backdrop-saturate-150 transition-[background-color,box-shadow,border-color] duration-200" :class="isScrolled ? 'border-slate-200/80 bg-white/85 shadow-md shadow-slate-900/5' : 'border-transparent bg-white/60'">
            <div class="mx-auto flex min-h-18 max-w-6xl items-center justify-between gap-3 px-5 sm:gap-5 sm:px-8">
                <Link :href="homeHref" class="group flex shrink-0 items-center gap-3 rounded-xl" aria-label="Bigbitbyte, inicio">
                    <img :src="'/references/LogoBigBitByte.png'" alt="" width="40" height="40" class="size-10 rounded-xl bg-slate-900 object-cover shadow-sm ring-1 ring-slate-900/10 transition-transform duration-200 group-hover:scale-105">
                    <span class="flex flex-col leading-none">
                        <span class="text-lg font-extrabold tracking-tight text-slate-950">Bigbitbyte</span>
                        <span class="mt-0.5 hidden text-[11px] font-semibold text-slate-500 sm:block">Gestor de eventos</span>
                    </span>
                </Link>

                <nav class="hidden items-center gap-1 rounded-2xl border border-slate-200/70 bg-white/70 p-1 shadow-sm shadow-slate-900/[0.03] sm:flex" aria-label="Navegación principal">
                    <Link
                        v-if="showsOrganizerNav"
                        href="/events"
                        class="group inline-flex items-center gap-2 rounded-xl px-3.5 py-2 text-sm font-semibold transition-colors duration-200 active:scale-[.98]"
                        :class="isActive('/events') ? 'bg-blue-600 text-white shadow-sm shadow-blue-600/25' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-950'"
                        :aria-current="isActive('/events') ? 'page' : undefined"
                    >
                        <AppIcon name="calendar" :size="16" class="transition-transform duration-200 group-hover:scale-110" />
                        Mis eventos
                    </Link>
                    <Link
                        v-if="canCreateEvent && showsOrganizerNav"
                        href="/events/create"
                        class="group inline-flex items-center gap-2 rounded-xl px-3.5 py-2 text-sm font-semibold transition-colors duration-200 active:scale-[.98]"
                        :class="isActive('/events/create') ? 'bg-blue-600 text-white shadow-sm shadow-blue-600/25' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-950'"
                        :aria-current="isActive('/events/create') ? 'page' : undefined"
                    >
                        <AppIcon name="plus" :size="16" class="transition-transform duration-200 group-hover:rotate-90" />
                        Crear evento
                    </Link>
                    <Link
                        v-for="item in roleLinks.filter((link) => !link.menuOnly)"
                        :key="item.href"
                        :href="item.href"
                        class="inline-flex items-center gap-2 rounded-xl px-3.5 py-2 text-sm font-semibold transition-colors duration-200 active:scale-[.98]"
                        :class="isActive(item.href) ? 'bg-blue-600 text-white shadow-sm shadow-blue-600/25' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-950'"
                        :aria-current="isActive(item.href) ? 'page' : undefined"
                    >
                        <AppIcon :name="item.icon" :size="16" />
                        {{ item.label }}
                    </Link>
                    <Link
                        v-if="showsOrganizerNav"
                        href="/plans"
                        class="group inline-flex items-center gap-2 rounded-xl px-3.5 py-2 text-sm font-semibold transition-colors duration-200 active:scale-[.98]"
                        :class="isActive('/plans') ? 'bg-blue-600 text-white shadow-sm shadow-blue-600/25' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-950'"
                        :aria-current="isActive('/plans') ? 'page' : undefined"
                    >
                        <AppIcon name="sparkles" :size="16" class="transition-transform duration-200 group-hover:rotate-12 group-hover:scale-110" />
                        Planes
                    </Link>
                </nav>

                <div class="flex shrink-0 items-center gap-1.5 sm:gap-2">
                    <button type="button" class="hidden items-center gap-2 rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 text-xs font-semibold text-slate-500 transition hover:border-blue-200 hover:bg-white hover:text-blue-700 focus:outline-none focus:ring-4 focus:ring-blue-100 md:inline-flex" aria-label="Abrir búsqueda rápida" @click="openCommandPalette">
                        <AppIcon name="search" :size="14" />
                        <span class="hidden lg:inline">Buscar…</span>
                        <kbd class="hidden rounded border border-slate-200 bg-white px-1.5 py-0.5 text-[10px] font-bold text-slate-400 lg:inline">Ctrl K</kbd>
                    </button>
                    <button
                        type="button"
                        class="grid size-10 place-items-center rounded-xl text-slate-500 transition hover:bg-slate-50 hover:text-slate-900 focus:outline-none focus:ring-4 focus:ring-blue-100 sm:hidden"
                        :aria-expanded="isMobileMenuOpen"
                        aria-controls="mobile-navigation"
                        :aria-label="isMobileMenuOpen ? 'Cerrar menú de navegación' : 'Abrir menú de navegación'"
                        @click="isMobileMenuOpen = !isMobileMenuOpen; isUserMenuOpen = false"
                    >
                        <AppIcon :name="isMobileMenuOpen ? 'x' : 'menu'" :size="21" />
                    </button>
                    <div ref="userMenuRef" class="relative flex items-center">
                        <button
                            type="button"
                            class="flex items-center gap-2 rounded-full p-1.5 pr-2.5 transition hover:bg-slate-50 focus:outline-none focus:ring-4 focus:ring-blue-100"
                            :aria-expanded="isUserMenuOpen"
                            aria-haspopup="true"
                            :aria-label="isUserMenuOpen ? 'Cerrar menú de usuario' : 'Abrir menú de usuario'"
                            @click="isUserMenuOpen = !isUserMenuOpen"
                        >
                            <span class="grid size-9 place-items-center rounded-full bg-blue-100 text-xs font-bold text-blue-700">{{ userInitials }}</span>
                            <span class="hidden max-w-36 truncate text-sm font-semibold text-slate-700 md:block">{{ user?.name ?? 'Organizador' }}</span>
                            <AppIcon name="chevron-down" :size="16" :stroke-width="1.8" class="hidden text-slate-400 transition-transform duration-200 sm:block" :class="{ 'rotate-180': isUserMenuOpen }" />
                        </button>
                        <Transition name="menu">
                            <div v-if="isUserMenuOpen" class="absolute right-0 top-full mt-2 w-56 origin-top-right rounded-2xl border border-slate-200 bg-white p-2 shadow-xl shadow-slate-900/10">
                                <div class="border-b border-slate-100 px-3 py-2">
                                    <p class="truncate text-sm font-semibold text-slate-900">{{ user?.name ?? 'Organizador' }}</p>
                                    <p class="truncate text-xs text-slate-500">{{ user?.email ?? '' }}</p>
                                </div>
                                <Link v-for="item in roleLinks" :key="item.href" :href="item.href" class="mt-1 flex w-full items-center gap-2 rounded-xl px-3 py-2.5 text-left text-sm font-semibold text-slate-600 transition hover:bg-slate-50 hover:text-slate-950" @click="closeMenus">
                                    <AppIcon :name="item.icon" :size="16" />
                                    {{ item.label }}
                                </Link>
                                <Link v-if="showsOrganizerNav" href="/events" class="mt-1 flex w-full items-center gap-2 rounded-xl px-3 py-2.5 text-left text-sm font-semibold text-slate-600 transition hover:bg-slate-50 hover:text-slate-950" @click="closeMenus">
                                    <AppIcon name="calendar" :size="16" />
                                    Mis eventos
                                </Link>
                                <Link v-if="showsOrganizerNav" href="/plans" class="flex w-full items-center gap-2 rounded-xl px-3 py-2.5 text-left text-sm font-semibold text-slate-600 transition hover:bg-slate-50 hover:text-slate-950" @click="closeMenus">
                                    <AppIcon name="sparkles" :size="16" />
                                    Planes
                                </Link>
                                <button type="button" class="flex w-full items-center gap-2 rounded-xl px-3 py-2.5 text-left text-sm font-semibold text-slate-600 transition hover:bg-slate-50 hover:text-slate-950" @click="openCommandPalette">
                                    <AppIcon name="search" :size="16" />
                                    Búsqueda rápida
                                    <kbd class="ml-auto rounded border border-slate-200 bg-slate-50 px-1.5 py-0.5 text-[10px] font-bold text-slate-400">Ctrl K</kbd>
                                </button>
                                <button type="button" class="mt-1 flex w-full items-center gap-2 rounded-xl px-3 py-2.5 text-left text-sm font-semibold text-slate-600 transition hover:bg-rose-50 hover:text-rose-700 active:scale-[.99]" @click="logOut">
                                    <AppIcon name="logout" :size="16" />
                                    Cerrar sesión
                                </button>
                            </div>
                        </Transition>
                    </div>
                </div>
            </div>

            <Transition name="menu">
                <nav v-if="isMobileMenuOpen" id="mobile-navigation" class="border-t border-slate-100 bg-white px-5 py-4 shadow-lg shadow-slate-900/5 sm:hidden" aria-label="Navegación principal móvil">
                    <div class="grid gap-1.5">
                        <Link v-for="item in roleLinks" :key="item.href" :href="item.href" class="mobile-nav-item flex items-center gap-3 rounded-xl px-3.5 py-3 text-sm font-semibold transition active:scale-[.99]" :class="isActive(item.href) ? 'bg-blue-50 text-blue-700' : 'text-slate-600 hover:bg-slate-50 hover:text-slate-950'" :aria-current="isActive(item.href) ? 'page' : undefined" @click="closeMenus">
                            <AppIcon :name="item.icon" :size="18" />
                            {{ item.label }}
                        </Link>
                        <Link v-if="showsOrganizerNav" href="/events" class="mobile-nav-item flex items-center gap-3 rounded-xl px-3.5 py-3 text-sm font-semibold transition active:scale-[.99]" style="animation-delay: 0ms" :class="isActive('/events') ? 'bg-blue-50 text-blue-700' : 'text-slate-600 hover:bg-slate-50 hover:text-slate-950'" :aria-current="isActive('/events') ? 'page' : undefined" @click="closeMenus">
                            <AppIcon name="calendar" :size="18" />
                            Mis eventos
                        </Link>
                        <Link v-if="canCreateEvent && showsOrganizerNav" href="/events/create" class="mobile-nav-item flex items-center gap-3 rounded-xl px-3.5 py-3 text-sm font-semibold transition active:scale-[.99]" style="animation-delay: 45ms" :class="isActive('/events/create') ? 'bg-blue-50 text-blue-700' : 'text-slate-600 hover:bg-slate-50 hover:text-slate-950'" :aria-current="isActive('/events/create') ? 'page' : undefined" @click="closeMenus">
                            <AppIcon name="plus" :size="18" />
                            Crear evento
                        </Link>
                        <Link v-if="showsOrganizerNav" href="/plans" class="mobile-nav-item flex items-center gap-3 rounded-xl px-3.5 py-3 text-sm font-semibold transition active:scale-[.99]" style="animation-delay: 90ms" :class="isActive('/plans') ? 'bg-blue-50 text-blue-700' : 'text-slate-600 hover:bg-slate-50 hover:text-slate-950'" :aria-current="isActive('/plans') ? 'page' : undefined" @click="closeMenus">
                            <AppIcon name="sparkles" :size="18" />
                            Planes
                        </Link>
                    </div>
                    <div class="mt-3 border-t border-slate-100 pt-3">
                        <button type="button" class="mb-2 flex w-full items-center gap-2 rounded-xl border border-slate-200 bg-slate-50 px-3 py-3 text-left text-sm font-semibold text-slate-600 transition hover:bg-white hover:text-blue-700" @click="openCommandPalette">
                            <AppIcon name="search" :size="17" />
                            Búsqueda rápida
                            <kbd class="ml-auto rounded border border-slate-200 bg-white px-1.5 py-0.5 text-[10px] font-bold text-slate-400">Ctrl K</kbd>
                        </button>
                        <div class="flex items-center gap-3 px-2 py-2">
                            <span class="grid size-9 place-items-center rounded-full bg-blue-100 text-xs font-bold text-blue-700">{{ userInitials }}</span>
                            <div class="min-w-0">
                                <p class="truncate text-sm font-semibold text-slate-900">{{ user?.name ?? 'Organizador' }}</p>
                                <p class="truncate text-xs text-slate-500">{{ user?.email ?? '' }}</p>
                            </div>
                        </div>
                        <button type="button" class="mt-1 flex w-full items-center gap-2 rounded-xl px-3 py-3 text-left text-sm font-semibold text-slate-600 transition hover:bg-rose-50 hover:text-rose-700 active:scale-[.99]" @click="logOut">
                            <AppIcon name="logout" :size="17" />
                            Cerrar sesión
                        </button>
                    </div>
                </nav>
            </Transition>
        </header>

        <Transition name="fade">
            <div v-if="isOffline" class="border-b border-amber-200 bg-amber-50 px-5 py-2.5 text-center text-xs font-semibold text-amber-800" role="status">
                Sin conexión. Los cambios podrían no guardarse hasta que vuelvas a estar en línea.
            </div>
        </Transition>

        <Transition name="page" mode="out-in">
            <main id="main-content" :key="page.url" class="mx-auto w-full max-w-6xl flex-1 px-5 py-8 outline-none sm:px-8 sm:py-10" tabindex="-1">
                <slot />
            </main>
        </Transition>

        <footer class="border-t border-slate-200/70 bg-white/50">
            <div class="mx-auto flex max-w-6xl flex-col items-center justify-between gap-2 px-5 py-5 text-xs text-slate-500 sm:flex-row sm:px-8">
                <p>© {{ new Date().getFullYear() }} Bigbitbyte · Gestor de eventos</p>
                <button type="button" class="inline-flex items-center gap-1.5 rounded-lg px-2 py-1 font-semibold transition-colors hover:bg-slate-100 hover:text-slate-800" @click="openCommandPalette">
                    <AppIcon name="search" :size="12" />
                    Búsqueda rápida
                    <kbd class="rounded border border-slate-200 bg-white px-1 py-0.5 text-[10px] font-bold text-slate-400">Ctrl K</kbd>
                </button>
            </div>
        </footer>
    </div>
</template>
