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
 * @descripción Datos del responsable, documentos legales públicos y casos de éxito autorizados.
 */

return [

    /*
    | Mientras falte un dato del responsable o la aprobación del equipo,
    | las páginas legales se muestran marcadas como borrador.
    */
    'responsible' => env('LEGAL_RESPONSIBLE'),

    'address' => env('LEGAL_ADDRESS'),

    'email' => env('LEGAL_EMAIL'),

    'approved' => (bool) env('LEGAL_APPROVED', false),

    'updated_at' => '05/diciembre/2026',

    /*
    | Solo se publican casos reales de clientes que firmaron su autorización
    | (docs/legal/autorizacion_caso_de_exito.md). Cada caso:
    | ['name' => '', 'event' => '', 'quote' => '', 'result' => '', 'consent' => true]
    */
    'cases' => [],

    'documents' => [

        'privacidad' => [
            'title' => 'Aviso de privacidad',
            'summary' => 'Qué datos personales tratamos, para qué y cómo ejercer tus derechos, conforme a la Ley Federal de Protección de Datos Personales en Posesión de los Particulares.',
            'sections' => [
                [
                    'heading' => '1. Responsable',
                    'paragraphs' => [':responsible, con domicilio en :address, es responsable del tratamiento de los datos personales que se recaban en el Gestor de eventos Bigbitbyte. Contacto en materia de datos personales: :email.'],
                ],
                [
                    'heading' => '2. Datos que tratamos',
                    'items' => [
                        'Organizadores: nombre, correo electrónico y contraseña (guardada cifrada de forma irreversible).',
                        'Eventos: nombre, tipo, fecha, salón, presupuesto, reglas, mesas y proveedores elegidos.',
                        'Invitados: nombre, correo electrónico (opcional), categoría, respuesta a la invitación, asiento y asistencia.',
                        'Fotografías que organizadores o invitados suben al álbum del evento.',
                        'Mensajes de contacto: nombre, correo electrónico y mensaje enviados desde la página de presentación.',
                        'Proveedores: nombre comercial, datos de contacto, descripción y precio.',
                        'Datos técnicos de la sesión: dirección IP, navegador y registro de acciones sobre el evento.',
                    ],
                    'paragraphs' => ['No solicitamos datos personales sensibles. No escribas información sensible en campos de texto libre.'],
                ],
                [
                    'heading' => '3. Finalidades',
                    'paragraphs' => ['Son necesarias para prestar el servicio:'],
                    'items' => [
                        'Crear y proteger tu cuenta.',
                        'Organizar el evento: invitados, invitaciones con QR, plano del salón, presupuesto, proveedores y álbum.',
                        'Enviar las invitaciones por correo cuando el organizador lo pide.',
                        'Atender solicitudes de soporte y de derechos sobre datos personales. Para ello, la administración de la plataforma puede consultar cuentas, eventos y listas de invitados.',
                    ],
                    'after' => ['No usamos tus datos para publicidad, perfiles comerciales ni finalidades secundarias que requieran consentimiento adicional. Si esto cambia, pediremos tu consentimiento antes.'],
                ],
                [
                    'heading' => '4. Datos de invitados',
                    'paragraphs' => ['El organizador registra a sus invitados y debe contar con su autorización para hacerlo. Cada invitado puede consultar este aviso desde su invitación y pedir la corrección o eliminación de sus datos.'],
                ],
                [
                    'heading' => '5. Terceros que intervienen',
                    'items' => [
                        'Google Maps: búsqueda y ubicación de salones.',
                        'Servicio de correo configurado por el responsable: envío de invitaciones.',
                        'Mercado Pago: procesamiento de pagos cuando está habilitado. No almacenamos datos de tarjetas.',
                    ],
                    'paragraphs' => ['No vendemos datos personales. Solo se entregan a una autoridad cuando una obligación legal lo exige.'],
                ],
                [
                    'heading' => '6. Cómo limitar el uso o divulgación',
                    'paragraphs' => ['Puedes pedir que limitemos el uso de tus datos escribiendo a :email. También puedes omitir los datos opcionales, no subir fotografías y no compartir los enlaces de invitación.'],
                ],
                [
                    'heading' => '7. Derechos ARCO',
                    'paragraphs' => ['Puedes solicitar el acceso, rectificación, cancelación u oposición sobre tus datos escribiendo a :email. Indica tu nombre, un medio para responderte, el derecho que deseas ejercer y los datos involucrados, y acredita tu identidad (o la de tu representante).', 'Responderemos en un máximo de 20 días desde que recibamos la solicitud y, si procede, la haremos efectiva dentro de los 15 días siguientes a la respuesta. También puedes revocar tu consentimiento por el mismo medio.', 'Si consideras que tu derecho no fue atendido, puedes acudir a la Secretaría Anticorrupción y Buen Gobierno.'],
                ],
                [
                    'heading' => '8. Conservación y seguridad',
                    'paragraphs' => ['Los eventos dejan de mostrarse 16 días después de su fecha. Sus datos se conservan hasta que solicites su cancelación o dejen de ser necesarios. Aplicamos medidas de seguridad descritas en la página de Seguridad. Si una vulneración afecta de forma significativa tus derechos, te lo informaremos de inmediato.'],
                ],
                [
                    'heading' => '9. Cookies y almacenamiento local',
                    'paragraphs' => ['Usamos solo cookies necesarias para iniciar sesión y proteger formularios, y almacenamiento local para recordar preferencias de pantalla. No usamos cookies de publicidad ni de analítica.'],
                ],
                [
                    'heading' => '10. Cambios al aviso',
                    'paragraphs' => ['Publicaremos cualquier cambio en esta página con su nueva fecha de actualización. Si el cambio agrega finalidades, pediremos tu consentimiento.'],
                ],
            ],
        ],

        'terminos' => [
            'title' => 'Términos de servicio',
            'summary' => 'Reglas para usar el Gestor de eventos Bigbitbyte.',
            'sections' => [
                [
                    'heading' => '1. Quién ofrece el servicio',
                    'paragraphs' => ['El servicio lo ofrece :responsible, con domicilio en :address. Contacto: :email. Al crear una cuenta aceptas estos términos y el aviso de privacidad. Debes ser mayor de edad.'],
                ],
                [
                    'heading' => '2. Cuenta',
                    'paragraphs' => ['Eres responsable de mantener en secreto tu contraseña y de la actividad de tu cuenta. Podemos desactivar cuentas usadas para fines ilícitos o que afecten a otras personas.'],
                ],
                [
                    'heading' => '3. Eventos y planes',
                    'items' => [
                        'Cada plan define cuántos eventos puedes tener a la vez, cuántos invitados admite cada uno y sus módulos.',
                        'La fecha se elige desde el fin de semana de la semana en curso (o desde el lunes siguiente si se crea en fin de semana) y hasta 6 meses adelante, se confirma al crear el evento y no puede cambiarse.',
                        'El organizador no puede eliminar eventos. Soporte puede cancelarlos a solicitud.',
                        'La cobertura de un plan pagado dura mientras esté en curso el evento desde el que se pagó.',
                        'Ampliar un plan cuesta la diferencia de precio y conserva los datos capturados.',
                    ],
                ],
                [
                    'heading' => '4. Pagos',
                    'paragraphs' => ['Los precios se muestran en pesos mexicanos. Mientras el sistema opere en modo de simulación no se realiza ningún cargo real. La política de reembolsos y facturación se publicará antes de activar cobros reales.'],
                ],
                [
                    'heading' => '5. Contenido y datos de terceros',
                    'items' => [
                        'Solo registra invitados y sube fotografías si tienes autorización para hacerlo.',
                        'No subas contenido ilícito, ofensivo o que vulnere derechos de otras personas.',
                        'Conservas los derechos sobre tu contenido y nos autorizas a mostrarlo para prestar el servicio.',
                    ],
                ],
                [
                    'heading' => '6. Proveedores',
                    'paragraphs' => ['Los proveedores y salones del catálogo son terceros. Verifica condiciones, disponibilidad y calidad antes de contratar. El acuerdo de contratación es entre el organizador y el proveedor.'],
                ],
                [
                    'heading' => '7. Disponibilidad y responsabilidad',
                    'paragraphs' => ['Los objetivos de atención y recuperación se describen en la página de Nivel de servicio. Conserva por tu cuenta una copia de la información crítica de tu evento. Nada en estos términos limita derechos que la ley reconoce a las personas consumidoras.'],
                ],
                [
                    'heading' => '8. Cambios y ley aplicable',
                    'paragraphs' => ['Los cambios se publican en esta página con su fecha de actualización y no modifican las condiciones ya pagadas de un evento en curso. Estos términos se rigen por las leyes de los Estados Unidos Mexicanos.'],
                ],
            ],
        ],

        'nivel-de-servicio' => [
            'title' => 'Nivel de servicio',
            'summary' => 'Objetivos de atención y recuperación del servicio.',
            'sections' => [
                [
                    'heading' => '1. Horario de soporte',
                    'paragraphs' => ['Lunes a viernes de 9:00 a 18:00, hora del centro de México, excepto días festivos. Contacto: :email.'],
                ],
                [
                    'heading' => '2. Tiempo de primera respuesta (objetivo)',
                    'items' => [
                        'Crítico (no se puede entrar o el evento es ese día): 4 horas hábiles.',
                        'Alto (una función principal no opera): 1 día hábil.',
                        'Normal (dudas y errores menores): 3 días hábiles.',
                    ],
                ],
                [
                    'heading' => '3. Respaldo y recuperación (objetivo)',
                    'items' => [
                        'Respaldo semanal de la base de datos: ante una falla grave podría perderse hasta una semana de cambios.',
                        'Restablecimiento del servicio tras una falla grave: 2 días hábiles.',
                    ],
                ],
                [
                    'heading' => '4. Disponibilidad',
                    'paragraphs' => ['Todavía no publicamos un porcentaje de disponibilidad: se definirá cuando exista monitoreo continuo en el ambiente de producción. Los mantenimientos planeados se avisarán con anticipación.'],
                ],
                [
                    'heading' => '5. Alcance',
                    'paragraphs' => ['Estos objetivos no incluyen fallas de internet, del equipo de la persona usuaria ni de servicios de terceros como mapas, correo o pagos. Actualmente no generan penalizaciones ni reembolsos.'],
                ],
            ],
        ],

        'seguridad' => [
            'title' => 'Seguridad de la información',
            'summary' => 'Cómo protegemos la información y dónde estamos respecto a ISO/IEC 27001.',
            'sections' => [
                [
                    'heading' => '1. ISO/IEC 27001',
                    'paragraphs' => ['Bigbitbyte no cuenta con certificación ISO/IEC 27001. Usamos la norma como referencia para identificar y cerrar brechas.'],
                ],
                [
                    'heading' => '2. Controles que el sistema aplica hoy',
                    'items' => [
                        'Contraseñas guardadas con hash bcrypt y credenciales fuera del código.',
                        'Límite de intentos en inicio de sesión, registro y respuestas públicas.',
                        'Acceso por roles; cada organizador solo consulta sus propios eventos.',
                        'Protección contra falsificación de solicitudes en formularios web.',
                        'Invitaciones con identificadores aleatorios y fotografías en almacenamiento privado.',
                        'Bitácora de movimientos en el plan Avanzado.',
                        'Pruebas automáticas antes de integrar cambios.',
                    ],
                ],
                [
                    'heading' => '3. En lo que estamos trabajando',
                    'items' => [
                        'Verificación en dos pasos y recuperación de contraseña.',
                        'Procedimiento probado de incidentes y de eliminación de datos.',
                        'Monitoreo del servicio y respaldos automáticos con pruebas de restauración.',
                        'Análisis formal de riesgos y revisión de dependencias.',
                    ],
                ],
                [
                    'heading' => '4. Reportar una vulnerabilidad',
                    'paragraphs' => ['Escribe a :email con los pasos para reproducirla. No accedas a datos de otras personas ni interrumpas el servicio.'],
                ],
            ],
        ],

    ],

];
