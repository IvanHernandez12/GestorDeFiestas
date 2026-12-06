<script setup>
/**
 * @empresa Bigbitbyte
 * @autor Ivan Hernandez Hinojosa
 * @asistencia Claude (IA)
 * @creado 29/noviembre/2026
 * @modificado 05/diciembre/2026
 * @descripción Página pública de presentación del Gestor de eventos Bigbitbyte.
 */

import { computed, onBeforeUnmount, onMounted, ref } from 'vue';
import { Head, Link, usePage } from '@inertiajs/vue3';
import AppIcon from '../Components/AppIcon.vue';
import AnimatedNumber from '../Components/AnimatedNumber.vue';
import LandingShowcase from '../Components/LandingShowcase.vue';
import LandingEventTypes from '../Components/LandingEventTypes.vue';
import LandingPlanAdvisor from '../Components/LandingPlanAdvisor.vue';
import LandingContact from '../Components/LandingContact.vue';

const props = defineProps({
    plans: { type: Array, required: true },
    cases: { type: Array, default: () => [] },
    eventTypes: { type: Array, required: true },
    team: { type: Array, default: () => [] },
    videoUrl: { type: String, default: null },
    whatsapp: { type: String, default: null },
    paymentSimulation: { type: Boolean, default: false },
});

const planCopy = {
    free: { audience: 'Para probar', description: 'Reuniones pequeñas: registra invitados y comparte su QR.' },
    basic: { audience: 'Eventos íntimos', description: 'Suma croquis 2D, presupuesto y proveedores.' },
    intermediate: { audience: 'Bodas y aniversarios', description: 'Celebraciones medianas con descuento y reportes.' },
    advanced: { audience: 'Grandes galas', description: 'Eventos grandes con álbum, asistente de acomodo y bitácora.' },
};
const planCards = computed(() => props.plans.map((plan) => ({
    ...plan,
    ...planCopy[plan.slug],
    isHighlighted: plan.slug === 'intermediate',
    priceLabel: `$${new Intl.NumberFormat('es-MX').format(plan.price)}`,
})));
const maxGuestLimit = computed(() => Math.max(...props.plans.map((plan) => plan.max_guests)));
const freeGuestLimit = computed(() => props.plans.find((plan) => plan.slug === 'free')?.max_guests ?? 10);

const page = usePage();
const isAuthenticated = computed(() => Boolean(page.props.auth?.user));
const registerOrDashboardHref = computed(() => (isAuthenticated.value ? '/events' : '/register'));
const planActionHref = computed(() => (isAuthenticated.value ? '/plans' : '/register'));
const createEventHref = computed(() => (isAuthenticated.value ? '/events/create' : '/register'));

const sections = [
    { id: 'producto', label: 'Producto' },
    { id: 'sistema', label: 'El sistema' },
    { id: 'modulos', label: 'Módulos' },
    { id: 'precios', label: 'Planes y precios' },
    { id: 'faq', label: 'Preguntas' },
];
const invitationHighlights = [
    { icon: 'mail', title: 'Sin instalar nada', text: 'Se abre en el navegador del celular desde un enlace personal.' },
    { icon: 'check', title: 'Confirma en un toque', text: 'La respuesta aparece en tu lista de invitados.' },
    { icon: 'map-pin', title: 'Fecha, salón y lugar', text: 'Mapa, dirección, calendario y la mesa y silla asignadas.' },
];
const isMobileMenuOpen = ref(false);
const showMobileCta = ref(false);
const activeSection = ref('producto');
const openFaq = ref(0);
let sectionObserver = null;
const faqs = computed(() => [
    {
        question: '¿Puedo empezar sin pagar nada?',
        answer: `Sí. El plan gratuito incluye hasta ${freeGuestLimit.value} invitados con registro, confirmación e invitaciones QR. Puedes ampliarlo antes del día del evento.`,
    },
    {
        question: '¿Cómo funcionan los pases QR?',
        answer: 'Cada invitado recibe un código único. Al escanearlo o abrir su enlace ve los datos del evento, confirma su asistencia y consulta su mesa y silla.',
    },
    {
        question: '¿Mis invitados necesitan instalar una app?',
        answer: 'No. Abren su invitación desde el navegador, confirman asistencia y presentan el QR desde el celular.',
    },
    {
        question: '¿Puedo cambiar de plan más adelante?',
        answer: 'Sí. Mientras tu evento esté en planeación puedes subir de plan pagando la diferencia, sin perder lo ya capturado.',
    },
    {
        question: '¿Cómo se paga un plan?',
        answer: props.paymentSimulation
            ? 'La compra de planes opera hoy en modo de simulación: no se hace ningún cargo real.'
            : 'El pago se hace desde «Planes y precios» antes de activar el plan en tu evento.',
    },
    {
        question: '¿Mis otros eventos usan el mismo plan?',
        answer: 'Sí. Un evento nuevo hereda el plan más alto que tengas pagado en un evento en curso, y cada plan permite 1, 3, 5 u 8 eventos a la vez.',
    },
    {
        question: '¿Qué pasa cuando termina mi evento?',
        answer: 'Desde el segundo día libera su lugar en tu plan y queda en consulta, con descarga de fotos. A partir del día 17 deja de mostrarse.',
    },
    {
        question: '¿Qué pasa con mis datos y los de mis invitados?',
        answer: 'La información se usa únicamente para la organización del evento. Los accesos están protegidos por autenticación y cada organizador administra únicamente sus propios eventos.',
    },
    {
        question: '¿Puedo cambiar la fecha o eliminar mi evento?',
        answer: 'No. La fecha se confirma al crear el evento (máximo 6 meses adelante) y a partir de ese momento el evento no se puede eliminar.',
    },
]);

function toggleFaq(index) {
    openFaq.value = openFaq.value === index ? null : index;
}

function navClass(section) {
    return activeSection.value === section ? 'text-brand-600' : 'text-ink-body hover:text-brand-600';
}

function handleLandingScroll() {
    const bottomOffset = document.documentElement.scrollHeight - window.innerHeight - 520;
    showMobileCta.value = window.scrollY > 680 && window.scrollY < bottomOffset;
}

function handleEscape(event) {
    if (event.key === 'Escape') {
        isMobileMenuOpen.value = false;
    }
}

onMounted(() => {
    window.addEventListener('keydown', handleEscape);
    window.addEventListener('scroll', handleLandingScroll, { passive: true });
    window.addEventListener('resize', handleLandingScroll, { passive: true });
    handleLandingScroll();

    sectionObserver = new IntersectionObserver((entries) => {
        entries.forEach((entry) => {
            if (entry.isIntersecting) {
                activeSection.value = entry.target.id;
            }
        });
    }, {
        threshold: 0.25,
        rootMargin: '-20% 0px -55% 0px',
    });

    sections.forEach(({ id }) => {
        const section = document.getElementById(id);

        if (section) {
            sectionObserver.observe(section);
        }
    });
});

onBeforeUnmount(() => {
    window.removeEventListener('keydown', handleEscape);
    window.removeEventListener('scroll', handleLandingScroll);
    window.removeEventListener('resize', handleLandingScroll);
    sectionObserver?.disconnect();
});
</script>

