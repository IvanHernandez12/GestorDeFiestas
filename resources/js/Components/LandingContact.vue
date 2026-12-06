<script setup>
/**
 * @empresa Bigbitbyte
 * @autor Carlos González Laines
 * @asistencia Claude (IA)
 * @creado 05/diciembre/2026
 * @modificado 05/diciembre/2026
 * @descripción Formulario público de contacto con aviso de privacidad y acceso opcional a WhatsApp.
 */

import { ref } from 'vue';
import { useForm } from '@inertiajs/vue3';
import AppIcon from './AppIcon.vue';
import LoadingSpinner from './LoadingSpinner.vue';
import PrivacyNotice from './PrivacyNotice.vue';

defineProps({
    whatsapp: { type: String, default: null },
});

const form = useForm({ name: '', email: '', message: '', website: '' });
const isSent = ref(false);
const fields = [
    { key: 'name', label: 'Nombre', type: 'text', max: 100, autocomplete: 'name' },
    { key: 'email', label: 'Correo electrónico', type: 'email', max: 255, autocomplete: 'email' },
];
const inputClass = 'mt-1.5 min-h-11 w-full rounded-xl border border-slate-200 bg-white px-3 py-2 text-base font-normal text-ink-heading outline-none focus:border-brand-500 focus:ring-4 focus:ring-brand-100';

function send() {
    isSent.value = false;
    form.post('/contacto', {
        preserveScroll: true,
        onSuccess: () => {
            form.reset();
            isSent.value = true;
        },
    });
}
</script>

<template>
    <form class="space-y-4 rounded-3xl border border-slate-200 bg-white p-6 shadow-sm sm:p-8" @submit.prevent="send">
        <div class="grid gap-4 sm:grid-cols-2">
            <label v-for="field in fields" :key="field.key" class="text-sm font-semibold text-ink-heading">{{ field.label }}
                <input v-model="form[field.key]" :type="field.type" :maxlength="field.max" :autocomplete="field.autocomplete" required :class="inputClass" :aria-invalid="Boolean(form.errors[field.key])">
                <span v-if="form.errors[field.key]" class="mt-1 block text-xs font-semibold text-rose-700" role="alert">{{ form.errors[field.key] }}</span>
            </label>
        </div>
        <label class="block text-sm font-semibold text-ink-heading">Mensaje
            <textarea v-model="form.message" rows="4" minlength="10" maxlength="2000" required :class="inputClass" :aria-invalid="Boolean(form.errors.message)"></textarea>
            <span v-if="form.errors.message" class="mt-1 block text-xs font-semibold text-rose-700" role="alert">{{ form.errors.message }}</span>
        </label>
        <div class="hidden" aria-hidden="true">
            <label>Sitio web <input v-model="form.website" type="text" tabindex="-1" autocomplete="off"></label>
        </div>

        <PrivacyNotice data="tu nombre, correo y mensaje" purpose="responder tu consulta" />

        <div class="flex flex-wrap items-center gap-3">
            <button type="submit" class="inline-flex min-h-12 items-center gap-2 rounded-full bg-brand-600 px-7 text-sm font-bold text-white hover:bg-brand-700 disabled:opacity-60" :disabled="form.processing">
                <LoadingSpinner v-if="form.processing" :size="15" label="Enviando" />
                <AppIcon v-else name="mail" :size="16" />
                {{ form.processing ? 'Enviando…' : 'Enviar mensaje' }}
            </button>
            <a v-if="whatsapp" :href="`https://wa.me/${whatsapp}`" target="_blank" rel="noopener noreferrer" class="inline-flex min-h-12 items-center gap-2 rounded-full border border-emerald-200 bg-emerald-50 px-6 text-sm font-bold text-emerald-800 hover:bg-emerald-100">
                <AppIcon name="phone" :size="16" /> Escribir por WhatsApp
            </a>
        </div>
        <p v-if="isSent" class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-semibold text-emerald-800" role="status">Recibimos tu mensaje. Gracias por escribirnos.</p>
        <p v-if="form.hasErrors && !Object.keys(form.errors).some((key) => ['name', 'email', 'message'].includes(key))" class="text-sm font-semibold text-rose-700" role="alert">No pudimos enviar el mensaje. Intenta de nuevo en un minuto.</p>
    </form>
</template>
