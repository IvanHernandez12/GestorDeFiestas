<?php

/**
 * @empresa Bigbitbyte
 *
 * @autor Carlos González Laines
 *
 * @asistencia Claude (IA)
 *
 * @creado 02/diciembre/2026
 *
 * @modificado 05/diciembre/2026
 *
 * @descripción Concentra las reglas de negocio configurables y el catálogo de planes.
 */

return [

    'timezone' => env('BUSINESS_TIMEZONE', 'America/Mexico_City'),

    'min_days_ahead' => 15,

    'max_months_ahead' => 6,

    'history_days' => 15,

    'superadmin_password' => env('SUPERADMIN_PASSWORD'),

    'provider_discount_percent' => 10,

    'photos' => [
        'limit' => 200,
        'max_kilobytes' => 2048,
    ],

    'plans' => [
        'free' => [
            'name' => 'Gratuito',
            'price' => 0,
            'max_guests' => 10,
            'is_free' => true,
            'modules' => ['guests'],
            'features' => ['Hasta 10 invitados', 'Registro y confirmación de asistencia', 'Invitaciones con QR'],
        ],
        'basic' => [
            'name' => 'Básico',
            'price' => 100,
            'max_guests' => 50,
            'is_free' => false,
            'modules' => ['guests', 'layout', 'budget', 'providers'],
            'features' => ['Hasta 50 invitados', 'Invitados e invitaciones con QR', 'Croquis 2D de mesas', 'Presupuesto y seguimiento', 'Proveedores y paquetes'],
        ],
        'intermediate' => [
            'name' => 'Intermedio',
            'price' => 250,
            'max_guests' => 100,
            'is_free' => false,
            'modules' => ['guests', 'layout', 'budget', 'providers', 'discounts', 'reports'],
            'features' => ['Hasta 100 invitados', 'Todo lo del plan Básico', '10% de descuento en proveedores', 'Reportes de asistencia y mesas'],
        ],
        'advanced' => [
            'name' => 'Avanzado',
            'price' => 499,
            'max_guests' => 250,
            'is_free' => false,
            'modules' => ['guests', 'layout', 'budget', 'providers', 'discounts', 'reports', 'photos', 'seating_assistant', 'activity_log'],
            'features' => ['Hasta 250 invitados', 'Todo lo del plan Intermedio', 'Álbum de hasta 200 fotos', 'Asistente de acomodo', 'Bitácora y folio del evento'],
        ],
    ],

];
