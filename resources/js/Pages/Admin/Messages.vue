<script setup>
/**
 * @empresa Bigbitbyte
 * @autor Carlos González Laines
 * @asistencia Claude (IA)
 * @creado 05/diciembre/2026
 * @modificado 05/diciembre/2026
 * @descripción Bandeja del superadministrador para los mensajes de contacto.
 */

import { ref } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import AppIcon from '../../Components/AppIcon.vue';
import ConfirmDialog from '../../Components/ConfirmDialog.vue';
import StatusBadge from '../../Components/StatusBadge.vue';
import AuthenticatedLayout from '../../Layouts/AuthenticatedLayout.vue';

defineProps({
    messages: { type: Object, required: true },
    pending: { type: Number, required: true },
});

const toDelete = ref(null);
const isDeleting = ref(false);

function toggle(message) {
    router.patch(`/admin/messages/${message.id}`, {}, { preserveScroll: true });
}

function destroy() {
    isDeleting.value = true;
    router.delete(`/admin/messages/${toDelete.value.id}`, {
        preserveScroll: true,
        onFinish: () => {
            isDeleting.value = false;
            toDelete.value = null;
        },
    });
}
</script>

<template>
    <Head title="Mensajes de contacto" />

    <AuthenticatedLayout>
        <div class="space-y-6">
            <div>
                <p class="text-xs font-bold uppercase tracking-[0.16em] text-blue-600">Superadministrador</p>
                <h1 class="mt-1 text-3xl font-bold tracking-tight text-slate-950">Mensajes de contacto</h1>
                <p class="mt-2 text-sm text-slate-600">{{ pending }} por atender</p>
            </div>

            <p v-if="!messages.data.length" class="rounded-3xl border border-slate-200 bg-white p-8 text-center text-sm text-slate-600">Todavía no hay mensajes.</p>

            <article v-for="message in messages.data" :key="message.id" class="rounded-3xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div class="min-w-0">
                        <h2 class="text-base font-bold text-slate-950">{{ message.name }}</h2>
                        <a :href="`mailto:${message.email}`" class="break-all text-sm font-semibold text-blue-700 hover:underline">{{ message.email }}</a>
                        <p class="text-xs text-slate-500">{{ message.received_at }}</p>
                    </div>
                    <StatusBadge :status="message.is_attended ? 'success' : 'warning'" :label="message.is_attended ? 'Atendido' : 'Pendiente'" />
                </div>
                <p class="mt-4 whitespace-pre-line break-words text-sm leading-6 text-slate-700">{{ message.message }}</p>
                <div class="mt-4 flex flex-wrap gap-2 border-t border-slate-100 pt-4">
                    <button type="button" class="inline-flex min-h-11 items-center gap-1.5 rounded-xl border border-slate-200 px-3 text-xs font-bold text-slate-700 hover:border-blue-300 hover:text-blue-700" @click="toggle(message)">
                        <AppIcon :name="message.is_attended ? 'restore' : 'check'" :size="14" />{{ message.is_attended ? 'Marcar pendiente' : 'Marcar atendido' }}
                    </button>
                    <button type="button" class="inline-flex min-h-11 items-center gap-1.5 rounded-xl border border-rose-200 px-3 text-xs font-bold text-rose-700 hover:bg-rose-50" @click="toDelete = message">
                        <AppIcon name="trash" :size="14" />Eliminar
                    </button>
                </div>
            </article>

            <nav v-if="messages.last_page > 1" class="flex justify-between gap-3 text-sm font-bold" aria-label="Paginación">
                <Link v-if="messages.prev_page_url" :href="messages.prev_page_url" class="min-h-11 rounded-xl border border-slate-200 bg-white px-4 py-3">Anteriores</Link>
                <span v-else></span>
                <Link v-if="messages.next_page_url" :href="messages.next_page_url" class="min-h-11 rounded-xl border border-slate-200 bg-white px-4 py-3">Siguientes</Link>
            </nav>
        </div>

        <ConfirmDialog :open="Boolean(toDelete)" title="Eliminar mensaje" :message="`Se borrará definitivamente el mensaje de ${toDelete?.name ?? ''}.`" :loading="isDeleting" @confirm="destroy" @cancel="toDelete = null" />
    </AuthenticatedLayout>
</template>
