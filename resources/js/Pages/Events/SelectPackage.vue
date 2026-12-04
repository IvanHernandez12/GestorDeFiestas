<script setup>
/**
 * @empresa Bigbitbyte
 * @autor Ivan Hernandez Hinojosa
 * @creado 24/noviembre/2026
 * @modificado 03/diciembre/2026
 * @descripción Permite revisar y confirmar paquetes recomendados de proveedores.
 */

import { computed, onMounted, ref } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import AppIcon from '../../Components/AppIcon.vue';
import AuthenticatedLayout from '../../Layouts/AuthenticatedLayout.vue';
import LoadingSpinner from '../../Components/LoadingSpinner.vue';
import StatusBadge from '../../Components/StatusBadge.vue';
import { notify } from '../../composables/useToast';

const props = defineProps({
    event: {
        type: Object,
        required: true,
    },
});

const packages = ref([]);
const providers = ref([]);
const availableBudget = ref(0);
const isLoading = ref(true);
const confirmingPackageId = ref(null);
const errorMessage = ref('');
const packageSearch = ref('');

function getXsrfToken() {
    const xsrfCookie = document.cookie.split('; ').find((cookie) => cookie.startsWith('XSRF-TOKEN='));

    return xsrfCookie ? decodeURIComponent(xsrfCookie.slice('XSRF-TOKEN='.length)) : '';
}

function formatCurrency(value) {
    return new Intl.NumberFormat('es-MX', {
        style: 'currency',
        currency: 'MXN',
        maximumFractionDigits: 2,
    }).format(Number(value ?? 0));
}

function providerPrice(provider) {
    return Number(provider.pivot?.price ?? 0);
}

function packageTotal(packageOption) {
    const totalInCents = packageOption.providers
        .filter((provider) => packageOption.selectedProviderIds.includes(provider.id))
        .reduce((total, provider) => total + Math.round(providerPrice(provider) * 100), 0);

    return totalInCents / 100;
}

const visibleProviders = computed(() => {
    const query = packageSearch.value.trim().toLowerCase();

    return providers.value.filter((provider) => !query
        || [provider.name, provider.category, provider.description].filter(Boolean).some((value) => value.toLowerCase().includes(query)));
});

const visiblePackages = computed(() => {
    const query = packageSearch.value.trim().toLowerCase();

    if (!query) {
        return packages.value;
    }

    return packages.value.filter((packageOption) => [
        packageOption.name,
        packageOption.category,
        packageOption.description,
        ...packageOption.providers.flatMap((provider) => [provider.name, provider.category]),
    ].filter(Boolean).some((value) => String(value).toLowerCase().includes(query)));
});

function selectedCount(packageOption) {
    return packageOption.selectedProviderIds.length;
}

function selectAllProviders(packageOption) {
    packageOption.selectedProviderIds = packageOption.providers.map((provider) => provider.id);
}

function clearProviders(packageOption) {
    packageOption.selectedProviderIds = [];
}

function toggleProvider(packageOption, providerId) {
    const selectedProviderIds = packageOption.selectedProviderIds;
    const selectedIndex = selectedProviderIds.indexOf(providerId);

    if (selectedIndex === -1) {
        selectedProviderIds.push(providerId);
    } else {
        selectedProviderIds.splice(selectedIndex, 1);
    }
}

async function loadPackages() {
    isLoading.value = true;
    errorMessage.value = '';

    try {
        const response = await fetch(`/api/events/${props.event.id}/packages`, {
            credentials: 'same-origin',
            headers: { Accept: 'application/json' },
        });

        if (response.status === 401) {
            router.visit('/login');

            return;
        }

        if (!response.ok) {
            throw new Error('No fue posible cargar las recomendaciones.');
        }

        const responseData = await response.json();
        availableBudget.value = Number(responseData.available_budget ?? 0);
        providers.value = responseData.providers ?? [];
        packages.value = (responseData.packages ?? []).map((packageOption) => ({
            ...packageOption,
            selectedProviderIds: packageOption.providers.map((provider) => provider.id),
        }));
    } catch (error) {
        errorMessage.value = error.message || 'Ocurrió un problema de conexión.';
        notify.error('No fue posible cargar los paquetes', errorMessage.value);
    } finally {
        isLoading.value = false;
    }
}

