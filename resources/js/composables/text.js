/**
 * @empresa Bigbitbyte
 * @autor Carlos González Laines
 * @asistencia Claude (IA)
 * @creado 05/diciembre/2026
 * @modificado 05/diciembre/2026
 * @descripción Utilidades de texto: plurales, importes, fechas y búsquedas sin distinguir acentos.
 */

/** Cantidad con su palabra en singular o plural: plural(1, 'evento') → «1 evento». */
export function plural(count, singular, many = `${singular}s`) {
    const total = Number(count ?? 0);

    return `${new Intl.NumberFormat('es-MX').format(total)} ${total === 1 ? singular : many}`;
}

/** Importe en pesos mexicanos; los centavos solo aparecen cuando existen. */
export function money(value) {
    const amount = Number(value ?? 0);

    return new Intl.NumberFormat('es-MX', { style: 'currency', currency: 'MXN', minimumFractionDigits: Number.isInteger(amount) ? 0 : 2 }).format(amount);
}

/** Fecha «2026-12-26» como «26 de diciembre de 2026», sin cambiar de día por la zona horaria. */
export function longDate(value) {
    return new Intl.DateTimeFormat('es-MX', { dateStyle: 'long', timeZone: 'UTC' }).format(new Date(`${String(value).slice(0, 10)}T00:00:00Z`));
}

/** Texto en minúsculas y sin acentos, para comparar lo que se escribe en un buscador. */
export function searchable(value) {
    return String(value ?? '').normalize('NFD').replace(/\p{Diacritic}/gu, '').toLowerCase().trim();
}
