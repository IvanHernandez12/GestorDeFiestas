/**
 * @empresa Bigbitbyte
 * @autor Antigravity
 * @creado 08/diciembre/2026
 * @descripción Resuelve el icono y paleta visual representativos según la categoría del proveedor.
 */

import { searchable } from './text';

const SERVICE_VISUAL_RULES = [
    {
        keywords: ['banquete', 'comida', 'catering', 'taquiza', 'alimento', 'gastronomia'],
        icon: 'utensils',
        surfaceClass: 'bg-gradient-to-br from-amber-50 to-orange-100/70',
        badgeClass: 'bg-white text-amber-700 ring-1 ring-amber-200',
        pillClass: 'bg-amber-100/90 text-amber-800',
    },
    {
        keywords: ['pastel', 'reposteria', 'dulce', 'postre', 'mesa de dulces'],
        icon: 'cake',
        surfaceClass: 'bg-gradient-to-br from-rose-50 to-pink-100/70',
        badgeClass: 'bg-white text-rose-700 ring-1 ring-rose-200',
        pillClass: 'bg-rose-100/90 text-rose-800',
    },
    {
        keywords: ['sonido', 'musica', 'audio', 'dj', 'grupo', 'banda', 'mariachi'],
        icon: 'music',
        surfaceClass: 'bg-gradient-to-br from-violet-50 to-purple-100/70',
        badgeClass: 'bg-white text-violet-700 ring-1 ring-violet-200',
        pillClass: 'bg-violet-100/90 text-violet-800',
    },
    {
        keywords: ['foto', 'video', 'fotografia', 'cabina', 'studio'],
        icon: 'camera',
        surfaceClass: 'bg-gradient-to-br from-sky-50 to-blue-100/70',
        badgeClass: 'bg-white text-sky-700 ring-1 ring-sky-200',
        pillClass: 'bg-sky-100/90 text-sky-800',
    },
    {
        keywords: ['pista', 'iluminacion', 'luces'],
        icon: 'sparkles',
        surfaceClass: 'bg-gradient-to-br from-indigo-50 to-blue-100/70',
        badgeClass: 'bg-white text-indigo-700 ring-1 ring-indigo-200',
        pillClass: 'bg-indigo-100/90 text-indigo-800',
    },
    {
        keywords: ['decoracion', 'jardin', 'flor', 'finca', 'arreglo'],
        icon: 'flower',
        surfaceClass: 'bg-gradient-to-br from-emerald-50 to-teal-100/70',
        badgeClass: 'bg-white text-emerald-700 ring-1 ring-emerald-200',
        pillClass: 'bg-emerald-100/90 text-emerald-800',
    },
    {
        keywords: ['salon', 'recinto', 'hacienda'],
        icon: 'building',
        surfaceClass: 'bg-gradient-to-br from-teal-50 to-cyan-100/70',
        badgeClass: 'bg-white text-teal-700 ring-1 ring-teal-200',
        pillClass: 'bg-teal-100/90 text-teal-800',
    },
    {
        keywords: ['animacion', 'inflable', 'payaso', 'show', 'entretenimiento'],
        icon: 'party',
        surfaceClass: 'bg-gradient-to-br from-fuchsia-50 to-pink-100/70',
        badgeClass: 'bg-white text-fuchsia-700 ring-1 ring-fuchsia-200',
        pillClass: 'bg-fuchsia-100/90 text-fuchsia-800',
    },
];

const DEFAULT_VISUAL = {
    icon: 'sparkles',
    surfaceClass: 'bg-gradient-to-br from-blue-50 to-slate-100',
    badgeClass: 'bg-white text-blue-700 ring-1 ring-blue-200',
    pillClass: 'bg-blue-100/90 text-blue-800',
};

/**
 * Devuelve icono y clases visuales acorde a la categoría o servicios del proveedor.
 */
export function providerVisual(category, services = []) {
    const haystack = searchable([
        category,
        ...services.map((service) => service?.category || service?.name),
    ].filter(Boolean).join(' '));

    return SERVICE_VISUAL_RULES.find((rule) => rule.keywords.some((word) => haystack.includes(word))) ?? DEFAULT_VISUAL;
}
