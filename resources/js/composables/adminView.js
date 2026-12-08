/**
 * @empresa Bigbitbyte
 * @autor Carlos González Laines

 * @creado 05/diciembre/2026
 * @modificado 05/diciembre/2026
 * @descripción Textos y regreso a la lista compartidos por las vistas del superadministrador.
 */

export const roleLabels = {
    organizer: 'Organizador',
    provider: 'Proveedor',
    venue_owner: 'Dueño de salón',
    superadmin: 'Superadministrador',
};

/** Color de la etiqueta según la etapa del evento. */
export const phaseBadges = { planning: 'planning', event_day: 'today', summary: 'completed', past: 'archived', expired: 'archived' };

const LIST_KEY = 'admin.users.url';

/** Recuerda los filtros y la página de la lista para volver a ella. */
export function rememberUserList(url) {
    window.sessionStorage.setItem(LIST_KEY, url);
}

/** Dirección de la última lista vista, o la lista sin filtros. */
export function userListUrl() {
    return window.sessionStorage.getItem(LIST_KEY) ?? '/admin/users';
}
