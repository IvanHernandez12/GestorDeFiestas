/**
 * @empresa Bigbitbyte
 * @autor Carlos González Laines
 * @asistencia Claude (IA)
 * @creado 03/diciembre/2026
 * @modificado 05/diciembre/2026
 * @descripción Valores iniciales de la ficha de proveedor para los formularios.
 */

export function providerValues(provider = null) {
    return {
        business_name: provider?.name ?? '',
        category: provider?.category ?? '',
        price: provider?.price ?? '',
        capacity: provider?.capacity ?? '',
        contact_info: provider?.contact_info ?? '',
        description: provider?.description ?? '',
        is_listed: provider ? Boolean(provider.is_active) : true,
    };
}
