<script setup>
/**
 * @empresa Bigbitbyte
 * @autor Carlos González Laines
 * @asistencia Claude (IA)
 * @creado 05/diciembre/2026
 * @modificado 05/diciembre/2026
 * @descripción Presenta los documentos legales públicos.
 */

import { Head, Link } from '@inertiajs/vue3';
import AppIcon from '../../Components/AppIcon.vue';

defineProps({
    document: { type: Object, required: true },
    slug: { type: String, required: true },
    links: { type: Array, required: true },
    updatedAt: { type: String, required: true },
    isDraft: { type: Boolean, required: true },
});
</script>

<template>
    <Head :title="document.title" />

    <div class="app-surface min-h-screen text-slate-600">
        <header class="border-b border-slate-200 bg-white">
            <div class="mx-auto flex max-w-4xl flex-wrap items-center justify-between gap-3 px-5 py-4">
                <Link href="/" class="flex items-center gap-3">
                    <img :src="'/references/LogoBigBitByte.png'" alt="Logo de Bigbitbyte" width="40" height="40" class="size-10 rounded-xl bg-slate-900 object-cover">
                    <span class="text-lg font-bold tracking-tight text-slate-950">Bigbitbyte</span>
                </Link>
                <Link href="/" class="inline-flex min-h-11 items-center gap-2 text-sm font-semibold text-blue-700 hover:underline">
                    <AppIcon name="arrow-left" :size="16" /> Volver al inicio
                </Link>
            </div>
        </header>

        <main class="mx-auto max-w-4xl px-5 py-10">
            <nav class="flex flex-wrap gap-2" aria-label="Documentos legales">
                <Link
                    v-for="link in links"
                    :key="link.slug"
                    :href="`/${link.slug}`"
                    class="inline-flex min-h-11 items-center rounded-xl border px-4 text-sm font-semibold transition-colors"
                    :class="link.slug === slug ? 'border-blue-600 bg-blue-600 text-white' : 'border-slate-200 bg-white text-slate-600 hover:border-blue-200 hover:text-blue-700'"
                    :aria-current="link.slug === slug ? 'page' : undefined"
                >
                    {{ link.title }}
                </Link>
            </nav>

            <article class="animate-fade-up mt-6 rounded-3xl border border-slate-200 bg-white p-6 shadow-sm sm:p-10">
                <p v-if="isDraft" class="mb-6 flex items-start gap-3 rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm font-semibold text-amber-900" role="note">
                    <AppIcon name="alert-triangle" :size="18" class="mt-0.5 shrink-0" />
                    Borrador pendiente de datos del responsable y aprobación. Todavía no es un documento vigente.
                </p>

                <h1 class="text-3xl font-bold tracking-tight text-slate-950">{{ document.title }}</h1>
                <p class="mt-3 text-base leading-7">{{ document.summary }}</p>
                <p class="mt-2 text-xs text-slate-500">Última actualización: {{ updatedAt }}</p>

                <section v-for="section in document.sections" :key="section.heading" class="mt-8">
                    <h2 class="text-xl font-bold text-slate-950">{{ section.heading }}</h2>
                    <p v-for="paragraph in section.paragraphs" :key="paragraph" class="mt-3 text-sm leading-7">{{ paragraph }}</p>
                    <ul v-if="section.items" class="mt-3 list-disc space-y-2 pl-5 text-sm leading-6">
                        <li v-for="item in section.items" :key="item">{{ item }}</li>
                    </ul>
                    <p v-for="paragraph in section.after" :key="paragraph" class="mt-3 text-sm leading-7">{{ paragraph }}</p>
                </section>
            </article>
        </main>

        <footer class="px-5 pb-10 text-center text-xs text-slate-500">© 2026 Bigbitbyte · Gestor de eventos</footer>
    </div>
</template>
