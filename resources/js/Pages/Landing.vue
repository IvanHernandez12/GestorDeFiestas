<script setup>
/**
 * @empresa Bigbitbyte
 * @autor Ivan Hernandez Hinojosa
 * @creado 29/noviembre/2026
 * @descripción Página pública de bienvenida (landing page) para Gestor de Fiestas by BigBitByte.
 */

import { computed, onBeforeUnmount, onMounted, reactive, ref } from 'vue';
import { Head, Link, usePage } from '@inertiajs/vue3';

const page = usePage();
const isAuthenticated = computed(() => Boolean(page.props.auth?.user));
const registerOrDashboardHref = computed(() => (isAuthenticated.value ? '/events' : '/register'));
const planActionHref = computed(() => (isAuthenticated.value ? '/plans' : '/register'));
const createEventHref = computed(() => (isAuthenticated.value ? '/events/create' : '/register'));

const isDemoModalOpen = ref(false);
const demoSubmitted = ref(false);
const demoForm = reactive({
    name: '',
    email: '',
    eventType: 'Boda o Banquete Social',
});

function openDemoModal() {
    demoSubmitted.value = false;
    isDemoModalOpen.value = true;
}

function closeDemoModal() {
    isDemoModalOpen.value = false;
}

function submitDemoRequest() {
    demoSubmitted.value = true;
}

function handleEscape(event) {
    if (event.key === 'Escape' && isDemoModalOpen.value) {
        closeDemoModal();
    }
}

onMounted(() => {
    window.addEventListener('keydown', handleEscape);
});

onBeforeUnmount(() => {
    window.removeEventListener('keydown', handleEscape);
});
</script>

