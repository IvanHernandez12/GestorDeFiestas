<?php

/**
 * @empresa Bigbitbyte
 *
 * @autor Carlos González Laines
 *
 * @creado 05/diciembre/2026
 *
 * @modificado 05/diciembre/2026
 *
 * @descripción Contenido editable de las páginas públicas.
 */

return [

    // Ruta o URL de un video .mp4 o .webm. La sección de video solo aparece si existe.
    'video_url' => env('LANDING_VIDEO_URL'),

    // Número con lada internacional. El botón de WhatsApp solo aparece si existe.
    'whatsapp' => env('LANDING_WHATSAPP'),

    // Integrantes que autorizaron aparecer: ['name' => 'Nombre', 'role' => 'Puesto'].
    'team' => [],

    'event_types' => [
        [
            'name' => 'Boda',
            'headline' => 'Cada familia en su mesa',
            'points' => ['Categorías con color para separar familia y amigos', 'Plano 2D con escenario, pista y mesas', 'Cada invitado consulta su mesa y silla'],
            'sample' => ['title' => 'Boda de Ana y Luis', 'place' => 'Salón de ejemplo', 'table' => 'Mesa 3 · Silla 2'],
        ],
        [
            'name' => 'XV años',
            'headline' => 'Una lista que se confirma sola',
            'points' => ['Enlace de invitación por categoría', 'Confirmación desde el celular', 'Pase con código QR para cada invitado'],
            'sample' => ['title' => 'XV años de Sofía', 'place' => 'Jardín de ejemplo', 'table' => 'Mesa 1 · Silla 5'],
        ],
        [
            'name' => 'Cumpleaños',
            'headline' => 'Empieza gratis en reuniones pequeñas',
            'points' => ['Registro de invitados sin costo en el plan Gratuito', 'Respuestas de asistencia en un solo lugar', 'Reglamento del evento visible en la invitación'],
            'sample' => ['title' => 'Cumpleaños de Diego', 'place' => 'Terraza de ejemplo', 'table' => 'Mesa 2 · Silla 1'],
        ],
        [
            'name' => 'Graduación',
            'headline' => 'Grupos grandes sin hojas sueltas',
            'points' => ['Cupo por categoría de invitados', 'Reportes de asistencia y mesas desde el plan Intermedio', 'Registro de asistencia el día del evento'],
            'sample' => ['title' => 'Graduación Generación 2027', 'place' => 'Auditorio de ejemplo', 'table' => 'Mesa 8 · Silla 4'],
        ],
        [
            'name' => 'Evento corporativo',
            'headline' => 'Presupuesto y proveedores bajo control',
            'points' => ['Paquetes de proveedores según tu presupuesto', 'Exportación de reportes en CSV desde el plan Intermedio', 'Bitácora y folio en el plan Avanzado'],
            'sample' => ['title' => 'Cena anual de equipo', 'place' => 'Centro de eventos de ejemplo', 'table' => 'Mesa 4 · Silla 7'],
        ],
    ],

    'help' => [
        [
            'title' => 'Crear tu primer evento',
            'steps' => ['Crea tu cuenta e inicia sesión.', 'Elige «Crear evento» y escribe nombre, categoría y cantidad de invitados.', 'Elige la fecha: desde el fin de semana actual (o desde el lunes siguiente si es fin de semana) hasta 6 meses adelante.', 'Confirma la fecha. Después no se puede cambiar ni se puede eliminar el evento.'],
        ],
        [
            'title' => 'Invitar y recibir confirmaciones',
            'steps' => ['Abre tu evento y entra al apartado de invitados.', 'Registra invitados uno por uno o comparte el enlace de una categoría para que se registren.', 'Cada invitado abre su invitación en el navegador y confirma o rechaza.', 'Las confirmaciones se cierran el día del evento.'],
        ],
        [
            'title' => 'Acomodar el salón',
            'steps' => ['Disponible desde el plan Básico.', 'Abre el plano 2D y arrastra mesas y espacios; el sistema evita que se encimen.', 'Cada mesa admite hasta 8 personas.', 'En el plan Avanzado puedes usar el asistente de acomodo.'],
        ],
        [
            'title' => 'Presupuesto y proveedores',
            'steps' => ['Disponible desde el plan Básico.', 'Captura tu presupuesto total.', 'Elige un paquete y quita o agrega proveedores; el total se recalcula.', 'Los planes Intermedio y Avanzado aplican 10% de descuento en proveedores.'],
        ],
        [
            'title' => 'Cambiar de plan',
            'steps' => ['Entra a «Planes y precios» mientras tu evento esté en planeación.', 'Pagas solo la diferencia.', 'Todos tus eventos en curso suben de plan y conservan sus datos.', 'Ampliar sube el límite de invitados; no agrega mesas por sí solo.'],
        ],
        [
            'title' => 'El día del evento y después',
            'steps' => ['El día del evento la información queda en solo lectura y registras la asistencia.', 'En el plan Avanzado puedes subir fotos ese día y el siguiente.', 'Desde el segundo día el evento libera su lugar en tu plan y queda en consulta.', 'A partir del día 17 deja de mostrarse. Descarga antes tus fotos.'],
        ],
    ],

    'news' => [
        [
            'date' => '05 de diciembre de 2026',
            'title' => 'Página pública renovada',
            'items' => ['Capturas reales del sistema con datos ficticios', 'Demostración interactiva sin registro', 'Comparador y recomendador de planes', 'Centro de ayuda y formulario de contacto', 'Avisos de privacidad, términos, nivel de servicio y seguridad (borradores)'],
        ],
        [
            'date' => '05 de diciembre de 2026',
            'title' => 'Varios eventos a la vez',
            'items' => ['Cada plan permite un número de eventos activos: 1, 3, 5 u 8', 'Los eventos nuevos heredan tu plan pagado vigente'],
        ],
        [
            'date' => '03 de diciembre de 2026',
            'title' => 'Administración y plano 2D',
            'items' => ['Módulo de superadministrador para usuarios y proveedores', 'Mesas y espacios que ya no se enciman en el plano'],
        ],
    ],

];
