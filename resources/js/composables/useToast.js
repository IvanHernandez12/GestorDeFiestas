/**
 * @empresa Bigbitbyte
 * @autor Carlos González Laines
 * @asistencia Claude (IA)
 * @creado 02/diciembre/2026
 * @modificado 05/diciembre/2026
 * @descripción Administra la cola de notificaciones emergentes.
 */

import { reactive } from 'vue';

export const toasts = reactive([]);

let nextToastId = 1;
const timers = new Map();

export function dismissToast(id) {
    const index = toasts.findIndex((toast) => toast.id === id);

    if (index !== -1) {
        toasts.splice(index, 1);
    }

    if (timers.has(id)) {
        window.clearTimeout(timers.get(id));
        timers.delete(id);
    }
}

function pushToast(type, title, message = '', duration = 4200) {
    const id = nextToastId++;

    toasts.push({
        id,
        type,
        title: title || message,
        message: title ? message : '',
    });

    while (toasts.length > 4) {
        dismissToast(toasts[0].id);
    }

    timers.set(id, window.setTimeout(() => dismissToast(id), duration));

    return id;
}

export const notify = {
    success: (title, message = '', duration) => pushToast('success', title, message, duration),
    error: (title, message = '', duration) => pushToast('error', title, message, duration),
    warning: (title, message = '', duration) => pushToast('warning', title, message, duration),
    info: (title, message = '', duration) => pushToast('info', title, message, duration),
};