async function confirmPackage(packageOption) {
    confirmingPackageId.value = packageOption.id;
    errorMessage.value = '';

    try {
        const response = await fetch('/api/payments/create-preference', {
            method: 'POST',
            credentials: 'same-origin',
            headers: {
                Accept: 'application/json',
                'Content-Type': 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
                'X-XSRF-TOKEN': getXsrfToken(),
            },
            body: JSON.stringify({
                event_id: props.event.id,
                package_id: packageOption.id,
                provider_ids: packageOption.selectedProviderIds,
            }),
        });

        const responseData = await response.json().catch(() => ({}));

        if (response.status === 401) {
            router.visit('/login');

            return;
        }

        if (response.status === 422) {
            errorMessage.value = Object.values(responseData.errors ?? {})[0]?.[0]
                ?? responseData.message
                ?? 'Revisa los proveedores seleccionados.';
            notify.error('Revisa la selección', errorMessage.value);

            return;
        }

        if (!response.ok) {
            throw new Error(responseData.message ?? 'No fue posible iniciar el pago.');
        }

        if (!responseData.init_point) {
            throw new Error('MercadoPago no devolvió el enlace de pago de prueba.');
        }

        window.location.assign(responseData.init_point);
    } catch (error) {
        errorMessage.value = error.message || 'Ocurrió un problema de conexión.';
        notify.error('No fue posible iniciar el pago', errorMessage.value);
    } finally {
        confirmingPackageId.value = null;
    }
}

onMounted(loadPackages);
</script>

