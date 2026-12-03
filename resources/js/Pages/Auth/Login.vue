<script setup>
/**
 * @empresa Bigbitbyte
 * @autor Ivan Hernandez Hinojosa
 * @creado 24/noviembre/2026
 * @modificado 24/noviembre/2026
 * @descripción Presenta el formulario de inicio de sesión web.
 */

import { ref } from 'vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import AppIcon from '../../Components/AppIcon.vue';
import LoadingSpinner from '../../Components/LoadingSpinner.vue';

const form = useForm({
    email: '',
    password: '',
});
const showPassword = ref(false);
const capsLock = ref(false);

function submit() {
    form.post('/login');
}
</script>

<template>
    <Head title="Iniciar sesión" />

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
                <h1 class="mt-2 text-2xl font-bold tracking-tight text-slate-950">Te damos la bienvenida</h1>
                <p class="mt-2 text-sm leading-6 text-slate-500">Inicia sesión para continuar con la organización de tus eventos.</p>

                <form class="mt-7 space-y-5" @submit.prevent="submit">
                    <div>
                        <label for="email" class="mb-2 block text-sm font-semibold text-slate-700">Correo electrónico</label>
                        <div class="relative">
                            <AppIcon name="mail" :size="17" class="pointer-events-none absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400" />
                            <input id="email" v-model="form.email" type="email" autocomplete="username" required autofocus placeholder="tu@correo.com" class="w-full rounded-xl border border-slate-200 bg-white py-3 pl-10 pr-4 text-sm text-slate-900 outline-none transition placeholder:text-slate-400 focus:border-blue-400 focus:ring-4 focus:ring-blue-50" :aria-invalid="Boolean(form.errors.email)" aria-describedby="login-email-error" @input="form.clearErrors('email')">
                        </div>
                        <p v-if="form.errors.email" id="login-email-error" class="mt-1.5 text-xs font-medium text-rose-600">{{ form.errors.email }}</p>
                    </div>

                    <div>
                        <label for="password" class="mb-2 block text-sm font-semibold text-slate-700">Contraseña</label>
                        <div class="relative">
                            <AppIcon name="lock" :size="17" class="pointer-events-none absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400" />
                            <input id="password" v-model="form.password" :type="showPassword ? 'text' : 'password'" autocomplete="current-password" required placeholder="Tu contraseña" class="w-full rounded-xl border border-slate-200 bg-white py-3 pl-10 pr-12 text-sm text-slate-900 outline-none transition placeholder:text-slate-400 focus:border-blue-400 focus:ring-4 focus:ring-blue-50" :aria-invalid="Boolean(form.errors.password)" aria-describedby="login-password-error" @input="form.clearErrors('password')" @keydown="capsLock = $event.getModifierState('CapsLock')" @keyup="capsLock = $event.getModifierState('CapsLock')" @blur="capsLock = false">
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
                        <p v-if="capsLock" class="mt-1.5 inline-flex items-center gap-1.5 rounded-lg bg-amber-50 px-2.5 py-1.5 text-xs font-semibold text-amber-700" role="status">
                            <AppIcon name="alert-triangle" :size="13" />
                            Bloq Mayús está activado.
                        </p>
                        <p v-if="form.errors.password" id="login-password-error" class="mt-1.5 text-xs font-medium text-rose-600">{{ form.errors.password }}</p>
                    </div>

                    <button type="submit" :disabled="form.processing" class="group flex min-h-12 w-full items-center justify-center gap-2 rounded-xl bg-blue-600 px-5 py-3 text-sm font-bold text-white shadow-lg shadow-blue-600/20 transition-all duration-200 hover:-translate-y-0.5 hover:bg-blue-700 hover:shadow-xl active:translate-y-0 active:scale-[.99] disabled:cursor-wait disabled:opacity-70">
                        <LoadingSpinner v-if="form.processing" :size="16" label="Ingresando" />
                        {{ form.processing ? 'Ingresando…' : 'Iniciar sesión' }}
                        <AppIcon v-if="!form.processing" name="arrow-right" :size="16" class="transition-transform duration-200 group-hover:translate-x-0.5" />
                    </button>
                </form>

                <p class="mt-6 text-center text-sm text-slate-500">
                    ¿No tienes cuenta?
                    <Link href="/register" class="group inline-flex items-center gap-1 font-semibold text-blue-600 transition hover:text-blue-700">
                        Regístrate aquí
                        <AppIcon name="arrow-right" :size="13" class="transition-transform duration-200 group-hover:translate-x-0.5" />
                    </Link>
                </p>
            </section>

            <p class="mt-6 text-center text-xs text-slate-400">Bigbitbyte · Gestor de eventos</p>
        </div>
    </main>
</template>