<template>
    <Head title="Gestor de eventos" />

    <div class="font-landing flex min-h-screen flex-col bg-surface-canvas text-ink-body antialiased selection:bg-brand-500 selection:text-white">
        <a href="#landing-main" class="sr-only focus:not-sr-only focus:fixed focus:left-4 focus:top-4 focus:z-[100] focus:rounded-xl focus:bg-ink-heading focus:px-4 focus:py-2.5 focus:text-sm focus:font-bold focus:text-white">
            Saltar al contenido
        </a>
        <!-- HEADER & NAVIGATION -->
        <header class="sticky top-0 z-50 w-full border-b border-slate-200/80 bg-white/85 backdrop-blur-md transition-all">
            <div class="mx-auto flex h-18 max-w-7xl items-center justify-between px-4 py-3.5 sm:px-6 lg:px-8">
                <Link href="/" class="group flex items-center gap-3">
                    <div class="h-9 w-9 shrink-0 overflow-hidden rounded-xl bg-brand-900 shadow-sm ring-1 ring-slate-900/10 transition-transform group-hover:scale-105">
                        <img :src="'/references/LogoBigBitByte.png'" alt="Logo de Bigbitbyte" width="36" height="36" class="h-full w-full object-cover">
                    </div>
                    <div class="flex flex-col">
                        <span class="whitespace-nowrap text-lg leading-none font-bold tracking-tight text-ink-heading">Bigbitbyte</span>
                        <span class="mt-0.5 whitespace-nowrap text-[11px] leading-none font-semibold tracking-wide text-brand-600">Gestor de eventos</span>
                    </div>
                </Link>

                <nav class="hidden items-center gap-8 text-sm font-semibold text-ink-body lg:flex" aria-label="Secciones de la página">
                    <a v-for="section in sections" :key="section.id" :href="`#${section.id}`" class="whitespace-nowrap transition-colors hover:text-brand-600" :class="navClass(section.id)">{{ section.label }}</a>
                </nav>

                <div class="flex items-center gap-2 sm:gap-3">
                    <template v-if="isAuthenticated">
                        <Link
                            href="/events"
                            class="hidden whitespace-nowrap px-2 py-1.5 text-sm font-semibold text-ink-heading transition-colors hover:text-brand-600 sm:inline-block"
                        >
                            Mis Eventos
                        </Link>
                        <Link
                            href="/events/create"
                            class="hidden items-center justify-center rounded-full bg-brand-600 px-5 py-2.5 text-sm font-semibold whitespace-nowrap text-white shadow-pill transition-all duration-200 hover:bg-brand-700 hover:shadow-lg active:scale-95 sm:inline-flex"
                        >
                            Crear Evento
                        </Link>
                    </template>
                    <template v-else>
                        <Link
                            href="/login"
                            class="hidden whitespace-nowrap px-2 py-1.5 text-sm font-semibold text-ink-heading transition-colors hover:text-brand-600 sm:inline-block"
                        >
                            Iniciar Sesión
                        </Link>
                        <Link
                            href="/register"
                            class="hidden items-center justify-center rounded-full bg-brand-600 px-5 py-2.5 text-sm font-semibold whitespace-nowrap text-white shadow-pill transition-all duration-200 hover:bg-brand-700 hover:shadow-lg active:scale-95 sm:inline-flex"
                        >
                            Comenzar Ahora
                        </Link>
                    </template>
                    <button
                        type="button"
                        class="grid size-10 place-items-center rounded-xl text-ink-heading transition hover:bg-slate-100 focus:outline-none focus:ring-4 focus:ring-brand-100 lg:hidden"
                        :aria-expanded="isMobileMenuOpen"
                        aria-controls="landing-mobile-navigation"
                        :aria-label="isMobileMenuOpen ? 'Cerrar menú de navegación' : 'Abrir menú de navegación'"
                        @click="isMobileMenuOpen = !isMobileMenuOpen"
                    >
                        <AppIcon :name="isMobileMenuOpen ? 'x' : 'menu'" :size="22" />
                    </button>
                </div>
            </div>

            <Transition name="menu">
                <nav v-if="isMobileMenuOpen" id="landing-mobile-navigation" class="border-t border-slate-200/80 bg-white px-4 py-4 shadow-xl shadow-slate-900/5 lg:hidden" aria-label="Navegación pública móvil">
                    <div class="grid gap-1">
                        <a v-for="section in sections" :key="section.id" :href="`#${section.id}`" class="rounded-xl px-3 py-3 text-sm font-semibold transition hover:bg-slate-50 hover:text-brand-600" :class="navClass(section.id)" @click="isMobileMenuOpen = false">{{ section.label }}</a>
                    </div>
                    <div class="mt-3 grid gap-2 border-t border-slate-100 pt-3">
                        <template v-if="isAuthenticated">
                            <Link href="/events" class="flex items-center justify-center rounded-xl border border-slate-200 px-4 py-3 text-sm font-semibold text-ink-heading" @click="isMobileMenuOpen = false">Mis Eventos</Link>
                            <Link href="/events/create" class="flex items-center justify-center rounded-xl bg-brand-600 px-4 py-3 text-sm font-bold text-white shadow-pill" @click="isMobileMenuOpen = false">Crear Evento</Link>
                        </template>
                        <template v-else>
                            <Link href="/login" class="flex items-center justify-center rounded-xl border border-slate-200 px-4 py-3 text-sm font-semibold text-ink-heading" @click="isMobileMenuOpen = false">Iniciar Sesión</Link>
                            <Link href="/register" class="flex items-center justify-center rounded-xl bg-brand-600 px-4 py-3 text-sm font-bold text-white shadow-pill" @click="isMobileMenuOpen = false">Comenzar Ahora</Link>
                        </template>
                    </div>
                </nav>
            </Transition>
        </header>

        <main id="landing-main" class="grow" tabindex="-1">
            <!-- HERO SECTION -->
            <section id="producto" class="loom-gradient-bg relative overflow-hidden pt-12 pb-20 sm:pt-16 sm:pb-28">
                <div class="mx-auto flex max-w-5xl flex-col items-center px-4 text-center sm:px-6 lg:px-8">
                    <h1 class="animate-fade-up max-w-4xl text-4xl leading-[1.1] font-bold tracking-tight text-ink-heading sm:text-6xl lg:text-7xl">
                        Organizar eventos inolvidables ahora es tan simple como hacer clic.
                    </h1>

                    <p class="animate-fade-up mt-6 max-w-2xl text-lg leading-relaxed font-normal text-ink-body sm:text-xl" style="animation-delay: 70ms">
                        Desde croquis 2D interactivos y pases digitales con QR hasta control de presupuesto y catálogo de proveedores. Todo en un solo lugar.
                    </p>

                    <div class="animate-fade-up mt-8 flex w-full flex-col items-center justify-center gap-3 sm:mt-10 sm:w-auto sm:flex-row sm:gap-4" style="animation-delay: 140ms">
                        <Link
                            :href="registerOrDashboardHref"
                            class="btn-sheen inline-flex w-full items-center justify-center rounded-full bg-brand-600 px-8 py-4 text-base font-bold text-white shadow-pill transition-all hover:-translate-y-0.5 hover:bg-brand-700 hover:shadow-xl active:translate-y-0 active:scale-95 sm:w-auto"
                        >
                            {{ isAuthenticated ? 'Ir a mis eventos' : 'Comenzar gratis sin tarjeta' }}
                        </Link>
                        <a href="#sistema" class="inline-flex w-full items-center justify-center gap-2 rounded-full border border-slate-200 bg-white px-8 py-4 text-base font-bold text-ink-heading transition-all hover:-translate-y-0.5 hover:border-brand-200 hover:text-brand-700 active:translate-y-0 sm:w-auto">
                            Ver el sistema
                            <AppIcon name="chevron-down" :size="18" />
                        </a>
                    </div>

                    <p class="animate-fade-up mt-4 text-sm text-ink-muted" style="animation-delay: 180ms">
                        ¿Quieres tocarlo antes? <Link href="/demo" class="font-semibold text-brand-700 underline">Prueba la demostración sin registrarte</Link>
                    </p>

                    <div class="mt-6 flex flex-wrap items-center justify-center gap-2 text-xs text-ink-muted sm:text-sm">
                        <span class="inline-flex items-center gap-1.5 rounded-full border border-emerald-100 bg-emerald-50 px-3 py-1.5 font-semibold text-emerald-700 animate-pop-in">
                            <AppIcon name="check" :size="13" />
                            Sin compromisos forzosos
                        </span>
                        <span class="inline-flex items-center gap-1.5 rounded-full border border-blue-100 bg-blue-50 px-3 py-1.5 font-semibold text-blue-700 animate-pop-in" style="animation-delay: 80ms">
                            <AppIcon name="clock" :size="13" />
                            Empieza gratis
                        </span>
                        <span class="inline-flex items-center gap-1.5 rounded-full border border-violet-100 bg-violet-50 px-3 py-1.5 font-semibold text-violet-700 animate-pop-in" style="animation-delay: 160ms">
                            <AppIcon name="users" :size="13" />
                            Para planificadores y salones
                        </span>
                    </div>

                    <!-- CAPTURAS REALES DEL SISTEMA -->
                    <div class="animate-fade-up relative mt-14 w-full max-w-5xl sm:mt-16" style="animation-delay: 220ms">
                        <div class="animate-soft-pulse absolute -inset-1.5 rounded-3xl bg-gradient-to-r from-brand-500/25 to-violet-500/20 blur-2xl" aria-hidden="true"></div>

                        <div class="relative overflow-hidden rounded-2xl border border-slate-200/90 bg-white shadow-loom-lg sm:mr-16 sm:rounded-3xl">
                            <div class="flex items-center gap-2 border-b border-slate-200/80 bg-slate-50 px-4 py-3" aria-hidden="true">
                                <span class="size-3 rounded-full bg-rose-400"></span>
                                <span class="size-3 rounded-full bg-amber-400"></span>
                                <span class="size-3 rounded-full bg-emerald-400"></span>
                            </div>
                            <img
                                :src="'/images/landing/salon.webp'"
                                alt="Plano 2D del salón en el sistema, con escenario, mesas por categoría y sillas ocupadas."
                                width="1600"
                                height="1000"
                                fetchpriority="high"
                                class="block h-auto w-full"
                            >
                        </div>

                        <div class="absolute -right-1 -bottom-10 hidden w-44 sm:block lg:w-56" aria-hidden="true">
                            <div class="animate-float overflow-hidden rounded-[2rem] border-[6px] border-slate-900 bg-slate-900 shadow-2xl">
                                <img :src="'/images/landing/invitacion.webp'" alt="" width="780" height="1688" class="block h-auto w-full rounded-[1.6rem]">
                            </div>
                        </div>
                    </div>
                </div>
            </section>

            <!-- SOCIAL PROOF / STATS STRIP -->
            <section aria-label="Cifras del servicio" class="border-y border-slate-200/80 bg-white py-8 sm:py-10">
                <div v-reveal class="mx-auto max-w-7xl px-4 text-center sm:px-6 lg:px-8">
                    <p class="mb-6 text-xs font-bold tracking-widest text-ink-muted uppercase sm:text-sm">
                        Lo que incluye cada evento
                    </p>
                    <div class="mx-auto grid max-w-4xl grid-cols-2 items-center justify-center gap-6 sm:gap-8 md:grid-cols-4">
                        <div class="flex flex-col items-center rounded-xl border border-slate-100 bg-slate-50/60 p-3">
                            <span class="whitespace-nowrap text-2xl font-bold tracking-tight text-ink-heading sm:text-3xl"><AnimatedNumber :value="freeGuestLimit" /></span>
                            <span class="mt-1 text-xs font-medium text-ink-muted">Invitados en el plan gratuito</span>
                        </div>
                        <div class="flex flex-col items-center rounded-xl border border-slate-100 bg-slate-50/60 p-3">
                            <span class="whitespace-nowrap text-2xl font-bold tracking-tight text-brand-600 sm:text-3xl"><AnimatedNumber :value="maxGuestLimit" /></span>
                            <span class="mt-1 text-xs font-medium text-ink-muted">Invitados en el plan Avanzado</span>
                        </div>
                        <div class="flex flex-col items-center rounded-xl border border-slate-100 bg-slate-50/60 p-3">
                            <span class="whitespace-nowrap text-2xl font-bold tracking-tight text-emerald-600 sm:text-3xl"><AnimatedNumber :value="6" suffix=" meses" /></span>
                            <span class="mt-1 text-xs font-medium text-ink-muted">De anticipación máxima</span>
                        </div>
                        <div class="flex flex-col items-center rounded-xl border border-slate-100 bg-slate-50/60 p-3">
                            <span class="whitespace-nowrap text-2xl font-bold tracking-tight text-violet-600 sm:text-3xl"><AnimatedNumber :value="15" suffix=" días" /></span>
                            <span class="mt-1 text-xs font-medium text-ink-muted">Para consultar eventos pasados</span>
                        </div>
                    </div>
                </div>
            </section>

            <!-- RECORRIDO POR EL SISTEMA -->
            <section id="sistema" class="bg-white py-20 sm:py-28">
                <div class="mx-auto max-w-5xl px-4 sm:px-6 lg:px-8">
                    <div v-reveal class="mx-auto mb-10 max-w-3xl text-center">
                        <span class="rounded-full border border-brand-100 bg-brand-50 px-3.5 py-1 text-xs font-bold tracking-wider text-brand-600 uppercase sm:text-sm">
                            El sistema por dentro
                        </span>
                        <h2 class="mt-4 text-3xl font-bold tracking-tight text-ink-heading sm:text-5xl">Así se ve organizar tu evento</h2>
                        <p class="mt-4 text-base leading-relaxed text-ink-muted sm:text-lg">Recorre las pantallas que usarás. Haz clic en una captura para verla en grande.</p>
                    </div>
                    <div v-reveal="{ delay: 80 }">
                        <LandingShowcase />
                    </div>
                </div>
            </section>

            <!-- VIDEO: solo aparece cuando hay un video configurado -->
            <section v-if="videoUrl" class="border-t border-slate-200/80 bg-white py-20 sm:py-24">
                <div class="mx-auto max-w-4xl px-4 sm:px-6 lg:px-8">
                    <h2 v-reveal class="mb-10 text-center text-3xl font-bold tracking-tight text-ink-heading sm:text-5xl">Míralo en acción</h2>
                    <video :src="videoUrl" controls preload="metadata" playsinline class="aspect-video w-full rounded-3xl border border-slate-200 bg-slate-900 shadow-loom-lg"></video>
                </div>
            </section>

            <!-- INVITACIÓN EN EL CELULAR -->
            <section class="overflow-hidden border-t border-slate-200/80 bg-surface-canvas py-20 sm:py-24">
                <div class="mx-auto grid max-w-5xl items-center gap-12 px-4 sm:px-6 md:grid-cols-[1fr_auto] lg:px-8">
                    <div>
                        <div v-reveal>
                            <span class="rounded-full border border-emerald-100 bg-emerald-50 px-3.5 py-1 text-xs font-bold tracking-wider text-emerald-700 uppercase sm:text-sm">Para tus invitados</span>
                            <h2 class="mt-4 text-3xl font-bold tracking-tight text-ink-heading sm:text-5xl">Una invitación fácil de responder</h2>
                        </div>
                        <ul class="mt-8 space-y-5">
                            <li v-for="(item, index) in invitationHighlights" :key="item.title" v-reveal="{ delay: 90 * (index + 1) }" class="flex gap-4">
                                <span class="grid size-11 shrink-0 place-items-center rounded-xl border border-brand-100 bg-brand-50 text-brand-600"><AppIcon :name="item.icon" :size="20" /></span>
                                <span>
                                    <span class="block text-base font-bold text-ink-heading">{{ item.title }}</span>
                                    <span class="mt-1 block text-sm leading-6 text-ink-body">{{ item.text }}</span>
                                </span>
                            </li>
                        </ul>
                    </div>
                    <figure v-reveal="{ delay: 120 }" class="mx-auto w-64 sm:w-72">
                        <div class="overflow-hidden rounded-[2.5rem] border-8 border-slate-900 bg-slate-900 shadow-2xl">
                            <img
                                :src="'/images/landing/invitacion.webp'"
                                alt="Invitación personal de un evento de demostración abierta en un celular."
                                width="780"
                                height="1688"
                                loading="lazy"
                                decoding="async"
                                class="block h-auto w-full rounded-[2rem]"
                            >
                        </div>
                        <figcaption class="mt-3 text-center text-xs text-ink-muted">Captura real con datos de demostración</figcaption>
                    </figure>
                </div>
            </section>

            <!-- TIPOS DE EVENTO E INVITACIONES DE EJEMPLO -->
            <section id="eventos" class="border-t border-slate-200/80 bg-white py-20 sm:py-24">
                <div class="mx-auto max-w-5xl px-4 sm:px-6 lg:px-8">
                    <div v-reveal class="mx-auto mb-10 max-w-3xl text-center">
                        <h2 class="text-3xl font-bold tracking-tight text-ink-heading sm:text-5xl">Para el evento que vas a organizar</h2>
                        <p class="mt-4 text-base text-ink-muted sm:text-lg">Elige el tipo y mira cómo te ayuda.</p>
                    </div>
                    <LandingEventTypes :types="eventTypes" />
                </div>
            </section>

            <!-- MODULOS / BENTO GRID -->
            <section id="modulos" class="bg-slate-50 py-20 sm:py-28">
                <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
                    <div v-reveal class="mx-auto mb-16 max-w-3xl text-center">
                        <span class="rounded-full border border-brand-100 bg-brand-50 px-3.5 py-1 text-xs font-bold tracking-wider text-brand-600 uppercase sm:text-sm">
                            Ecosistema Modular Integrado
                        </span>
                        <h2 class="mt-4 text-3xl font-bold tracking-tight text-ink-heading sm:text-5xl">
                            Diseñado para cada etapa de tu banquete o festejo
                        </h2>
                        <p class="mt-4 text-base leading-relaxed text-ink-muted sm:text-lg">
                            Herramientas autónomas y perfectamente sincronizadas para planificadores, recepciones y coordinadores que exigen control milimétrico.
                        </p>
                    </div>

                    <div v-reveal="{ delay: 80 }" class="grid grid-cols-1 gap-6 sm:gap-8 md:grid-cols-3">
                        <!-- MODULO 1 -->
                        <div class="group flex flex-col justify-between rounded-3xl border border-slate-200 bg-white p-7 shadow-sm transition-all duration-300 hover:shadow-loom sm:p-8">
                            <div>
                                <div class="mb-6 flex h-12 w-12 items-center justify-center rounded-2xl border border-brand-100 bg-brand-50 text-brand-600 transition-transform group-hover:scale-110">
                                    <AppIcon name="layout-grid" :size="24" />
                                </div>
                                <span class="text-[11px] font-bold tracking-wider text-brand-600 uppercase">Módulo 01</span>
                                <h3 class="mt-1 mb-3 text-xl font-bold text-ink-heading">Dashboard Ejecutivo &amp; Folios Auditables</h3>
                                <p class="text-sm leading-relaxed text-ink-body">
                                    Panel centralizado con folio por evento (<span class="font-mono text-xs font-bold text-brand-600">EVT-XXXXXX</span>) y bitácora de movimientos en el plan Avanzado.
                                </p>
                            </div>
                            <div class="mt-6 flex items-center justify-between border-t border-slate-100 pt-4 text-xs font-bold text-brand-600">
                                <span>Control Consolidado</span>
                                <AppIcon name="arrow-right" :size="16" />
                            </div>
                        </div>

                        <!-- MODULO 2 -->
                        <div class="group flex flex-col justify-between rounded-3xl border border-slate-200 bg-white p-7 shadow-sm transition-all duration-300 hover:shadow-loom sm:p-8">
                            <div>
                                <div class="mb-6 flex h-12 w-12 items-center justify-center rounded-2xl border border-brand-100 bg-brand-50 text-brand-600 transition-transform group-hover:scale-110">
                                    <AppIcon name="users" :size="24" />
                                </div>
                                <span class="text-[11px] font-bold tracking-wider text-brand-600 uppercase">Módulo 02</span>
                                <h3 class="mt-1 mb-3 text-xl font-bold text-ink-heading">Padrón &amp; Priorización Inteligente</h3>
                                <p class="text-sm leading-relaxed text-ink-body">
                                    Segmentación estratégica con paleta de prioridades (Familia, Amigos, Trabajo y General). Confirmación de asistencia desde el celular.
                                </p>
                            </div>
                            <div class="mt-6 flex items-center gap-2 border-t border-slate-100 pt-4">
                                <span class="h-3 w-3 rounded-full bg-priority-family" title="Familia"></span>
                                <span class="h-3 w-3 rounded-full bg-priority-friends" title="Amigos"></span>
                                <span class="h-3 w-3 rounded-full bg-priority-work" title="Trabajo"></span>
                                <span class="h-3 w-3 rounded-full bg-priority-general" title="General"></span>
                                <span class="ml-2 text-xs font-semibold text-ink-muted">Asignación cromática</span>
                            </div>
                        </div>

                        <!-- MODULO 3 -->
                        <div class="group flex flex-col justify-between rounded-3xl border border-slate-200 bg-white p-7 shadow-sm transition-all duration-300 hover:shadow-loom sm:p-8">
                            <div>
                                <div class="mb-6 flex h-12 w-12 items-center justify-center rounded-2xl border border-brand-100 bg-brand-50 text-brand-600 transition-transform group-hover:scale-110">
                                    <AppIcon name="layout-grid" :size="24" />
                                </div>
                                <span class="text-[11px] font-bold tracking-wider text-brand-600 uppercase">Módulo 03</span>
                                <h3 class="mt-1 mb-3 text-xl font-bold text-ink-heading">Diseñador 2D &amp; Croquis de Salón</h3>
                                <p class="text-sm leading-relaxed text-ink-body">
                                    Editor espacial interactivo sobre cuadrícula de 18px. Distribución milimétrica de mesas redondas o rectangulares sin colisiones entre comensales.
                                </p>
                            </div>
                            <div class="mt-6 flex items-center justify-between border-t border-slate-100 pt-4 text-xs font-bold text-brand-600">
                                <span>Mapeo Asiento por Asiento</span>
                                <AppIcon name="check" :size="16" />
                            </div>
                        </div>

                        <!-- MODULO 4 -->
                        <div class="group grid grid-cols-1 overflow-hidden rounded-3xl border border-slate-200 bg-white shadow-sm transition-all duration-300 hover:shadow-loom sm:grid-cols-12 md:col-span-2">
                            <div class="flex flex-col justify-between p-7 sm:col-span-7 sm:p-9">
                                <div>
                                    <div class="mb-6 flex h-12 w-12 items-center justify-center rounded-2xl border border-brand-100 bg-brand-50 text-brand-600 transition-transform group-hover:scale-110">
                                        <AppIcon name="qr-code" :size="24" />
                                    </div>
                                    <span class="text-[11px] font-bold tracking-wider text-brand-600 uppercase">Módulo 04 • Destacado</span>
                                    <h3 class="mt-1 mb-3 text-2xl font-bold text-ink-heading">Control de Acceso &amp; Acreditación Digital QR</h3>
                                    <p class="text-sm leading-relaxed text-ink-body">
                                        Pases individuales que compartes por correo o enlace. Cada invitado consulta su mesa y silla, y el día del evento registras quién asistió, sin listas en papel.
                                    </p>
                                </div>
                                <div class="mt-6 flex flex-wrap items-center gap-4 border-t border-slate-100 pt-4">
                                    <span class="inline-flex items-center gap-1.5 rounded-full border border-emerald-200 bg-emerald-50 px-3 py-1 text-xs font-bold text-emerald-700">
                                        <AppIcon name="check" :size="14" /> Registro de asistencia
                                    </span>
                                </div>
                            </div>
                            <div class="relative min-h-[260px] overflow-hidden bg-slate-100 sm:col-span-5">
                                <img
                                    :src="'/images/landing/qr.webp'"
                                    alt="Código QR del evento dentro del sistema."
                                    width="1600"
                                    height="1000"
                                    loading="lazy"
                                    decoding="async"
                                    class="absolute inset-0 h-full w-full object-cover object-center transition-transform duration-500 group-hover:scale-105"
                                >
                            </div>
                        </div>

                        <!-- MODULO 5 -->
                        <div class="group flex flex-col justify-between rounded-3xl border border-slate-200 bg-white p-7 shadow-sm transition-all duration-300 hover:shadow-loom sm:p-8">
                            <div>
                                <div class="mb-6 flex h-12 w-12 items-center justify-center rounded-2xl border border-brand-100 bg-brand-50 text-brand-600 transition-transform group-hover:scale-110">
                                    <AppIcon name="wallet" :size="24" />
                                </div>
                                <span class="text-[11px] font-bold tracking-wider text-brand-600 uppercase">Módulo 05</span>
                                <h3 class="mt-1 mb-3 text-xl font-bold text-ink-heading">Presupuesto &amp; Seguimiento</h3>
                                <p class="text-sm leading-relaxed text-ink-body">
                                    Define tu presupuesto, elige un paquete que quepa en él y da seguimiento a cada proveedor: banquete, sonido, pista, repostería o salón.
                                </p>
                            </div>
                            <div class="mt-6 flex items-center justify-end border-t border-slate-100 pt-4 text-xs font-bold text-brand-600">
                                <AppIcon name="chart" :size="16" />
                            </div>
                        </div>

                        <!-- MODULO 6 -->
                        <div class="group flex flex-col justify-between rounded-3xl border border-slate-200 bg-white p-7 shadow-sm transition-all duration-300 hover:shadow-loom sm:p-8">
                            <div>
                                <div class="mb-6 flex h-12 w-12 items-center justify-center rounded-2xl border border-brand-100 bg-brand-50 text-brand-600 transition-transform group-hover:scale-110">
                                    <AppIcon name="building" :size="24" />
                                </div>
                                <span class="text-[11px] font-bold tracking-wider text-brand-600 uppercase">Módulo 06</span>
                                <h3 class="mt-1 mb-3 text-xl font-bold text-ink-heading">Catálogo de Proveedores y Paquetes</h3>
                                <p class="text-sm leading-relaxed text-ink-body">
                                    Catálogo de proveedores y paquetes, con 10% de descuento en los planes Intermedio y Avanzado.
                                </p>
                            </div>
                            <div class="mt-6 flex items-center justify-between border-t border-slate-100 pt-4 text-xs font-bold text-brand-600">
                                <span>10% desde plan Intermedio</span>
                                <AppIcon name="shield" :size="16" />
                            </div>
                        </div>

                        <!-- MODULO 7 -->
                        <div class="group flex flex-col justify-between rounded-3xl border border-slate-200 bg-white p-7 shadow-sm transition-all duration-300 hover:shadow-loom sm:p-8 md:col-span-2">
                            <div>
                                <div class="mb-6 flex h-12 w-12 items-center justify-center rounded-2xl border border-brand-100 bg-brand-50 text-brand-600 transition-transform group-hover:scale-110">
                                    <AppIcon name="image" :size="24" />
                                </div>
                                <span class="text-[11px] font-bold tracking-wider text-brand-600 uppercase">Módulo 07</span>
                                <h3 class="mt-1 mb-3 text-2xl font-bold text-ink-heading">Álbum Digital &amp; Evidencias en Vivo</h3>
                                <p class="max-w-2xl text-sm leading-relaxed text-ink-body">
                                    Álbum compartido del plan Avanzado: tú y tus invitados suben hasta 200 fotos desde el celular el día del evento y al día siguiente.
                                </p>
                            </div>
                            <div class="mt-6 flex items-center justify-between border-t border-slate-100 pt-4 text-xs font-bold text-brand-600">
                                <span>Disponible 15 días tras el evento</span>
                                <span class="inline-flex items-center gap-1 font-semibold text-slate-500">Descarga masiva en 1 clic</span>
                            </div>
                        </div>
                    </div>
                </div>
            </section>

            <!-- HOW IT WORKS -->
            <section class="relative overflow-hidden border-t border-slate-200/80 bg-white py-20 sm:py-28">
                <div class="pointer-events-none absolute left-1/2 top-1/2 h-80 w-80 -translate-x-1/2 -translate-y-1/2 rounded-full bg-brand-100/40 blur-3xl"></div>
                <div class="relative mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
                    <div v-reveal class="mx-auto max-w-3xl text-center">
                        <span class="rounded-full border border-emerald-100 bg-emerald-50 px-3.5 py-1 text-xs font-bold tracking-wider text-emerald-700 uppercase sm:text-sm">Así de simple</span>
                        <h2 class="mt-4 text-3xl font-bold tracking-tight text-ink-heading sm:text-5xl">De la idea a la recepción en cuatro pasos</h2>
                        <p class="mt-4 text-base text-ink-muted sm:text-lg">Configura tu evento, comparte accesos y controla cada detalle desde un mismo panel.</p>
                    </div>

                    <div v-reveal="{ delay: 80 }" class="relative mt-14 grid gap-8 md:grid-cols-2 xl:grid-cols-4">
                        <div class="pointer-events-none absolute left-[12%] right-[12%] top-9 hidden h-px bg-gradient-to-r from-brand-200 via-violet-200 to-emerald-200 xl:block"></div>
                        <article class="relative rounded-3xl border border-slate-200 bg-white p-7 shadow-sm transition-all duration-300 hover:-translate-y-1 hover:border-brand-200 hover:shadow-xl">
                            <span class="grid size-16 place-items-center rounded-2xl bg-brand-600 text-white shadow-lg shadow-brand-600/20">
                                <AppIcon name="calendar" :size="27" :stroke-width="1.8" />
                            </span>
                            <span class="absolute right-6 top-6 text-4xl font-bold text-slate-100">01</span>
                            <h3 class="mt-6 text-xl font-bold text-ink-heading">Crea el evento</h3>
                            <p class="mt-2 text-sm leading-6 text-ink-muted">Define nombre, fecha e invitados. Empiezas gratis y el sistema te guía con un resumen de avance.</p>
                        </article>
                        <article class="relative rounded-3xl border border-slate-200 bg-white p-7 shadow-sm transition-all duration-300 hover:-translate-y-1 hover:border-violet-200 hover:shadow-xl">
                            <span class="grid size-16 place-items-center rounded-2xl bg-violet-600 text-white shadow-lg shadow-violet-600/20">
                                <AppIcon name="layout-grid" :size="27" :stroke-width="1.8" />
                            </span>
                            <span class="absolute right-6 top-6 text-4xl font-bold text-slate-100">02</span>
                            <h3 class="mt-6 text-xl font-bold text-ink-heading">Acomoda el salón</h3>
                            <p class="mt-2 text-sm leading-6 text-ink-muted">Arrastra mesas y espacios en el croquis 2D, desde el plan Básico.</p>
                        </article>
                        <article class="relative rounded-3xl border border-slate-200 bg-white p-7 shadow-sm transition-all duration-300 hover:-translate-y-1 hover:border-amber-200 hover:shadow-xl">
                            <span class="grid size-16 place-items-center rounded-2xl bg-amber-700 text-white shadow-lg shadow-amber-700/20">
                                <AppIcon name="mail" :size="27" :stroke-width="1.8" />
                            </span>
                            <span class="absolute right-6 top-6 text-4xl font-bold text-slate-100">03</span>
                            <h3 class="mt-6 text-xl font-bold text-ink-heading">Invita</h3>
                            <p class="mt-2 text-sm leading-6 text-ink-muted">Comparte el enlace de cada invitado o de una categoría; cada quien confirma y recibe su pase QR.</p>
                        </article>
                        <article class="relative rounded-3xl border border-slate-200 bg-white p-7 shadow-sm transition-all duration-300 hover:-translate-y-1 hover:border-emerald-200 hover:shadow-xl">
                            <span class="grid size-16 place-items-center rounded-2xl bg-emerald-600 text-white shadow-lg shadow-emerald-600/20">
                                <AppIcon name="chart" :size="27" :stroke-width="1.8" />
                            </span>
                            <span class="absolute right-6 top-6 text-4xl font-bold text-slate-100">04</span>
                            <h3 class="mt-6 text-xl font-bold text-ink-heading">Recibe y monitorea</h3>
                            <p class="mt-2 text-sm leading-6 text-ink-muted">Registra la asistencia, sigue las confirmaciones y revisa la ocupación del salón.</p>
                        </article>
                    </div>

                    <div v-reveal="{ delay: 120 }" class="mt-10 text-center">
                        <Link :href="registerOrDashboardHref" class="btn-sheen inline-flex items-center gap-2 rounded-full bg-slate-950 px-7 py-3.5 text-sm font-bold text-white transition-all hover:-translate-y-0.5 hover:bg-slate-800 active:translate-y-0">
                            {{ isAuthenticated ? 'Ir a mi panel' : 'Empezar ahora' }}
                            <AppIcon name="arrow-right" :size="16" />
                        </Link>
                    </div>
                </div>
            </section>

            <!-- PLANES Y PRECIOS -->
            <section id="precios" class="border-t border-slate-200/80 bg-white py-20 sm:py-28">
                <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
                    <div v-reveal class="mx-auto mb-14 max-w-2xl text-center">
                        <span class="rounded-full border border-brand-100 bg-brand-50 px-3.5 py-1 text-xs font-bold tracking-wider text-brand-600 uppercase sm:text-sm">
                            Inversión Transparente
                        </span>
                        <h2 class="mt-4 text-3xl font-bold tracking-tight text-ink-heading sm:text-5xl">
                            Planes adaptados a tu escala
                        </h2>
                        <p class="mt-4 text-base text-ink-muted sm:text-lg">
                            Tarifas claras en Moneda Nacional ($ MXN). Sin comisiones ocultas ni sorpresas.
                        </p>
                    </div>

                    <div v-reveal="{ delay: 80 }" class="mx-auto grid max-w-7xl grid-cols-1 items-stretch gap-6 md:grid-cols-2 xl:grid-cols-4">
                        <div
                            v-for="plan in planCards"
                            :key="plan.slug"
                            class="relative flex flex-col justify-between rounded-3xl p-6 sm:p-7"
                            :class="plan.isHighlighted ? 'border-2 border-brand-600 bg-white shadow-loom-lg xl:-mt-4' : 'border border-slate-200 bg-surface-card shadow-sm transition-all hover:shadow-loom'"
                        >
                            <div v-if="plan.isHighlighted" class="absolute -top-3.5 left-1/2 -translate-x-1/2 rounded-full bg-brand-600 px-4 py-1 text-xs font-bold tracking-wider whitespace-nowrap text-white uppercase shadow-sm">
                                Recomendado
                            </div>
                            <div>
                                <div class="text-xs font-bold tracking-wider uppercase" :class="plan.isHighlighted ? 'text-brand-600' : 'text-ink-muted'">{{ plan.audience }}</div>
                                <h3 class="mt-1 text-xl font-bold text-ink-heading sm:text-2xl">Plan {{ plan.name }}</h3>
                                <p class="mt-2 text-sm text-ink-muted">{{ plan.description }}</p>
                                <div class="my-6">
                                    <div class="flex items-baseline gap-1">
                                        <span class="whitespace-nowrap text-3xl font-bold tracking-tight sm:text-4xl" :class="plan.isHighlighted ? 'text-brand-600' : 'text-ink-heading'">{{ plan.priceLabel }}</span>
                                        <span class="text-sm font-semibold text-ink-muted">MXN</span>
                                    </div>
                                    <div class="mt-2 inline-block rounded-md bg-brand-50 px-2.5 py-1 text-xs font-semibold text-brand-700">
                                        Capacidad: Hasta {{ plan.max_guests }} invitados
                                    </div>
                                </div>
                                <ul class="space-y-3 border-t border-slate-100 pt-4 text-sm text-ink-body">
                                    <li v-for="feature in plan.features" :key="feature" class="flex items-start gap-2.5">
                                        <AppIcon name="check" :size="18" class="shrink-0 text-brand-600" />
                                        <span>{{ feature }}</span>
                                    </li>
                                </ul>
                            </div>
                            <div class="mt-8 pt-4">
                                <Link
                                    :href="planActionHref"
                                    class="inline-flex w-full items-center justify-center rounded-full px-5 py-3.5 text-center text-sm font-bold transition-all"
                                    :class="plan.isHighlighted ? 'btn-sheen bg-brand-600 text-white shadow-pill hover:-translate-y-0.5 hover:bg-brand-700' : 'bg-slate-900 text-white hover:bg-slate-800'"
                                >
                                    {{ plan.price ? `Elegir ${plan.name}` : 'Empezar gratis' }}
                                </Link>
                            </div>
                        </div>
                    </div>

                    <div v-reveal class="mx-auto mt-16 max-w-6xl">
                        <LandingPlanAdvisor :plans="plans" />
                    </div>
                </div>
            </section>

            <!-- CASOS DE ÉXITO: solo aparece cuando hay casos reales autorizados -->
            <section v-if="cases.length" id="casos-de-exito" class="border-t border-slate-200/80 bg-surface-canvas py-20 sm:py-24">
                <div class="mx-auto max-w-6xl px-4 sm:px-6 lg:px-8">
                    <h2 v-reveal class="text-center text-3xl font-bold tracking-tight text-ink-heading sm:text-5xl">Casos de éxito</h2>
                    <div class="mt-12 grid gap-6 md:grid-cols-3">
                        <figure v-for="(item, index) in cases" :key="item.name" v-reveal="{ delay: 80 * index }" class="flex flex-col justify-between rounded-3xl border border-slate-200 bg-white p-7 shadow-sm">
                            <blockquote class="text-base leading-7 text-ink-body">“{{ item.quote }}”</blockquote>
                            <figcaption class="mt-6 border-t border-slate-100 pt-4">
                                <span class="block text-sm font-bold text-ink-heading">{{ item.name }}</span>
                                <span class="block text-xs text-ink-muted">{{ item.event }} · {{ item.result }}</span>
                            </figcaption>
                        </figure>
                    </div>
                </div>
            </section>

            <section id="faq" class="border-t border-slate-200/80 bg-white py-20 sm:py-24">
                <div class="mx-auto max-w-4xl px-4 sm:px-6 lg:px-8">
                    <div v-reveal class="mx-auto max-w-2xl text-center">
                        <span class="rounded-full border border-brand-100 bg-brand-50 px-3.5 py-1 text-xs font-bold tracking-wider text-brand-600 uppercase sm:text-sm">
                            Resolvemos tus dudas
                        </span>
                        <h2 class="mt-4 text-3xl font-bold tracking-tight text-ink-heading sm:text-5xl">Preguntas frecuentes</h2>
                        <p class="mt-4 text-base text-ink-muted sm:text-lg">Lo esencial antes de comenzar a organizar tu próximo evento.</p>
                    </div>

                    <div v-reveal="{ delay: 80 }" class="mt-10 divide-y divide-slate-200 overflow-hidden rounded-3xl border border-slate-200 bg-white shadow-sm">
                        <div v-for="(faq, index) in faqs" :key="faq.question">
                            <button
                                type="button"
                                class="flex w-full items-center justify-between gap-4 px-5 py-5 text-left transition hover:bg-slate-50 sm:px-7"
                                :aria-expanded="openFaq === index"
                                :aria-controls="`faq-panel-${index}`"
                                @click="toggleFaq(index)"
                            >
                                <span class="text-sm font-bold text-ink-heading sm:text-base">{{ faq.question }}</span>
                                <span class="grid size-8 shrink-0 place-items-center rounded-full bg-slate-100 text-slate-500 transition-transform duration-200" :class="{ 'rotate-180 bg-brand-50 text-brand-600': openFaq === index }">
                                    <AppIcon name="chevron-down" :size="16" />
                                </span>
                            </button>
                            <div :id="`faq-panel-${index}`" class="grid transition-all duration-300 ease-out" :class="openFaq === index ? 'grid-rows-[1fr] opacity-100' : 'grid-rows-[0fr] opacity-0'">
                                <div class="overflow-hidden">
                                    <p class="px-5 pb-5 text-sm leading-6 text-ink-body sm:px-7">{{ faq.answer }}</p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </section>

            <!-- QUIÉNES SOMOS -->
            <section id="nosotros" class="border-t border-slate-200/80 bg-surface-canvas py-20 sm:py-24">
                <div v-reveal class="mx-auto max-w-4xl px-4 text-center sm:px-6 lg:px-8">
                    <h2 class="text-3xl font-bold tracking-tight text-ink-heading sm:text-5xl">Quiénes somos</h2>
                    <p class="mx-auto mt-4 max-w-2xl text-base leading-relaxed text-ink-body sm:text-lg">En Bigbitbyte desarrollamos el Gestor de eventos para que invitados, salón, presupuesto y proveedores vivan en un mismo lugar.</p>
                    <ul v-if="team.length" class="mt-10 grid gap-4 sm:grid-cols-3">
                        <li v-for="member in team" :key="member.name" class="rounded-3xl border border-slate-200 bg-white p-6 shadow-sm">
                            <span class="block text-base font-bold text-ink-heading">{{ member.name }}</span>
                            <span class="mt-1 block text-sm text-ink-muted">{{ member.role }}</span>
                        </li>
                    </ul>
                    <div class="mt-8 flex flex-wrap justify-center gap-3 text-sm font-semibold">
                        <Link href="/novedades" class="inline-flex min-h-11 items-center rounded-full border border-slate-200 bg-white px-5 text-ink-heading hover:border-brand-200 hover:text-brand-700">Ver novedades</Link>
                        <Link href="/ayuda" class="inline-flex min-h-11 items-center rounded-full border border-slate-200 bg-white px-5 text-ink-heading hover:border-brand-200 hover:text-brand-700">Centro de ayuda</Link>
                    </div>
                </div>
            </section>

            <!-- CONTACTO -->
            <section id="contacto" class="scroll-mt-20 border-t border-slate-200/80 bg-white py-20 sm:py-24">
                <div class="mx-auto max-w-3xl px-4 sm:px-6 lg:px-8">
                    <div v-reveal class="mb-10 text-center">
                        <h2 class="text-3xl font-bold tracking-tight text-ink-heading sm:text-5xl">Hablemos de tu evento</h2>
                        <p class="mt-4 text-base text-ink-muted sm:text-lg">Escríbenos tus dudas sobre el sistema o los planes.</p>
                    </div>
                    <LandingContact :whatsapp="whatsapp" />
                </div>
            </section>

            <!-- BANNER FINAL CTA -->
            <section class="bg-surface-canvas py-16 sm:py-24">
                <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
                    <div v-reveal class="relative overflow-hidden rounded-3xl bg-gradient-to-br from-brand-900 via-brand-800 to-slate-900 p-10 text-white shadow-2xl sm:p-16 lg:p-20">
                        <div class="pointer-events-none absolute -top-24 -right-24 h-96 w-96 rounded-full bg-brand-500/20 blur-3xl"></div>
                        <div class="pointer-events-none absolute -bottom-24 -left-24 h-96 w-96 rounded-full bg-violet-500/20 blur-3xl"></div>

                        <div class="relative z-10 max-w-3xl">
                            <span class="mb-6 inline-flex items-center rounded-full bg-white/10 px-3.5 py-1 text-xs font-semibold tracking-wider text-white uppercase">
                                Empieza Gratis Hoy
                            </span>
                            <h2 class="text-3xl leading-tight font-bold tracking-tight sm:text-5xl">
                                Lleva tus eventos al siguiente nivel hoy mismo. Comienza en minutos.
                            </h2>
                            <p class="mt-5 max-w-2xl text-base leading-relaxed text-slate-300 sm:text-xl">
                                Deja atrás las listas de invitados desactualizadas: invitaciones, salón y presupuesto en un mismo lugar.
                            </p>
                            <div class="mt-8 flex flex-col items-stretch gap-4 sm:mt-10 sm:flex-row sm:items-center">
                                <Link
                                    :href="createEventHref"
                                    class="inline-flex items-center justify-center rounded-full bg-brand-500 px-8 py-4 text-base font-bold text-white shadow-lg transition-all hover:bg-brand-400 active:scale-95"
                                >
                                    Crear mi primer evento
                                </Link>
                                <a href="#sistema" class="inline-flex items-center justify-center rounded-full bg-white/10 px-7 py-4 text-base font-semibold text-white transition-all hover:bg-white/20 active:scale-95">
                                    Volver a ver el sistema
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            </section>

        </main>

        <Transition name="pop">
            <div v-if="showMobileCta" class="fixed inset-x-3 bottom-3 z-50 flex items-center gap-2 rounded-2xl border border-slate-200 bg-white/95 p-2 shadow-2xl shadow-slate-950/20 backdrop-blur sm:hidden" style="padding-bottom: max(0.5rem, env(safe-area-inset-bottom))">
                <Link :href="registerOrDashboardHref" class="inline-flex min-h-11 flex-1 items-center justify-center rounded-xl bg-brand-600 px-4 py-2.5 text-sm font-bold text-white active:scale-[.98]">
                    {{ isAuthenticated ? 'Mis eventos' : 'Comenzar gratis' }}
                </Link>
                <a href="#sistema" class="inline-flex min-h-11 items-center justify-center rounded-xl border border-slate-200 px-4 py-2.5 text-sm font-semibold text-slate-700 active:scale-[.98]">
                    Ver sistema
                </a>
            </div>
        </Transition>

        <!-- FOOTER -->
        <footer class="border-t border-slate-200/80 bg-white pt-16 pb-24">
            <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
                <div class="grid grid-cols-2 gap-8 border-b border-slate-200/80 pb-14 md:grid-cols-5 lg:gap-12">
                    <div class="col-span-2">
                        <div class="flex items-center gap-3">
                            <div class="size-8 overflow-hidden rounded-lg bg-brand-900">
                                <img :src="'/references/LogoBigBitByte.png'" alt="Logo de Bigbitbyte" width="32" height="32" class="h-full w-full object-cover">
                            </div>
                            <span class="text-lg font-bold tracking-tight text-ink-heading">Bigbitbyte</span>
                        </div>
                        <p class="mt-4 max-w-sm text-sm leading-relaxed text-ink-muted">
                            Gestor de eventos con invitados, croquis del salón, presupuesto y proveedores en un solo lugar.
                        </p>
                    </div>

                    <div>
                        <h4 class="mb-4 text-xs font-bold tracking-wider text-ink-heading uppercase">Producto</h4>
                        <ul class="space-y-2.5 text-sm font-medium text-ink-muted">
                            <li v-for="section in sections.slice(1)" :key="section.id"><a :href="`#${section.id}`" class="transition-colors hover:text-brand-600">{{ section.label }}</a></li>
                            <li><Link href="/demo" class="transition-colors hover:text-brand-600">Demostración</Link></li>
                            <li><Link href="/ayuda" class="transition-colors hover:text-brand-600">Ayuda</Link></li>
                            <li><Link href="/novedades" class="transition-colors hover:text-brand-600">Novedades</Link></li>
                        </ul>
                    </div>

                    <div>
                        <h4 class="mb-4 text-xs font-bold tracking-wider text-ink-heading uppercase">Cuenta</h4>
                        <ul class="space-y-2.5 text-sm font-medium text-ink-muted">
                            <li><Link :href="registerOrDashboardHref" class="transition-colors hover:text-brand-600">{{ isAuthenticated ? 'Mis eventos' : 'Crear cuenta' }}</Link></li>
                            <li v-if="!isAuthenticated"><Link href="/login" class="transition-colors hover:text-brand-600">Iniciar sesión</Link></li>
                            <li><a href="#contacto" class="transition-colors hover:text-brand-600">Contacto</a></li>
                        </ul>
                    </div>

                    <div>
                        <h4 class="mb-4 text-xs font-bold tracking-wider text-ink-heading uppercase">Legal</h4>
                        <ul class="space-y-2.5 text-sm font-medium text-ink-muted">
                            <li><Link href="/privacidad" class="transition-colors hover:text-brand-600">Aviso de privacidad</Link></li>
                            <li><Link href="/terminos" class="transition-colors hover:text-brand-600">Términos de servicio</Link></li>
                            <li><Link href="/nivel-de-servicio" class="transition-colors hover:text-brand-600">Nivel de servicio</Link></li>
                            <li><Link href="/seguridad" class="transition-colors hover:text-brand-600">Seguridad</Link></li>
                        </ul>
                    </div>
                </div>

                <div class="mt-8 text-center text-xs text-ink-muted sm:text-left">© 2026 Bigbitbyte · Gestor de eventos</div>
            </div>
        </footer>
    </div>
</template>
