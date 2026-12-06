<script setup>
/**
 * @empresa Bigbitbyte
 * @autor Ivan Hernandez Hinojosa
 * @asistencia Claude (IA)
 * @creado 24/noviembre/2026
 * @modificado 05/diciembre/2026
 * @descripción Presenta el formulario de registro web.
 */

import { Head, Link, router } from '@inertiajs/vue3';
import { computed, reactive, ref } from 'vue';
import AppIcon from '../../Components/AppIcon.vue';
import PrivacyNotice from '../../Components/PrivacyNotice.vue';
import LoadingSpinner from '../../Components/LoadingSpinner.vue';

const form = reactive({
    name: '',
    email: '',
    password: '',
    password_confirmation: '',
});

const errors = reactive({});
const showPassword = ref(false);
const showPasswordConfirmation = ref(false);
const processing = ref(false);
const requestError = ref('');
const capsLock = ref(false);
const passwordStrength = computed(() => {
    if (!form.password) {
        return 0;
    }

    let score = 0;

    if (form.password.length >= 8) score += 1;
    if (form.password.length >= 12) score += 1;
    if (/[a-z]/.test(form.password) && /[A-Z]/.test(form.password)) score += 1;
    if (/\d/.test(form.password)) score += 1;
    if (/[^A-Za-z0-9]/.test(form.password)) score += 1;

    return Math.max(1, Math.min(4, score));
});
const passwordStrengthMeta = computed(() => [
    { label: 'Muy débil', text: 'text-rose-600', bar: 'bg-rose-500' },
    { label: 'Débil', text: 'text-orange-600', bar: 'bg-orange-500' },
    { label: 'Media', text: 'text-amber-600', bar: 'bg-amber-500' },
    { label: 'Fuerte', text: 'text-emerald-600', bar: 'bg-emerald-500' },
][passwordStrength.value - 1] ?? { label: 'Muy débil', text: 'text-rose-600', bar: 'bg-rose-500' });

function clearErrors() {
    Object.keys(errors).forEach((field) => delete errors[field]);
    requestError.value = '';
}

async function submit() {
    clearErrors();
    processing.value = true;

    try {
        const response = await fetch('/api/register', {
            method: 'POST',
            headers: {
                Accept: 'application/json',
                'Content-Type': 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
            },
            body: JSON.stringify(form),
        });
        const payload = await response.json().catch(() => ({}));

        if (!response.ok) {
            Object.entries(payload.errors ?? {}).forEach(([field, messages]) => {
                errors[field] = messages[0];
            });
            requestError.value = payload.errors
                ? 'Revisa los campos marcados.'
                : (payload.message ?? 'No se pudo crear la cuenta. Revisa los datos e inténtalo de nuevo.');
            processing.value = false;

            return;
        }

        if (!payload.token) {
            requestError.value = 'La cuenta se creó, pero no se recibió el token de acceso.';
            processing.value = false;

            return;
        }

        localStorage.setItem('auth_token', payload.token);

        router.post('/login', {
            email: form.email,
            password: form.password,
        }, {
            onError: () => {
                localStorage.removeItem('auth_token');
                requestError.value = 'La cuenta se creó, pero no se pudo iniciar la sesión web. Intenta iniciar sesión.';
            },
            onFinish: () => {
                processing.value = false;
            },
        });
    } catch {
        requestError.value = 'No se pudo conectar con el servidor. Inténtalo de nuevo.';
        processing.value = false;
    }
}
</script>