<template>
    <Head title="Seleccionar paquete" />

    <AuthenticatedLayout>
        <div class="mx-auto max-w-5xl space-y-7">
            <div class="flex flex-wrap items-end justify-between gap-5">
                <div>
                    <div class="flex flex-wrap items-center gap-3 text-sm font-semibold">
                        <Link href="/events" class="group inline-flex items-center gap-2 text-slate-500 transition hover:text-blue-700">
                            <AppIcon name="arrow-left" :size="16" class="transition-transform duration-200 group-hover:-translate-x-0.5" />
                            Mis eventos
                        </Link>
                        <span class="text-slate-300">/</span>
                        <Link :href="`/events/${event.id}`" class="inline-flex items-center gap-2 text-blue-600 transition hover:text-blue-800">
                            Ver evento
                            <AppIcon name="arrow-right" :size="14" />
                        </Link>
                    </div>
                    <p class="mt-5 text-xs font-bold uppercase tracking-[0.16em] text-blue-600">Siguiente paso</p>
                    <h1 class="mt-1 text-3xl font-bold tracking-tight text-slate-950">Elige tu paquete de proveedores</h1>
                    <p class="mt-2 text-sm text-slate-600">{{ event.name }} · {{ event.category }}</p>
                </div>
                <div class="rounded-2xl border border-blue-100 bg-white px-5 py-4 shadow-sm">
                    <p class="text-xs font-semibold text-slate-500">Presupuesto disponible para proveedores</p>
                    <p class="mt-1 text-xl font-bold text-slate-950">{{ formatCurrency(availableBudget) }}</p>
                    <p v-if="event.venue" class="mt-1 text-xs text-slate-500">Salón: {{ event.venue.name }}</p>
                </div>
            </div>

            <div v-if="errorMessage" class="animate-pop-in flex items-start gap-2.5 rounded-2xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800" role="alert">
                <AppIcon name="alert-triangle" :size="18" class="mt-0.5 shrink-0" />
                {{ errorMessage }}
            </div>

            <div v-if="!isLoading && (packages.length || providers.length)" class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
                <div class="relative">
                    <AppIcon name="search" :size="16" class="pointer-events-none absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400" />
                    <input v-model="packageSearch" type="search" placeholder="Buscar paquete o proveedor…" class="w-full rounded-xl border border-slate-200 bg-slate-50 py-2.5 pl-10 pr-4 text-sm text-slate-900 outline-none transition placeholder:text-slate-400 focus:border-blue-400 focus:bg-white focus:ring-4 focus:ring-blue-50">
                </div>
                <p class="mt-2 text-xs text-slate-500">Mostrando {{ visiblePackages.length }} de {{ packages.length }} paquetes recomendados.</p>
            </div>

            <div v-if="isLoading" class="grid gap-5 md:grid-cols-2">
                <div v-for="placeholder in 2" :key="placeholder" class="h-72 animate-pulse rounded-3xl border border-slate-200 bg-white"></div>
            </div>

            <div v-else-if="packages.length" class="stagger-cards grid gap-5 md:grid-cols-2">
                <article v-for="packageOption in visiblePackages" :key="packageOption.id" class="flex flex-col rounded-3xl border border-slate-200 bg-white p-5 shadow-sm shadow-slate-200/60 transition-all duration-300 hover:-translate-y-1 hover:border-blue-200 hover:shadow-xl hover:shadow-blue-950/5 sm:p-6">
                    <div class="flex items-start justify-between gap-4">
                        <div>
                            <p class="flex items-center gap-1.5 text-xs font-bold uppercase tracking-wide text-blue-600">
                                <AppIcon name="layout-grid" :size="13" />
                                {{ packageOption.category }}
                            </p>
                            <h2 class="mt-1 text-xl font-bold text-slate-950">{{ packageOption.name }}</h2>
                        </div>
                        <StatusBadge status="info" label="Recomendado" show-icon />
                    </div>
                    <p v-if="packageOption.description" class="mt-3 text-sm leading-6 text-slate-600">{{ packageOption.description }}</p>

                    <div v-if="packageOption.providers.length" class="mt-5 space-y-2 border-t border-slate-100 pt-4">
                        <div class="mb-3 flex items-center justify-between gap-3">
                            <p class="text-xs font-bold uppercase tracking-wide text-slate-500">Incluye · {{ selectedCount(packageOption) }}/{{ packageOption.providers.length }}</p>
                            <div class="flex gap-2 text-[11px] font-bold">
                                <button type="button" class="text-blue-600 transition hover:text-blue-800" @click="selectAllProviders(packageOption)">Todo</button>
                                <button type="button" class="text-slate-400 transition hover:text-slate-700" @click="clearProviders(packageOption)">Ninguno</button>
                            </div>
                        </div>
                        <label v-for="provider in packageOption.providers" :key="provider.id" class="flex cursor-pointer items-center gap-3 rounded-xl border border-slate-100 px-3 py-3 transition hover:border-blue-100 hover:bg-blue-50/50">
                            <input v-model="packageOption.selectedProviderIds" type="checkbox" :value="provider.id" class="size-4 rounded border-slate-300 text-blue-600 focus:ring-blue-500">
                            <span class="min-w-0 flex-1">
                                <span class="block truncate text-sm font-semibold text-slate-800">{{ provider.category }}</span>
                                <span class="block truncate text-xs text-slate-500">{{ provider.name }}</span>
                            </span>
                            <span class="shrink-0 text-sm font-semibold text-slate-700">{{ formatCurrency(providerPrice(provider)) }}</span>
                        </label>
                    </div>
                    <p v-else class="mt-5 border-t border-slate-100 pt-4 text-sm text-slate-500">Este paquete todavía no tiene proveedores asociados.</p>

                    <div class="mt-auto flex flex-wrap items-end justify-between gap-4 border-t border-slate-100 pt-5">
                        <div>
                            <p class="text-xs font-semibold text-slate-500">Precio real de referencia</p>
                            <p class="mt-1 text-2xl font-bold tracking-tight text-slate-950">{{ formatCurrency(packageTotal(packageOption)) }}</p>
                            <p class="mt-1 text-xs font-medium text-blue-700">Para pruebas, se cobrará $1 MXN</p>
                            <p v-if="packageTotal(packageOption) > availableBudget" class="mt-1 inline-flex items-center gap-1 text-xs font-semibold text-rose-600">
                                <AppIcon name="alert-triangle" :size="12" />
                                Supera tu presupuesto disponible
                            </p>
                        </div>
                        <button
                            type="button"
                            :disabled="confirmingPackageId !== null || !packageOption.selectedProviderIds.length || packageTotal(packageOption) > availableBudget"
                            class="inline-flex min-h-11 items-center justify-center gap-2 rounded-xl bg-blue-600 px-5 py-3 text-sm font-bold text-white transition-all duration-200 hover:-translate-y-0.5 hover:bg-blue-700 active:translate-y-0 active:scale-[.98] disabled:cursor-not-allowed disabled:bg-slate-300 disabled:hover:translate-y-0"
                            @click="confirmPackage(packageOption)"
                        >
                            <LoadingSpinner v-if="confirmingPackageId === packageOption.id" :size="15" label="Preparando pago" />
                            <AppIcon v-else name="credit-card" :size="15" />
                            {{ confirmingPackageId === packageOption.id ? 'Preparando pago…' : 'Pagar $1 MXN' }}
                        </button>
                    </div>
                </article>
            </div>

            <section v-else class="rounded-3xl border border-dashed border-slate-300 bg-white px-6 py-12 text-center shadow-sm">
                <span class="mx-auto grid size-14 place-items-center rounded-2xl bg-blue-50 text-blue-600 animate-float">
                    <AppIcon name="layout-grid" :size="27" :stroke-width="1.6" />
                </span>
                <h2 class="mt-4 text-lg font-bold text-slate-950">Aún no hay paquetes recomendados</h2>
                <p class="mx-auto mt-2 max-w-lg text-sm leading-6 text-slate-500">{{ Number(event.total_budget) > 0 ? `No encontramos paquetes de ${event.category} dentro de tu presupuesto disponible. Puedes volver a tu evento y ajustarlo.` : 'Primero define el presupuesto en la pestaña «Info» de tu evento para ver recomendaciones.' }}</p>
                <Link :href="`/events/${event.id}`" class="mt-5 inline-flex min-h-11 items-center justify-center rounded-xl bg-blue-600 px-5 py-3 text-sm font-bold text-white transition hover:bg-blue-700">Volver a mi evento</Link>
            </section>

            <section v-if="!isLoading && providers.length" class="rounded-3xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6" aria-labelledby="providers-title">
                <h2 id="providers-title" class="text-lg font-bold text-slate-950">Proveedores disponibles</h2>
                <p class="mt-1 text-sm text-slate-500">{{ visibleProviders.length }} de {{ providers.length }}. Contáctalos directamente; el pago en línea es por paquete.</p>
                <ul class="mt-4 grid gap-3 md:grid-cols-2">
                    <li v-for="provider in visibleProviders" :key="provider.id" class="rounded-2xl border border-slate-100 p-4">
                        <div class="flex items-start justify-between gap-3">
                            <div class="min-w-0">
                                <p class="text-xs font-bold uppercase tracking-wide text-blue-600">{{ provider.category }}</p>
                                <p class="mt-0.5 font-semibold text-slate-900">{{ provider.name }}</p>
                            </div>
                            <p class="shrink-0 text-sm font-bold text-slate-800">{{ formatCurrency(provider.price) }}</p>
                        </div>
                        <p v-if="provider.description" class="mt-2 text-sm text-slate-600">{{ provider.description }}</p>
                        <p class="mt-2 text-xs text-slate-500"><template v-if="provider.capacity">Hasta {{ provider.capacity }} personas · </template>{{ provider.contact_info || 'Sin contacto registrado' }}</p>
                        <p v-if="Number(provider.price) > availableBudget" class="mt-1 text-xs font-semibold text-rose-600">Supera tu presupuesto disponible</p>
                    </li>
                </ul>
            </section>
        </div>
    </AuthenticatedLayout>
</template>