<template>
    <Head title="Gestor de Fiestas by BigBitByte | Plataforma SaaS para Gestión de Eventos" />

    <div class="font-landing flex min-h-screen flex-col bg-surface-canvas text-ink-body antialiased selection:bg-brand-500 selection:text-white">
        <!-- HEADER & NAVIGATION -->
        <header class="sticky top-0 z-50 w-full border-b border-slate-200/80 bg-white/85 backdrop-blur-md transition-all">
            <div class="mx-auto flex h-18 max-w-7xl items-center justify-between px-4 py-3.5 sm:px-6 lg:px-8">
                <Link href="/" class="group flex items-center gap-3">
                    <div class="h-9 w-9 shrink-0 overflow-hidden rounded-xl bg-brand-900 shadow-sm ring-1 ring-slate-900/10 transition-transform group-hover:scale-105">
                        <img :src="'/references/LogoBigBitByte.png'" alt="BigBitByte Logo" class="h-full w-full object-cover">
                    </div>
                    <div class="flex flex-col">
                        <span class="whitespace-nowrap text-lg leading-none font-extrabold tracking-tight text-ink-heading">Gestor de Fiestas</span>
                        <span class="mt-0.5 whitespace-nowrap text-[11px] leading-none font-semibold tracking-wide text-brand-600">by BigBitByte</span>
                    </div>
                </Link>

                <nav class="hidden items-center gap-8 text-sm font-semibold text-ink-body md:flex">
                    <a href="#producto" class="whitespace-nowrap transition-colors hover:text-brand-600">Producto</a>
                    <a href="#modulos" class="whitespace-nowrap transition-colors hover:text-brand-600">Módulos</a>
                    <a href="#precios" class="whitespace-nowrap transition-colors hover:text-brand-600">Planes y Precios</a>
                    <a href="#casos" class="whitespace-nowrap transition-colors hover:text-brand-600">Casos de Uso</a>
                    <a href="#empresas" class="whitespace-nowrap transition-colors hover:text-brand-600">Empresas</a>
                </nav>

                <div class="flex items-center gap-3 sm:gap-4">
                    <template v-if="isAuthenticated">
                        <Link
                            href="/events"
                            class="hidden whitespace-nowrap px-2 py-1.5 text-sm font-semibold text-ink-heading transition-colors hover:text-brand-600 sm:inline-block"
                        >
                            Mis Eventos
                        </Link>
                        <Link
                            href="/events/create"
                            class="inline-flex items-center justify-center rounded-full bg-brand-600 px-5 py-2.5 text-sm font-semibold whitespace-nowrap text-white shadow-pill transition-all duration-200 hover:bg-brand-700 hover:shadow-lg active:scale-95"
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
                            class="inline-flex items-center justify-center rounded-full bg-brand-600 px-5 py-2.5 text-sm font-semibold whitespace-nowrap text-white shadow-pill transition-all duration-200 hover:bg-brand-700 hover:shadow-lg active:scale-95"
                        >
                            Comenzar Ahora
                        </Link>
                    </template>
                </div>
            </div>
        </header>

        <main class="grow">
            <!-- HERO SECTION -->
            <section id="producto" class="loom-gradient-bg relative overflow-hidden pt-12 pb-20 sm:pt-16 sm:pb-28">
                <div class="mx-auto flex max-w-5xl flex-col items-center px-4 text-center sm:px-6 lg:px-8">
                    <h1 class="max-w-4xl text-4xl leading-[1.1] font-extrabold tracking-tight text-ink-heading sm:text-6xl lg:text-7xl">
                        Organizar eventos inolvidables ahora es tan simple como hacer clic.
                    </h1>

                    <p class="mt-6 max-w-2xl text-lg leading-relaxed font-normal text-ink-body sm:text-xl">
                        Desde croquis 2D interactivos y pases digitales con QR hasta presupuestos auditables y marketplace de proveedores. Todo en un solo lugar.
                    </p>

                    <div class="mt-8 flex w-full flex-col items-center justify-center gap-3 sm:mt-10 sm:w-auto sm:flex-row sm:gap-4">
                        <Link
                            :href="registerOrDashboardHref"
                            class="inline-flex w-full items-center justify-center rounded-full bg-brand-600 px-8 py-4 text-base font-bold text-white shadow-pill transition-all hover:bg-brand-700 hover:shadow-xl active:scale-95 sm:w-auto"
                        >
                            {{ isAuthenticated ? 'Ir a mis eventos' : 'Comenzar Gratis sin tarjeta' }}
                        </Link>
                    </div>

                    <div class="mt-5 flex flex-wrap items-center justify-center gap-2 text-xs text-ink-muted sm:text-sm">
                        <span>Sin compromisos forzosos</span>
                        <span>•</span>
                        <span>Despliegue en 5 minutos</span>
                        <span>•</span>
                        <span>Para planificadores y salones</span>
                    </div>

                    <!-- HERO PRODUCT SHOWCASE MOCKUP -->
                    <div class="relative mt-14 w-full max-w-5xl sm:mt-16">
                        <div class="absolute -inset-1.5 rounded-3xl bg-gradient-to-r from-brand-500/20 to-indigo-500/20 opacity-75 blur-2xl"></div>

                        <div class="relative overflow-hidden rounded-2xl border border-slate-200/90 bg-white shadow-loom-lg sm:rounded-3xl">
                            <div class="flex items-center justify-between border-b border-slate-200/80 bg-slate-50 px-4 py-3">
                                <div class="flex items-center gap-2">
                                    <span class="h-3 w-3 rounded-full bg-rose-400"></span>
                                    <span class="h-3 w-3 rounded-full bg-amber-400"></span>
                                    <span class="h-3 w-3 rounded-full bg-emerald-400"></span>
                                    <span class="ml-2 hidden font-mono text-xs font-bold text-slate-500 sm:inline">
                                        gestordefiestas.app/evento/sala-diamante
                                    </span>
                                </div>
                                <div class="flex items-center gap-2">
                                    <span class="inline-flex items-center gap-1.5 rounded-full border border-emerald-200 bg-emerald-50 px-2.5 py-0.5 text-xs font-medium text-emerald-700">
                                        <span class="h-1.5 w-1.5 animate-pulse rounded-full bg-emerald-500"></span>
                                        Conexión Activa
                                    </span>
                                </div>
                            </div>

                            <div class="group relative aspect-[16/9] w-full overflow-hidden bg-slate-900 sm:aspect-[21/10]">
                                <img
                                    :src="'/images/landing/hero-venue.jpg'"
                                    alt="Visualización de Salón de Banquetes en vivo"
                                    class="h-full w-full object-cover transition-transform duration-700 group-hover:scale-105"
                                >
                                <div class="absolute inset-0 bg-gradient-to-t from-slate-950/80 via-slate-900/30 to-transparent"></div>

                                <!-- FLOATING WIDGET 1 -->
                                <div class="absolute top-4 left-4 flex items-center gap-3 rounded-2xl border border-white/60 bg-white/95 px-4 py-2.5 shadow-xl backdrop-blur-md sm:top-6 sm:left-6">
                                    <div class="flex h-8 w-8 items-center justify-center rounded-xl border border-brand-100 bg-brand-50 text-brand-600">
                                        <span class="material-symbols-outlined text-lg font-bold">table_restaurant</span>
                                    </div>
                                    <div class="text-left">
                                        <div class="text-[11px] font-bold tracking-wider text-ink-muted uppercase">Mapeo de Salón Activo</div>
                                        <div class="flex items-center gap-1.5 text-xs font-extrabold text-ink-heading sm:text-sm">
                                            184 / 200 PAX <span class="text-xs font-semibold text-emerald-600">(20 Mesas Listas)</span>
                                        </div>
                                    </div>
                                </div>

                                <!-- FLOATING WIDGET 2 -->
                                <div class="absolute bottom-4 left-4 max-w-xs rounded-2xl border border-white/60 bg-white/95 p-3.5 text-left shadow-xl backdrop-blur-md sm:bottom-6 sm:left-6 sm:p-4">
                                    <div class="mb-2 flex items-center justify-between gap-3">
                                        <span class="rounded-md bg-brand-50 px-2 py-0.5 font-mono text-xs font-bold text-brand-600 sm:text-sm">#EVT-004821</span>
                                        <span class="flex items-center gap-1 text-[11px] font-semibold text-emerald-600">
                                            <span class="h-2 w-2 rounded-full bg-emerald-500"></span> En vivo
                                        </span>
                                    </div>
                                    <p class="text-xs font-medium text-ink-body">
                                        Sincronizado en tiempo real con recepción y cocina. Cero colisiones de asignación.
                                    </p>
                                </div>

                                <!-- FLOATING WIDGET 3 -->
                                <div class="absolute right-4 bottom-4 hidden items-center gap-3 rounded-2xl border border-white/60 bg-white/95 p-2.5 shadow-2xl backdrop-blur-md sm:right-6 sm:bottom-6 sm:flex">
                                    <div class="relative h-16 w-14 shrink-0 overflow-hidden rounded-xl bg-slate-100 shadow-inner">
                                        <img
                                            :src="'/images/landing/qr-pass.jpg'"
                                            alt="Pase QR Digital"
                                            class="h-full w-full object-cover object-center"
                                        >
                                    </div>
                                    <div class="pr-2 text-left">
                                        <div class="inline-flex items-center gap-1 rounded bg-brand-50 px-2 py-0.5 text-[10px] font-bold text-brand-700">
                                            <span class="material-symbols-outlined text-xs">bolt</span> ESCANEO 0.4s
                                        </div>
                                        <div class="mt-0.5 text-xs font-bold text-ink-heading">Acceso QR Verificado</div>
                                        <div class="text-[11px] text-ink-muted">Mesa 14 • Familia Morales</div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </section>

            <!-- SOCIAL PROOF / STATS STRIP -->
            <section id="empresas" class="border-y border-slate-200/80 bg-white py-8 sm:py-10">
                <div class="mx-auto max-w-7xl px-4 text-center sm:px-6 lg:px-8">
                    <p class="mb-6 text-xs font-bold tracking-widest text-ink-muted uppercase sm:text-sm">
                        Más de 939 invitados gestionados en los mejores salones, banquetes y bodas
                    </p>
                    <div class="mx-auto grid max-w-4xl grid-cols-2 items-center justify-center gap-6 sm:gap-8 md:grid-cols-4">
                        <div class="flex flex-col items-center rounded-xl border border-slate-100 bg-slate-50/60 p-3">
                            <span class="whitespace-nowrap text-2xl font-extrabold tracking-tight text-ink-heading sm:text-3xl">+939</span>
                            <span class="mt-1 text-xs font-medium text-ink-muted">Invitados acreditados</span>
                        </div>
                        <div class="flex flex-col items-center rounded-xl border border-slate-100 bg-slate-50/60 p-3">
                            <span class="whitespace-nowrap text-2xl font-extrabold tracking-tight text-brand-600 sm:text-3xl">90%</span>
                            <span class="mt-1 text-xs font-medium text-ink-muted">Check-in sin filas</span>
                        </div>
                        <div class="flex flex-col items-center rounded-xl border border-slate-100 bg-slate-50/60 p-3">
                            <span class="whitespace-nowrap text-2xl font-extrabold tracking-tight text-emerald-600 sm:text-3xl">2 seg</span>
                            <span class="mt-1 text-xs font-medium text-ink-muted">Respuesta de escaneo QR</span>
                        </div>
                        <div class="flex flex-col items-center rounded-xl border border-slate-100 bg-slate-50/60 p-3">
                            <span class="whitespace-nowrap text-2xl font-extrabold tracking-tight text-indigo-600 sm:text-3xl">0</span>
                            <span class="mt-1 text-xs font-medium text-ink-muted">Colisiones en mesas</span>
                        </div>
                    </div>
                </div>
            </section>

            <!-- MODULOS / BENTO GRID -->
            <section id="modulos" class="bg-slate-50 py-20 sm:py-28">
                <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
                    <div class="mx-auto mb-16 max-w-3xl text-center">
                        <span class="rounded-full border border-brand-100 bg-brand-50 px-3.5 py-1 text-xs font-bold tracking-wider text-brand-600 uppercase sm:text-sm">
                            Ecosistema Modular Integrado
                        </span>
                        <h2 class="mt-4 text-3xl font-extrabold tracking-tight text-ink-heading sm:text-5xl">
                            Diseñado para cada etapa de tu banquete o festejo
                        </h2>
                        <p class="mt-4 text-base leading-relaxed text-ink-muted sm:text-lg">
                            Herramientas autónomas y perfectamente sincronizadas para planificadores, recepciones y coordinadores que exigen control milimétrico.
                        </p>
                    </div>

                    <div class="grid grid-cols-1 gap-6 sm:gap-8 md:grid-cols-3">
                        <!-- MODULO 1 -->
                        <div class="group flex flex-col justify-between rounded-3xl border border-slate-200 bg-white p-7 shadow-sm transition-all duration-300 hover:shadow-loom sm:p-8">
                            <div>
                                <div class="mb-6 flex h-12 w-12 items-center justify-center rounded-2xl border border-brand-100 bg-brand-50 text-brand-600 transition-transform group-hover:scale-110">
                                    <span class="material-symbols-outlined text-2xl">dashboard</span>
                                </div>
                                <span class="text-[11px] font-bold tracking-wider text-brand-600 uppercase">Módulo 01</span>
                                <h3 class="mt-1 mb-3 text-xl font-bold text-ink-heading">Dashboard Ejecutivo &amp; Folios Auditables</h3>
                                <p class="text-sm leading-relaxed text-ink-body">
                                    Panel centralizado con telemetría en tiempo real y generación de folios inviolables (<span class="font-mono text-xs font-bold text-brand-600">#EVT-XXXXXX</span>) para trazabilidad legal y financiera.
                                </p>
                            </div>
                            <div class="mt-6 flex items-center justify-between border-t border-slate-100 pt-4 text-xs font-bold text-brand-600">
                                <span>Control Consolidado</span>
                                <span class="material-symbols-outlined text-base">arrow_forward</span>
                            </div>
                        </div>

                        <!-- MODULO 2 -->
                        <div class="group flex flex-col justify-between rounded-3xl border border-slate-200 bg-white p-7 shadow-sm transition-all duration-300 hover:shadow-loom sm:p-8">
                            <div>
                                <div class="mb-6 flex h-12 w-12 items-center justify-center rounded-2xl border border-brand-100 bg-brand-50 text-brand-600 transition-transform group-hover:scale-110">
                                    <span class="material-symbols-outlined text-2xl">group</span>
                                </div>
                                <span class="text-[11px] font-bold tracking-wider text-brand-600 uppercase">Módulo 02</span>
                                <h3 class="mt-1 mb-3 text-xl font-bold text-ink-heading">Padrón &amp; Priorización Inteligente</h3>
                                <p class="text-sm leading-relaxed text-ink-body">
                                    Segmentación estratégica con paleta de prioridades (Familia, Amigos, Trabajo y General). Confirmación RSVP con control de dietas y restricciones.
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
                                    <span class="material-symbols-outlined text-2xl">grid_view</span>
                                </div>
                                <span class="text-[11px] font-bold tracking-wider text-brand-600 uppercase">Módulo 03</span>
                                <h3 class="mt-1 mb-3 text-xl font-bold text-ink-heading">Diseñador 2D &amp; Croquis de Salón</h3>
                                <p class="text-sm leading-relaxed text-ink-body">
                                    Editor espacial interactivo sobre cuadrícula de 18px. Distribución milimétrica de mesas redondas o rectangulares sin colisiones entre comensales.
                                </p>
                            </div>
                            <div class="mt-6 flex items-center justify-between border-t border-slate-100 pt-4 text-xs font-bold text-brand-600">
                                <span>Mapeo Asiento por Asiento</span>
                                <span class="material-symbols-outlined text-base">check_circle</span>
                            </div>
                        </div>

                        <!-- MODULO 4 -->
                        <div class="group grid grid-cols-1 overflow-hidden rounded-3xl border border-slate-200 bg-white shadow-sm transition-all duration-300 hover:shadow-loom sm:grid-cols-12 md:col-span-2">
                            <div class="flex flex-col justify-between p-7 sm:col-span-7 sm:p-9">
                                <div>
                                    <div class="mb-6 flex h-12 w-12 items-center justify-center rounded-2xl border border-brand-100 bg-brand-50 text-brand-600 transition-transform group-hover:scale-110">
                                        <span class="material-symbols-outlined text-2xl">qr_code_scanner</span>
                                    </div>
                                    <span class="text-[11px] font-bold tracking-wider text-brand-600 uppercase">Módulo 04 • Destacado</span>
                                    <h3 class="mt-1 mb-3 text-2xl font-bold text-ink-heading">Control de Acceso &amp; Acreditación Digital QR</h3>
                                    <p class="text-sm leading-relaxed text-ink-body">
                                        Pases individuales enviados por correo o mensajería instantánea. Escaneo veloz en puerta que valida la entrada e indica al comensal el número de su mesa, desterrando filas y listas en papel.
                                    </p>
                                </div>
                                <div class="mt-6 flex flex-wrap items-center gap-4 border-t border-slate-100 pt-4">
                                    <span class="inline-flex items-center gap-1.5 rounded-full border border-emerald-200 bg-emerald-50 px-3 py-1 text-xs font-bold text-emerald-700">
                                        <span class="material-symbols-outlined text-sm">bolt</span> Sin demoras
                                    </span>
                                </div>
                            </div>
                            <div class="relative min-h-[220px] bg-slate-100 sm:col-span-5">
                                <img
                                    :src="'/images/landing/qr-pass.jpg'"
                                    alt="Acreditación con smartphone en recepción"
                                    class="h-full w-full object-cover object-center transition-transform duration-500 group-hover:scale-105"
                                >
                            </div>
                        </div>

                        <!-- MODULO 5 -->
                        <div class="group flex flex-col justify-between rounded-3xl border border-slate-200 bg-white p-7 shadow-sm transition-all duration-300 hover:shadow-loom sm:p-8">
                            <div>
                                <div class="mb-6 flex h-12 w-12 items-center justify-center rounded-2xl border border-brand-100 bg-brand-50 text-brand-600 transition-transform group-hover:scale-110">
                                    <span class="material-symbols-outlined text-2xl">account_balance_wallet</span>
                                </div>
                                <span class="text-[11px] font-bold tracking-wider text-brand-600 uppercase">Módulo 05</span>
                                <h3 class="mt-1 mb-3 text-xl font-bold text-ink-heading">Checklist &amp; Control Presupuestal</h3>
                                <p class="text-sm leading-relaxed text-ink-body">
                                    Gestión estricta de desembolsos, anticipos pendientes y balance general por rubros críticos: catering, audio, decoración y renta de inmueble.
                                </p>
                            </div>
                            <div class="mt-6 flex items-center justify-end border-t border-slate-100 pt-4 text-xs font-bold text-brand-600">
                                <span class="material-symbols-outlined text-base">receipt_long</span>
                            </div>
                        </div>

                        <!-- MODULO 6 -->
                        <div class="group flex flex-col justify-between rounded-3xl border border-slate-200 bg-white p-7 shadow-sm transition-all duration-300 hover:shadow-loom sm:p-8">
                            <div>
                                <div class="mb-6 flex h-12 w-12 items-center justify-center rounded-2xl border border-brand-100 bg-brand-50 text-brand-600 transition-transform group-hover:scale-110">
                                    <span class="material-symbols-outlined text-2xl">storefront</span>
                                </div>
                                <span class="text-[11px] font-bold tracking-wider text-brand-600 uppercase">Módulo 06</span>
                                <h3 class="mt-1 mb-3 text-xl font-bold text-ink-heading">Marketplace de Proveedores Verificados</h3>
                                <p class="text-sm leading-relaxed text-ink-body">
                                    Catálogo curado con convenios exclusivos, contratos estandarizados y hasta un 10% de descuento directo en banquetes y amenidades.
                                </p>
                            </div>
                            <div class="mt-6 flex items-center justify-between border-t border-slate-100 pt-4 text-xs font-bold text-brand-600">
                                <span>10% Ahorro Homologado</span>
                                <span class="material-symbols-outlined text-base">verified</span>
                            </div>
                        </div>

                        <!-- MODULO 7 -->
                        <div class="group flex flex-col justify-between rounded-3xl border border-slate-200 bg-white p-7 shadow-sm transition-all duration-300 hover:shadow-loom sm:p-8 md:col-span-2">
                            <div>
                                <div class="mb-6 flex h-12 w-12 items-center justify-center rounded-2xl border border-brand-100 bg-brand-50 text-brand-600 transition-transform group-hover:scale-110">
                                    <span class="material-symbols-outlined text-2xl">photo_library</span>
                                </div>
                                <span class="text-[11px] font-bold tracking-wider text-brand-600 uppercase">Módulo 07</span>
                                <h3 class="mt-1 mb-3 text-2xl font-bold text-ink-heading">Álbum Digital &amp; Evidencias en Vivo</h3>
                                <p class="max-w-2xl text-sm leading-relaxed text-ink-body">
                                    Galería colaborativa en la nube. Los asistentes y fotógrafos escanean un QR para subir fotografías en alta definición durante la fiesta, conservando los recuerdos más preciados en una sola bóveda segura.
                                </p>
                            </div>
                            <div class="mt-6 flex items-center justify-between border-t border-slate-100 pt-4 text-xs font-bold text-brand-600">
                                <span>Almacenamiento HD en la Nube</span>
                                <span class="inline-flex items-center gap-1 font-semibold text-slate-500">Descarga masiva en 1 clic</span>
                            </div>
                        </div>
                    </div>
                </div>
            </section>

            <!-- PLANES Y PRECIOS -->
            <section id="precios" class="border-t border-slate-200/80 bg-white py-20 sm:py-28">
                <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
                    <div class="mx-auto mb-14 max-w-2xl text-center">
                        <span class="rounded-full border border-brand-100 bg-brand-50 px-3.5 py-1 text-xs font-bold tracking-wider text-brand-600 uppercase sm:text-sm">
                            Inversión Transparente
                        </span>
                        <h2 class="mt-4 text-3xl font-extrabold tracking-tight text-ink-heading sm:text-5xl">
                            Planes adaptados a tu escala
                        </h2>
                        <p class="mt-4 text-base text-ink-muted sm:text-lg">
                            Tarifas claras por evento en Moneda Nacional ($ MXN). Sin comisiones ocultas ni sorpresas.
                        </p>
                    </div>

                    <div class="mx-auto grid max-w-7xl grid-cols-1 items-stretch gap-6 md:grid-cols-2 xl:grid-cols-4">
                        <!-- PLAN 0: GRATUITO -->
                        <div class="flex flex-col justify-between rounded-3xl border border-slate-200 bg-surface-card p-6 shadow-sm transition-all hover:shadow-loom sm:p-7">
                            <div>
                                <div class="text-xs font-bold tracking-wider text-ink-muted uppercase">Eventos Íntimos</div>
                                <h3 class="mt-1 text-xl font-bold text-ink-heading sm:text-2xl">Plan Gratuito</h3>
                                <p class="mt-2 text-sm text-ink-muted">Para recepciones pequeñas, bautizos y reuniones familiares selectas.</p>
                                <div class="my-6">
                                    <div class="flex items-baseline gap-1">
                                        <span class="whitespace-nowrap text-3xl font-extrabold tracking-tight text-ink-heading sm:text-4xl">$0</span>
                                        <span class="text-sm font-semibold text-ink-muted">MXN / evento</span>
                                    </div>
                                    <div class="mt-2 inline-block rounded-md bg-brand-50 px-2.5 py-1 text-xs font-semibold text-brand-700">
                                        Capacidad: Hasta 30 invitados
                                    </div>
                                </div>
                                <div class="space-y-3 border-t border-slate-100 pt-4 text-sm text-ink-body">
                                    <div class="flex items-start gap-2.5">
                                        <span class="material-symbols-outlined shrink-0 text-lg text-brand-600">check_circle</span>
                                        <span>Acomodo de 30 invitados en mapa 2D interactivo.</span>
                                    </div>
                                    <div class="flex items-start gap-2.5">
                                        <span class="material-symbols-outlined shrink-0 text-lg text-brand-600">check_circle</span>
                                        <span>Invitaciones con código QR individual.</span>
                                    </div>
                                    <div class="flex items-start gap-2.5">
                                        <span class="material-symbols-outlined shrink-0 text-lg text-brand-600">check_circle</span>
                                        <span>Gestión de asistentes (RSVP en tiempo real).</span>
                                    </div>
                                    <div class="flex items-start gap-2.5">
                                        <span class="material-symbols-outlined shrink-0 text-lg text-brand-600">check_circle</span>
                                        <span>Registro y auditoría de asistencia en puerta por QR (quién llegó y quién no).</span>
                                    </div>
                                </div>
                            </div>
                            <div class="mt-8 pt-4">
                                <Link
                                    :href="planActionHref"
                                    class="inline-flex w-full items-center justify-center rounded-full bg-slate-100 px-5 py-3.5 text-sm font-bold text-ink-heading transition-all hover:bg-slate-200"
                                >
                                    Elegir Plan Gratuito
                                </Link>
                            </div>
                        </div>

                        <!-- PLAN 1: BÁSICO -->
                        <div class="flex flex-col justify-between rounded-3xl border border-slate-200 bg-surface-card p-6 shadow-sm transition-all hover:shadow-loom sm:p-7">
                            <div>
                                <div class="text-xs font-bold tracking-wider text-ink-muted uppercase">Eventos Íntimos</div>
                                <h3 class="mt-1 text-xl font-bold text-ink-heading sm:text-2xl">Plan Básico</h3>
                                <p class="mt-2 text-sm text-ink-muted">Para recepciones pequeñas, bautizos y reuniones familiares selectas.</p>
                                <div class="my-6">
                                    <div class="flex items-baseline gap-1">
                                        <span class="whitespace-nowrap text-3xl font-extrabold tracking-tight text-ink-heading sm:text-4xl">$799</span>
                                        <span class="text-sm font-semibold text-ink-muted">MXN / evento</span>
                                    </div>
                                    <div class="mt-2 inline-block rounded-md bg-brand-50 px-2.5 py-1 text-xs font-semibold text-brand-700">
                                        Capacidad: Hasta 30 invitados
                                    </div>
                                </div>
                                <div class="space-y-3 border-t border-slate-100 pt-4 text-sm text-ink-body">
                                    <div class="flex items-start gap-2.5">
                                        <span class="material-symbols-outlined shrink-0 text-lg text-brand-600">check_circle</span>
                                        <span>Acomodo de 30 invitados en mapa 2D interactivo.</span>
                                    </div>
                                    <div class="flex items-start gap-2.5">
                                        <span class="material-symbols-outlined shrink-0 text-lg text-brand-600">check_circle</span>
                                        <span>Invitaciones con código QR individual.</span>
                                    </div>
                                    <div class="flex items-start gap-2.5">
                                        <span class="material-symbols-outlined shrink-0 text-lg text-brand-600">check_circle</span>
                                        <span>Gestión de asistentes (RSVP en tiempo real).</span>
                                    </div>
                                    <div class="flex items-start gap-2.5">
                                        <span class="material-symbols-outlined shrink-0 text-lg text-brand-600">check_circle</span>
                                        <span>Registro y auditoría de asistencia en puerta por QR (quién llegó y quién no).</span>
                                    </div>
                                </div>
                            </div>
                            <div class="mt-8 pt-4">
                                <Link
                                    :href="planActionHref"
                                    class="inline-flex w-full items-center justify-center rounded-full bg-slate-100 px-5 py-3.5 text-sm font-bold text-ink-heading transition-all hover:bg-slate-200"
                                >
                                    Elegir Plan Básico
                                </Link>
                            </div>
                        </div>

                        <!-- PLAN 2: INTERMEDIO -->
                        <div class="relative -mt-0 flex flex-col justify-between rounded-3xl border-2 border-brand-600 bg-white p-6 shadow-loom-lg sm:p-7 xl:-mt-4">
                            <div class="absolute -top-3.5 left-1/2 -translate-x-1/2 rounded-full bg-brand-600 px-4 py-1 text-xs font-bold tracking-wider whitespace-nowrap text-white uppercase shadow-sm">
                                Más Elegido / Popular
                            </div>
                            <div>
                                <div class="text-xs font-bold tracking-wider text-brand-600 uppercase">Bodas &amp; Aniversarios</div>
                                <h3 class="mt-1 text-xl font-bold text-ink-heading sm:text-2xl">Plan Intermedio</h3>
                                <p class="mt-2 text-sm text-ink-muted">La alternativa más completa para celebraciones medianas y bodas sociales.</p>
                                <div class="my-6">
                                    <div class="flex items-baseline gap-1">
                                        <span class="whitespace-nowrap text-3xl font-extrabold tracking-tight text-brand-600 sm:text-4xl">$1,499</span>
                                        <span class="text-sm font-semibold text-ink-muted">MXN / evento</span>
                                    </div>
                                    <div class="mt-2 inline-block rounded-md bg-brand-50 px-2.5 py-1 text-xs font-semibold text-brand-700">
                                        Capacidad: De 0 a 60 invitados
                                    </div>
                                </div>
                                <div class="space-y-3 border-t border-slate-100 pt-4 text-sm text-ink-body">
                                    <div class="flex items-start gap-2.5">
                                        <span class="material-symbols-outlined shrink-0 text-lg text-brand-600">check_circle</span>
                                        <span class="font-semibold text-ink-heading">Croquis 2D dinámico de acomodo completo.</span>
                                    </div>
                                    <div class="flex items-start gap-2.5">
                                        <span class="material-symbols-outlined shrink-0 text-lg text-brand-600">check_circle</span>
                                        <span>Acceso e invitaciones QR dinámicas para cada pase.</span>
                                    </div>
                                    <div class="flex items-start gap-2.5">
                                        <span class="material-symbols-outlined shrink-0 text-lg text-emerald-600">verified</span>
                                        <span class="font-semibold text-emerald-800">10% de descuento en proveedores seleccionados.</span>
                                    </div>
                                    <div class="flex items-start gap-2.5">
                                        <span class="material-symbols-outlined shrink-0 text-lg text-brand-600">photo_camera</span>
                                        <span>50% de descuento en almacenamiento de fotos opcional.</span>
                                    </div>
                                    <div class="flex items-start gap-2.5">
                                        <span class="material-symbols-outlined shrink-0 text-lg text-brand-600">check_circle</span>
                                        <span>Exportación de reportes de asistencia y mesas en PDF.</span>
                                    </div>
                                </div>
                            </div>
                            <div class="mt-8 pt-4">
                                <Link
                                    :href="planActionHref"
                                    class="inline-flex w-full items-center justify-center rounded-full bg-brand-600 px-5 py-3.5 text-center text-sm font-bold text-white shadow-pill transition-all hover:bg-brand-700 hover:shadow-lg"
                                >
                                    Comenzar con Plan Intermedio
                                </Link>
                            </div>
                        </div>

                        <!-- PLAN 3: AVANZADO -->
                        <div class="flex flex-col justify-between rounded-3xl border border-slate-200 bg-surface-card p-6 shadow-sm transition-all hover:shadow-loom sm:p-7">
                            <div>
                                <div class="text-xs font-bold tracking-wider text-ink-muted uppercase">Grandes Galas</div>
                                <h3 class="mt-1 text-xl font-bold text-ink-heading sm:text-2xl">Plan Avanzado</h3>
                                <p class="mt-2 text-sm text-ink-muted">Para eventos multitudinarios con auditoría formal y bitácora legal.</p>
                                <div class="my-6">
                                    <div class="flex items-baseline gap-1">
                                        <span class="whitespace-nowrap text-3xl font-extrabold tracking-tight text-ink-heading sm:text-4xl">$2,499</span>
                                        <span class="text-sm font-semibold text-ink-muted">MXN / evento</span>
                                    </div>
                                    <div class="mt-2 inline-block rounded-md bg-brand-50 px-2.5 py-1 text-xs font-semibold text-brand-700">
                                        Capacidad: De 0 a 100 invitados
                                    </div>
                                </div>
                                <div class="space-y-3 border-t border-slate-100 pt-4 text-sm text-ink-body">
                                    <div class="flex items-start gap-2.5">
                                        <span class="material-symbols-outlined shrink-0 text-lg text-brand-600">auto_awesome</span>
                                        <span class="font-semibold text-ink-heading">Asistente inteligente de acomodo por prioridades.</span>
                                    </div>
                                    <div class="flex items-start gap-2.5">
                                        <span class="material-symbols-outlined shrink-0 text-lg text-brand-600">check_circle</span>
                                        <span>Invitaciones premium y acreditación QR ultra-rápida.</span>
                                    </div>
                                    <div class="flex items-start gap-2.5">
                                        <span class="material-symbols-outlined shrink-0 text-lg text-emerald-600">photo_library</span>
                                        <span class="font-semibold text-emerald-800">Paquete de fotos INCLUIDO: hasta 200 fotos en la nube.</span>
                                    </div>
                                    <div class="flex items-start gap-2.5">
                                        <span class="material-symbols-outlined shrink-0 text-lg text-brand-600">verified</span>
                                        <span>Red de proveedores exclusiva con condiciones preferenciales.</span>
                                    </div>
                                    <div class="flex items-start gap-2.5">
                                        <span class="material-symbols-outlined shrink-0 text-lg text-brand-600">shield</span>
                                        <span>Folio auditable y bitácora legal certificada.</span>
                                    </div>
                                </div>
                            </div>
                            <div class="mt-8 pt-4">
                                <Link
                                    :href="planActionHref"
                                    class="inline-flex w-full items-center justify-center rounded-full bg-slate-900 px-5 py-3.5 text-sm font-bold text-white transition-all hover:bg-slate-800"
                                >
                                    Elegir Plan Avanzado
                                </Link>
                            </div>
                        </div>
                    </div>
                </div>
            </section>

            <!-- BANNER FINAL CTA -->
            <section id="casos" class="bg-surface-canvas py-16 sm:py-24">
                <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
                    <div class="relative overflow-hidden rounded-3xl bg-gradient-to-br from-brand-900 via-brand-800 to-slate-900 p-10 text-white shadow-2xl sm:p-16 lg:p-20">
                        <div class="pointer-events-none absolute -top-24 -right-24 h-96 w-96 rounded-full bg-brand-500/20 blur-3xl"></div>
                        <div class="pointer-events-none absolute -bottom-24 -left-24 h-96 w-96 rounded-full bg-indigo-500/20 blur-3xl"></div>

                        <div class="relative z-10 max-w-3xl">
                            <span class="mb-6 inline-flex items-center rounded-full bg-white/10 px-3.5 py-1 text-xs font-semibold tracking-wider text-white uppercase">
                                Empieza Gratis Hoy
                            </span>
                            <h2 class="text-3xl leading-tight font-extrabold tracking-tight sm:text-5xl">
                                Lleva tus eventos al siguiente nivel hoy mismo. Comienza en minutos.
                            </h2>
                            <p class="mt-5 max-w-2xl text-base leading-relaxed text-slate-300 sm:text-xl">
                                Únete a coordinadores y organizadores de banquetes que ya no sufren listas de invitados desactualizadas ni cuellos de botella en la entrada.
                            </p>
                            <div class="mt-8 flex flex-col items-stretch gap-4 sm:mt-10 sm:flex-row sm:items-center">
                                <Link
                                    :href="createEventHref"
                                    class="inline-flex items-center justify-center rounded-full bg-brand-500 px-8 py-4 text-base font-bold text-white shadow-lg transition-all hover:bg-brand-400 active:scale-95"
                                >
                                    Crear mi primer evento
                                </Link>
                                <button
                                    type="button"
                                    class="inline-flex cursor-pointer items-center justify-center rounded-full bg-white/10 px-7 py-4 text-base font-semibold text-white transition-all hover:bg-white/20 active:scale-95"
                                    @click="openDemoModal"
                                >
                                    Agendar Demostración
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            </section>

            <!-- DEMO MODAL -->
            <div
                v-if="isDemoModalOpen"
                id="demo-modal"
                role="dialog"
                aria-modal="true"
                aria-labelledby="demo-modal-title"
                class="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/60 p-4 backdrop-blur-sm"
                @click.self="closeDemoModal"
            >
                <div class="w-full max-w-md rounded-3xl border border-slate-200 bg-white p-7 shadow-2xl sm:p-9">
                    <div class="flex items-center justify-between border-b border-slate-100 pb-4">
                        <div class="flex items-center gap-2.5">
                            <div class="flex h-8 w-8 items-center justify-center rounded-lg bg-brand-50 font-bold text-brand-600">
                                <span class="material-symbols-outlined text-lg">play_arrow</span>
                            </div>
                            <h3 id="demo-modal-title" class="text-lg font-bold text-ink-heading">Ver Demostración Guiada</h3>
                        </div>
                        <button type="button" aria-label="Cerrar demostración" class="text-slate-400 hover:text-ink-heading" @click="closeDemoModal">
                            <span class="material-symbols-outlined text-xl">close</span>
                        </button>
                    </div>

                    <div v-if="demoSubmitted" class="mt-5 space-y-4">
                        <div class="rounded-2xl border border-emerald-200 bg-emerald-50 p-4 text-sm text-emerald-900">
                            <p class="font-bold">¡Solicitud registrada!</p>
                            <p class="mt-1 text-emerald-800">
                                Gracias, {{ demoForm.name }}. Te enviaremos el acceso al tour interactivo para "{{ demoForm.eventType }}" a {{ demoForm.email }}.
                            </p>
                        </div>
                        <div class="flex gap-3">
                            <Link
                                :href="registerOrDashboardHref"
                                class="inline-flex flex-1 items-center justify-center rounded-full bg-brand-600 px-4 py-3 text-sm font-bold text-white shadow-md transition-all hover:bg-brand-700"
                            >
                                {{ isAuthenticated ? 'Ir a mis eventos' : 'Probar ahora gratis' }}
                            </Link>
                            <button
                                type="button"
                                class="rounded-full border border-slate-200 px-5 py-3 text-sm font-semibold text-ink-heading hover:bg-slate-50"
                                @click="closeDemoModal"
                            >
                                Cerrar
                            </button>
                        </div>
                    </div>

                    <template v-else>
                        <p class="mt-4 text-xs leading-relaxed text-ink-body sm:text-sm">
                            Ingresa tus datos para acceder al tour interactivo de 2 minutos sobre cómo armar croquis 2D y pases QR para tu salón.
                        </p>
                        <form class="mt-5 space-y-3.5" @submit.prevent="submitDemoRequest">
                            <div>
                                <label for="demo-name" class="text-xs font-bold text-ink-heading">Nombre Completo</label>
                                <input
                                    id="demo-name"
                                    v-model="demoForm.name"
                                    type="text"
                                    required
                                    placeholder="Carolina Morales"
                                    class="mt-1 w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm focus:ring-2 focus:ring-brand-500 focus:outline-none"
                                >
                            </div>
                            <div>
                                <label for="demo-email" class="text-xs font-bold text-ink-heading">Correo Electrónico</label>
                                <input
                                    id="demo-email"
                                    v-model="demoForm.email"
                                    type="email"
                                    required
                                    placeholder="carolina@eventos.com"
                                    class="mt-1 w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm focus:ring-2 focus:ring-brand-500 focus:outline-none"
                                >
                            </div>
                            <div>
                                <label for="demo-event-type" class="text-xs font-bold text-ink-heading">Tipo de Evento</label>
                                <select
                                    id="demo-event-type"
                                    v-model="demoForm.eventType"
                                    class="mt-1 w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm focus:ring-2 focus:ring-brand-500 focus:outline-none"
                                >
                                    <option>Boda o Banquete Social</option>
                                    <option>Gala Corporativa</option>
                                    <option>Graduación / Fiesta Privada</option>
                                </select>
                            </div>
                            <button
                                type="submit"
                                class="mt-2 w-full rounded-full bg-brand-600 px-4 py-3 text-sm font-bold text-white shadow-md transition-all hover:bg-brand-700"
                            >
                                Iniciar Tour Interactivo
                            </button>
                        </form>
                    </template>
                </div>
            </div>
        </main>

        <!-- FOOTER -->
        <footer class="border-t border-slate-200/80 bg-white pt-16 pb-12">
            <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
                <div class="grid grid-cols-2 gap-8 border-b border-slate-200/80 pb-14 md:grid-cols-5 lg:gap-12">
                    <div class="col-span-2">
                        <div class="flex items-center gap-3">
                            <div class="h-8 w-8 overflow-hidden rounded-lg bg-brand-900">
                                <img :src="'/references/LogoBigBitByte.png'" alt="BigBitByte Logo" class="h-full w-full object-cover">
                            </div>
                            <span class="text-lg font-extrabold tracking-tight text-ink-heading">Gestor de Fiestas</span>
                        </div>
                        <p class="mt-4 max-w-sm text-sm leading-relaxed text-ink-muted">
                            Plataforma SaaS para orquestación integral de eventos corporativos, banquetes y recepciones con auditoría en tiempo real y arquitectura de alta claridad.
                        </p>
                    </div>

                    <div>
                        <h4 class="mb-4 text-xs font-bold tracking-wider text-ink-heading uppercase">Producto</h4>
                        <ul class="space-y-2.5 text-sm font-medium text-ink-muted">
                            <li><a href="#modulos" class="transition-colors hover:text-brand-600">Plano 2D Interactivo</a></li>
                            <li><a href="#modulos" class="transition-colors hover:text-brand-600">Acreditación QR</a></li>
                            <li><a href="#modulos" class="transition-colors hover:text-brand-600">Padrón de Invitados</a></li>
                            <li><a href="#modulos" class="transition-colors hover:text-brand-600">Presupuesto y Checklist</a></li>
                            <li><a href="#modulos" class="transition-colors hover:text-brand-600">Álbum en Vivo</a></li>
                        </ul>
                    </div>

                    <div>
                        <h4 class="mb-4 text-xs font-bold tracking-wider text-ink-heading uppercase">Recursos</h4>
                        <ul class="space-y-2.5 text-sm font-medium text-ink-muted">
                            <li><a href="#precios" class="transition-colors hover:text-brand-600">Planes y Precios</a></li>
                            <li><Link href="/register" class="transition-colors hover:text-brand-600">Guía de Inicio Rápido</Link></li>
                            <li><a href="#empresas" class="transition-colors hover:text-brand-600">Casos de Éxito</a></li>
                            <li><button type="button" class="cursor-pointer transition-colors hover:text-brand-600" @click="openDemoModal">Centro de Ayuda</button></li>
                            <li><a href="mailto:soporte@bigbitbyte.com" class="transition-colors hover:text-brand-600">Contacto Comercial</a></li>
                        </ul>
                    </div>

                    <div>
                        <h4 class="mb-4 text-xs font-bold tracking-wider text-ink-heading uppercase">Legal</h4>
                        <ul class="space-y-2.5 text-sm font-medium text-ink-muted">
                            <li><a href="#producto" class="transition-colors hover:text-brand-600">Privacidad de Datos</a></li>
                            <li><a href="#producto" class="transition-colors hover:text-brand-600">Términos de Servicio</a></li>
                            <li><a href="#empresas" class="transition-colors hover:text-brand-600">Seguridad y SLA</a></li>
                            <li><a href="#empresas" class="transition-colors hover:text-brand-600">ISO 27001 Compliance</a></li>
                        </ul>
                    </div>
                </div>

                <div class="mt-8 flex flex-col items-center justify-between gap-4 text-xs text-ink-muted sm:flex-row">
                    <div>
                        © 2026 BigBitByte Inc. Gestor de Fiestas. Todos los derechos reservados.
                    </div>
                </div>
            </div>
        </footer>
    </div>
</template>