<template>
    <Head title="Crear cuenta" />

    <main class="relative grid min-h-screen place-items-center overflow-hidden bg-slate-950 px-5 py-12">
        <div class="animate-float pointer-events-none absolute -left-36 -top-40 size-[28rem] rounded-full bg-blue-500/15 blur-3xl"></div>
        <div class="animate-float pointer-events-none absolute -bottom-44 -right-20 size-[32rem] rounded-full bg-violet-500/10 blur-3xl [animation-delay:-3s]"></div>

        <div class="animate-fade-up relative w-full max-w-md">
            <div class="mb-8 flex items-center justify-center gap-3 text-white">
                <img :src="'/references/LogoBigBitByte.png'" alt="" width="48" height="48" class="size-12 rounded-2xl bg-slate-900 object-cover shadow-lg shadow-blue-950/50 ring-1 ring-white/10">
                <span class="text-xl font-bold tracking-tight">Bigbitbyte</span>
            </div>

            <section class="rounded-3xl border border-white/10 bg-white p-7 shadow-2xl shadow-black/30 sm:p-9">
                <p class="text-xs font-bold uppercase tracking-[0.18em] text-blue-600">Gestor de eventos</p>
                <h1 class="mt-2 text-3xl font-bold tracking-tight text-slate-950">Crea tu cuenta</h1>
                <p class="mt-2 text-sm leading-6 text-slate-500">Regístrate para empezar a organizar tus eventos.</p>

                <form class="mt-7 space-y-5" @submit.prevent="submit">
                    <div>
                        <label for="name" class="mb-2 block text-sm font-semibold text-slate-700">Nombre</label>
                        <div class="relative">
                            <AppIcon name="user" :size="17" class="pointer-events-none absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400" />
                            <input id="name" v-model="form.name" type="text" autocomplete="name" required autofocus maxlength="255" placeholder="Tu nombre" class="w-full rounded-xl border border-slate-200 bg-white py-3 pl-10 pr-4 text-sm text-slate-900 outline-none transition placeholder:text-slate-400 focus:border-blue-400 focus:ring-4 focus:ring-blue-50">
                        </div>
                        <p v-if="errors.name" class="mt-1.5 text-xs font-medium text-rose-600">{{ errors.name }}</p>
                    </div>

                    <div>
                        <label for="email" class="mb-2 block text-sm font-semibold text-slate-700">Correo electrónico</label>
                        <div class="relative">
                            <AppIcon name="mail" :size="17" class="pointer-events-none absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400" />
                            <input id="email" v-model="form.email" type="email" autocomplete="email" required maxlength="255" placeholder="tu@correo.com" class="w-full rounded-xl border border-slate-200 bg-white py-3 pl-10 pr-4 text-sm text-slate-900 outline-none transition placeholder:text-slate-400 focus:border-blue-400 focus:ring-4 focus:ring-blue-50">
                        </div>
                        <p v-if="errors.email" class="mt-1.5 text-xs font-medium text-rose-600">{{ errors.email }}</p>
                    </div>

                    <div>
                        <label for="password" class="mb-2 block text-sm font-semibold text-slate-700">Contraseña</label>
                        <div class="relative">
                            <AppIcon name="lock" :size="17" class="pointer-events-none absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400" />
                            <input id="password" v-model="form.password" :type="showPassword ? 'text' : 'password'" autocomplete="new-password" required maxlength="255" placeholder="Mínimo 8 caracteres" class="w-full rounded-xl border border-slate-200 bg-white py-3 pl-10 pr-12 text-sm text-slate-900 outline-none transition placeholder:text-slate-400 focus:border-blue-400 focus:ring-4 focus:ring-blue-50" @keydown="capsLock = $event.getModifierState('CapsLock')" @keyup="capsLock = $event.getModifierState('CapsLock')" @blur="capsLock = false">
                            <button
                                type="button"
                                class="absolute right-2 top-1/2 grid size-8 -translate-y-1/2 place-items-center rounded-lg text-slate-400 transition hover:bg-slate-100 hover:text-slate-700 focus:outline-none focus:ring-2 focus:ring-blue-200"
                                :aria-label="showPassword ? 'Ocultar contraseña' : 'Mostrar contraseña'"
                                :aria-pressed="showPassword"
                                @click="showPassword = !showPassword"
                            >
                                <AppIcon :name="showPassword ? 'eye-off' : 'eye'" :size="17" />
                            </button>
                        </div>
                        <div v-if="form.password" class="mt-2">
                            <div class="flex items-center justify-between gap-3 text-xs font-semibold">
                                <span class="text-slate-500">Fortaleza de la contraseña</span>
                                <span :class="passwordStrengthMeta.text">{{ passwordStrengthMeta.label }}</span>
                            </div>
                            <div class="mt-1.5 grid grid-cols-4 gap-1">
                                <span v-for="index in 4" :key="index" class="h-1.5 rounded-full transition-colors duration-300" :class="index <= passwordStrength ? passwordStrengthMeta.bar : 'bg-slate-200'"></span>
                            </div>
                        </div>
                        <p v-if="capsLock" class="mt-1.5 inline-flex items-center gap-1.5 rounded-lg bg-amber-50 px-2.5 py-1.5 text-xs font-semibold text-amber-700" role="status">
                            <AppIcon name="alert-triangle" :size="13" />
                            Bloq Mayús está activado.
                        </p>
                        <p v-if="errors.password" class="mt-1.5 text-xs font-medium text-rose-600">{{ errors.password }}</p>
                    </div>

                    <div>
                        <label for="password_confirmation" class="mb-2 block text-sm font-semibold text-slate-700">Confirmar contraseña</label>
                        <div class="relative">
                            <AppIcon name="lock" :size="17" class="pointer-events-none absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400" />
                            <input id="password_confirmation" v-model="form.password_confirmation" :type="showPasswordConfirmation ? 'text' : 'password'" autocomplete="new-password" required maxlength="255" placeholder="Repite tu contraseña" class="w-full rounded-xl border border-slate-200 bg-white py-3 pl-10 pr-12 text-sm text-slate-900 outline-none transition placeholder:text-slate-400 focus:border-blue-400 focus:ring-4 focus:ring-blue-50">
                            <button
                                type="button"
                                class="absolute right-2 top-1/2 grid size-8 -translate-y-1/2 place-items-center rounded-lg text-slate-400 transition hover:bg-slate-100 hover:text-slate-700 focus:outline-none focus:ring-2 focus:ring-blue-200"
                                :aria-label="showPasswordConfirmation ? 'Ocultar confirmación de contraseña' : 'Mostrar confirmación de contraseña'"
                                :aria-pressed="showPasswordConfirmation"
                                @click="showPasswordConfirmation = !showPasswordConfirmation"
                            >
                                <AppIcon :name="showPasswordConfirmation ? 'eye-off' : 'eye'" :size="17" />
                            </button>
                        </div>
                    </div>

                    <div v-if="requestError" role="alert" class="animate-pop-in flex items-start gap-2.5 rounded-xl bg-rose-50 px-4 py-3 text-sm font-medium text-rose-700">
                        <AppIcon name="alert-triangle" :size="17" class="mt-0.5 shrink-0" />
                        {{ requestError }}
                    </div>

                    <button type="submit" :disabled="processing" class="group flex min-h-12 w-full items-center justify-center gap-2 rounded-xl bg-blue-600 px-5 py-3 text-sm font-bold text-white shadow-lg shadow-blue-600/20 transition-all duration-200 hover:-translate-y-0.5 hover:bg-blue-700 hover:shadow-xl active:translate-y-0 active:scale-[.99] disabled:cursor-wait disabled:opacity-70">
                        <LoadingSpinner v-if="processing" :size="16" label="Creando cuenta" />
                        {{ processing ? 'Creando cuenta…' : 'Crear cuenta' }}
                        <AppIcon v-if="!processing" name="arrow-right" :size="16" class="transition-transform duration-200 group-hover:translate-x-0.5" />
                    </button>

                    <PrivacyNotice data="tu nombre, correo y contraseña" purpose="crear y proteger tu cuenta y organizar tus eventos" accepts-terms />
                </form>

                <p class="mt-6 text-center text-sm text-slate-500">
                    ¿Ya tienes cuenta?
                    <Link href="/login" class="group inline-flex items-center gap-1 font-semibold text-blue-600 transition hover:text-blue-700">
                        Inicia sesión
                        <AppIcon name="arrow-right" :size="13" class="transition-transform duration-200 group-hover:translate-x-0.5" />
                    </Link>
                </p>
            </section>

            <p class="mt-6 text-center text-xs text-slate-400">Bigbitbyte · Gestor de eventos</p>
        </div>
    </main>
</template>
