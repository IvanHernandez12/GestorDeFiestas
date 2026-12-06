<script setup>
/**
 * @empresa Bigbitbyte
 * @autor Carlos González Laines
 * @asistencia Claude (IA)
 * @creado 05/diciembre/2026
 * @modificado 05/diciembre/2026
 * @descripción Aviso de privacidad simplificado para las pantallas que recaban datos personales.
 */

import { computed } from 'vue';
import { usePage } from '@inertiajs/vue3';

defineProps({
    data: { type: String, required: true },
    purpose: { type: String, required: true },
    acceptsTerms: { type: Boolean, default: false },
});

const page = usePage();
const responsible = computed(() => page.props.legal?.responsible || '[responsable por definir]');
const address = computed(() => page.props.legal?.address || '[domicilio por definir]');
const email = computed(() => page.props.legal?.email || '[correo por definir]');
</script>

<template>
    <p class="text-xs leading-5 text-slate-500">
        {{ responsible }}, con domicilio en {{ address }}, trata {{ data }} para {{ purpose }}. Para limitar su uso o
        divulgación escribe a {{ email }}. Consulta el
        <a href="/privacidad" target="_blank" rel="noopener" class="font-semibold text-blue-700 underline">aviso de privacidad integral</a>.<template v-if="acceptsTerms">
            Al crear tu cuenta aceptas los
            <a href="/terminos" target="_blank" rel="noopener" class="font-semibold text-blue-700 underline">términos de servicio</a>.
        </template>
    </p>
</template>
