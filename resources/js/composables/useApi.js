/**
 * @empresa Bigbitbyte
 * @autor Carlos González Laines
 * @asistencia Claude (IA)
 * @creado 03/diciembre/2026
 * @modificado 05/diciembre/2026
 * @descripción Realiza peticiones a la API con protección CSRF.
 */

function xsrfToken() {
    const cookie = document.cookie.split('; ').find((entry) => entry.startsWith('XSRF-TOKEN='));

    return cookie ? decodeURIComponent(cookie.slice('XSRF-TOKEN='.length)) : '';
}

export async function requestApi(url, { method = 'GET', body = null } = {}) {
    const isForm = body instanceof FormData;
    const response = await fetch(url, {
        method,
        credentials: 'same-origin',
        headers: {
            Accept: 'application/json',
            'X-Requested-With': 'XMLHttpRequest',
            'X-XSRF-TOKEN': xsrfToken(),
            ...(body && !isForm ? { 'Content-Type': 'application/json' } : {}),
        },
        body: body && !isForm ? JSON.stringify(body) : body,
    });
    const data = await response.json().catch(() => ({}));

    if (!response.ok) {
        throw new Error(Object.values(data.errors ?? {})[0]?.[0] || data.message || 'No fue posible completar la operación.');
    }

    return data;
}
