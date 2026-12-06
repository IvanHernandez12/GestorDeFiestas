<script setup>
/**
 * @empresa Bigbitbyte
 * @autor Carlos González Laines
 * @asistencia Claude (IA)
 * @creado 03/diciembre/2026
 * @modificado 05/diciembre/2026
 * @descripción Campos de la ficha de un proveedor, compartidos entre administración y panel propio.
 */

defineProps({
    form: { type: Object, required: true },
});

const inputClass = 'mt-1 min-h-11 w-full rounded-xl border border-slate-200 bg-white px-3 text-sm font-normal text-slate-900 outline-none focus:border-blue-400 focus:ring-4 focus:ring-blue-50';
const fields = [
    { key: 'business_name', label: 'Nombre comercial', type: 'text', required: true },
    { key: 'category', label: 'Categoría', type: 'text', required: true, list: 'provider-categories' },
    { key: 'price', label: 'Precio de referencia (MXN)', type: 'number', required: true, min: 1, step: '0.01' },
    { key: 'capacity', label: 'Capacidad (personas, opcional)', type: 'number', min: 1 },
    { key: 'contact_info', label: 'Contacto (teléfono o correo)', type: 'text', required: true },
];
const categories = ['Banquete', 'Comida', 'Repostería', 'Jardín', 'Salón', 'Sonido', 'Pista', 'Foto y Video', 'Animación', 'Inflables', 'Mesa de Dulces'];
</script>

<template>
    <div class="grid gap-4 sm:grid-cols-2">
        <label v-for="field in fields" :key="field.key" class="text-sm font-semibold text-slate-700">
            {{ field.label }}<span v-if="field.required" class="text-rose-600" aria-hidden="true"> *</span>
            <input v-model="form[field.key]" :type="field.type" :required="field.required" :min="field.min" :step="field.step" :list="field.list" :class="inputClass">
            <span v-if="form.errors[field.key]" class="mt-1 block text-xs font-semibold text-rose-700" role="alert">{{ form.errors[field.key] }}</span>
        </label>
        <datalist id="provider-categories"><option v-for="category in categories" :key="category" :value="category" /></datalist>
        <label class="text-sm font-semibold text-slate-700 sm:col-span-2">
            Descripción
            <textarea v-model="form.description" rows="3" maxlength="2000" :class="[inputClass, 'py-2']"></textarea>
            <span v-if="form.errors.description" class="mt-1 block text-xs font-semibold text-rose-700" role="alert">{{ form.errors.description }}</span>
        </label>
        <label class="flex min-h-11 items-center gap-2.5 text-sm font-semibold text-slate-700 sm:col-span-2">
            <input v-model="form.is_listed" type="checkbox" class="size-4 rounded border-slate-300 text-blue-600">
            Publicar en la lista de proveedores disponibles
        </label>
    </div>
</template>
