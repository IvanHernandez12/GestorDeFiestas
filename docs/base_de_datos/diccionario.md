# Diccionario de datos — Bigbitbyte

**Empresa:** Bigbitbyte  ·  **Autor:** Carlos González Laines  ·  **Actualizado:** 05/diciembre/2026  ·  **Motor:** MySQL 8

PK = llave primaria · FK = llave foránea · UQ = única · NN = obligatorio

## Notas de normalización (3FN)

- `events.guest_count` es el total contratado; `guest_categories.guest_count` es el cupo de cada categoría. Son datos distintos.
- `packages.estimated_price` y `package_provider.price` conservan el precio vigente al contratar (dato histórico).
- `package_provider` es tabla pivote y usa los dos nombres en singular, como excepción a la regla de plural.

## users

Cuentas del sistema (organizador, proveedor o superadministrador).

| Columna | Tipo | Restricciones | Descripción |
|---|---|---|---|
| id | bigint unsigned | PK, NN | Identificador único. |
| plan_id | bigint unsigned | FK → plans.id | Plan relacionado. |
| name | varchar(255) | NN | Nombre. |
| email | varchar(255) | UQ, NN | Correo electrónico. |
| email_verified_at | timestamp | — | Fecha de verificación del correo. |
| password | varchar(255) | NN | Contraseña cifrada con hash. |
| remember_token | varchar(100) | — | Token de sesión persistente. |
| created_at | timestamp | — | Fecha de creación del registro. |
| updated_at | timestamp | — | Fecha de última modificación. |
| role | varchar(255) | NN | Tipo de cuenta. |
| is_active | tinyint(1) | NN | Indica si está activo. |

## plans

Catálogo de planes que se contratan por evento.

| Columna | Tipo | Restricciones | Descripción |
|---|---|---|---|
| id | bigint unsigned | PK, NN | Identificador único. |
| name | varchar(255) | NN | Nombre. |
| slug | varchar(255) | UQ, NN | Clave corta del plan. |
| price | decimal(10,2) | NN | Precio en pesos mexicanos. |
| max_guests | int unsigned | — | Máximo de invitados que permite. |
| is_free | tinyint(1) | NN | Indica si es gratuito. |
| created_at | timestamp | — | Fecha de creación del registro. |
| updated_at | timestamp | — | Fecha de última modificación. |
| modules | json | — | Módulos incluidos (lista JSON). |

## venues

Salones disponibles.

| Columna | Tipo | Restricciones | Descripción |
|---|---|---|---|
| id | bigint unsigned | PK, NN | Identificador único. |
| name | varchar(255) | NN | Nombre. |
| address | varchar(255) | NN | Dirección. |
| lat | decimal(10,7) | NN | Latitud. |
| lng | decimal(10,7) | NN | Longitud. |
| capacity | int | NN | Capacidad en personas. |
| min_price | decimal(12,2) | NN | Precio mínimo estimado. |
| max_price | decimal(12,2) | NN | Precio máximo estimado. |
| contact_info | varchar(255) | — | Datos de contacto. |
| google_maps_url | varchar(255) | — | Enlace al mapa. |

## events

Eventos creados por los organizadores.

| Columna | Tipo | Restricciones | Descripción |
|---|---|---|---|
| id | bigint unsigned | PK, NN | Identificador único. |
| user_id | bigint unsigned | FK → users.id, NN | Cuenta relacionada. |
| venue_id | bigint unsigned | FK → venues.id | Salón elegido. |
| name | varchar(255) | NN | Nombre. |
| category | varchar(255) | NN | Categoría. |
| event_date | date | NN | Fecha del evento; no se modifica. |
| guest_count | int unsigned | NN | Total de invitados contratado. |
| total_budget | decimal(12,2) | NN | Presupuesto total. |
| public_uuid | char(36) | UQ, NN | Identificador público. |
| created_at | timestamp | — | Fecha de creación del registro. |
| updated_at | timestamp | — | Fecha de última modificación. |
| rules | text | — | Reglamento para invitados. |
| plan_id | bigint unsigned | FK → plans.id | Plan relacionado. |
| date_confirmed_at | timestamp | — | Momento en que se confirmó la fecha. |
| cancelled_at | timestamp | — | Fecha de cancelación. |

## guest_categories

Categorías de invitados de un evento, con su cupo y prioridad.

| Columna | Tipo | Restricciones | Descripción |
|---|---|---|---|
| id | bigint unsigned | PK, NN | Identificador único. |
| event_id | bigint unsigned | FK → events.id, NN | Evento al que pertenece. |
| name | varchar(255) | NN | Nombre. |
| guest_count | int unsigned | NN | Cupo reservado para la categoría. |
| priority | tinyint unsigned | NN | Orden de prioridad. |
| color | varchar(7) | — | Color con el que se identifica. |
| created_at | timestamp | — | Fecha de creación del registro. |
| updated_at | timestamp | — | Fecha de última modificación. |
| public_uuid | char(36) | UQ | Identificador de la invitación grupal. |

## guests

Invitados de un evento, su pase QR, respuesta y silla.

| Columna | Tipo | Restricciones | Descripción |
|---|---|---|---|
| id | bigint unsigned | PK, NN | Identificador único. |
| event_id | bigint unsigned | FK → events.id, NN | Evento al que pertenece. |
| name | varchar(255) | NN | Nombre. |
| email | varchar(255) | — | Correo electrónico. |
| guest_category_id | bigint unsigned | FK → guest_categories.id, NN | Categoría del invitado. |
| qr_token | char(36) | UQ, NN | Token único del pase QR. |
| created_at | timestamp | — | Fecha de creación del registro. |
| updated_at | timestamp | — | Fecha de última modificación. |
| table_id | bigint unsigned | FK → tables.id, UQ | Mesa asignada. |
| seat_number | tinyint unsigned | UQ | Silla asignada. |
| invitation_status | varchar(20) | NN | Respuesta: pendiente, confirmado o rechazado. |
| attended_at | timestamp | — | Hora de llegada. |
| status | varchar(20) | NN | Estado de respuesta del invitado (pending, accepted, rejected). |

## tables

Mesas del plano del salón.

| Columna | Tipo | Restricciones | Descripción |
|---|---|---|---|
| id | bigint unsigned | PK, NN | Identificador único. |
| event_id | bigint unsigned | FK → events.id, UQ, NN | Evento al que pertenece. |
| guest_category_id | bigint unsigned | FK → guest_categories.id | Categoría a la que se destina. |
| table_number | int unsigned | UQ, NN | Número visible de la mesa. |
| capacity | tinyint unsigned | NN | Capacidad en personas. |
| position_x | decimal(8,2) | NN | Posición horizontal del centro; (0,0) sin colocar. |
| position_y | decimal(8,2) | NN | Posición vertical del centro; (0,0) sin colocar. |
| created_at | timestamp | — | Fecha de creación del registro. |
| updated_at | timestamp | — | Fecha de última modificación. |
| shape | varchar(255) | NN | Forma: redonda, cuadrada o rectangular. |
| width | smallint unsigned | NN | Ancho en el plano. |
| height | smallint unsigned | NN | Alto en el plano. |

## event_spaces

Espacios especiales del plano (pista, bar, escenario y otros).

| Columna | Tipo | Restricciones | Descripción |
|---|---|---|---|
| id | bigint unsigned | PK, NN | Identificador único. |
| event_id | bigint unsigned | FK → events.id, NN | Evento al que pertenece. |
| name | varchar(255) | NN | Nombre. |
| type | varchar(255) | NN | Tipo. |
| position_x | decimal(8,2) | NN | Posición horizontal del centro; (0,0) sin colocar. |
| position_y | decimal(8,2) | NN | Posición vertical del centro; (0,0) sin colocar. |
| width | smallint unsigned | NN | Ancho en el plano. |
| height | smallint unsigned | NN | Alto en el plano. |
| created_at | timestamp | — | Fecha de creación del registro. |
| updated_at | timestamp | — | Fecha de última modificación. |

## providers

Proveedores de servicios.

| Columna | Tipo | Restricciones | Descripción |
|---|---|---|---|
| id | bigint unsigned | PK, NN | Identificador único. |
| name | varchar(255) | NN | Nombre. |
| category | varchar(255) | NN | Categoría. |
| price | decimal(12,2) | — | Precio en pesos mexicanos. |
| capacity | int unsigned | — | Capacidad en personas. |
| contact_info | varchar(255) | — | Datos de contacto. |
| description | text | — | Descripción. |
| created_at | timestamp | — | Fecha de creación del registro. |
| updated_at | timestamp | — | Fecha de última modificación. |
| user_id | bigint unsigned | FK → users.id, UQ | Cuenta relacionada. |
| is_active | tinyint(1) | NN | Indica si está activo. |

## packages

Paquetes del catálogo (sin evento) y paquetes contratados por un evento.

| Columna | Tipo | Restricciones | Descripción |
|---|---|---|---|
| id | bigint unsigned | PK, NN | Identificador único. |
| event_id | bigint unsigned | FK → events.id | Evento al que pertenece. |
| category | varchar(255) | — | Categoría. |
| name | varchar(255) | NN | Nombre. |
| description | text | — | Descripción. |
| estimated_price | decimal(12,2) | NN | Precio del paquete; en paquetes contratados queda congelado. |
| is_paid | tinyint(1) | NN | Indica si está pagado. |
| payment_reference | char(36) | UQ | Referencia del cobro. |
| mercadopago_preference_id | varchar(255) | UQ | Preferencia de pago de MercadoPago. |
| mercadopago_payment_id | varchar(255) | UQ | Pago de MercadoPago. |
| created_at | timestamp | — | Fecha de creación del registro. |
| updated_at | timestamp | — | Fecha de última modificación. |

## package_provider

Tabla pivote: proveedores que integran cada paquete y su precio.

| Columna | Tipo | Restricciones | Descripción |
|---|---|---|---|
| id | bigint unsigned | PK, NN | Identificador único. |
| package_id | bigint unsigned | FK → packages.id, UQ, NN | Paquete. |
| provider_id | bigint unsigned | FK → providers.id, UQ, NN | Proveedor. |
| created_at | timestamp | — | Fecha de creación del registro. |
| updated_at | timestamp | — | Fecha de última modificación. |
| price | decimal(12,2) | NN | Precio acordado dentro del paquete. |

## plan_purchases

Compras y ampliaciones de plan.

| Columna | Tipo | Restricciones | Descripción |
|---|---|---|---|
| id | bigint unsigned | PK, NN | Identificador único. |
| event_id | bigint unsigned | FK → events.id, NN | Evento al que pertenece. |
| user_id | bigint unsigned | FK → users.id, NN | Cuenta relacionada. |
| from_plan_id | bigint unsigned | FK → plans.id | Plan anterior. |
| to_plan_id | bigint unsigned | FK → plans.id | Plan adquirido. |
| amount | decimal(10,2) | NN | Importe en pesos mexicanos. |
| status | varchar(20) | NN | Estado. |
| reference | char(36) | UQ, NN | Referencia única de la operación. |
| paid_at | timestamp | — | Fecha de pago. |
| created_at | timestamp | — | Fecha de creación del registro. |
| updated_at | timestamp | — | Fecha de última modificación. |
| mercadopago_preference_id | varchar(255) | — | Preferencia de pago de MercadoPago. |
| mercadopago_payment_id | varchar(255) | UQ | Pago de MercadoPago. |

## event_photos

Fotografías del álbum de un evento.

| Columna | Tipo | Restricciones | Descripción |
|---|---|---|---|
| id | bigint unsigned | PK, NN | Identificador único. |
| event_id | bigint unsigned | FK → events.id, NN | Evento al que pertenece. |
| guest_id | bigint unsigned | FK → guests.id | Invitado que subió la foto. |
| path | varchar(255) | NN | Ruta del archivo. |
| original_name | varchar(255) | NN | Nombre original del archivo. |
| size | int unsigned | NN | Tamaño en bytes. |
| created_at | timestamp | — | Fecha de creación del registro. |
| updated_at | timestamp | — | Fecha de última modificación. |

## event_activities

Bitácora de acciones de un evento.

| Columna | Tipo | Restricciones | Descripción |
|---|---|---|---|
| id | bigint unsigned | PK, NN | Identificador único. |
| event_id | bigint unsigned | FK → events.id, NN | Evento al que pertenece. |
| user_id | bigint unsigned | FK → users.id | Cuenta relacionada. |
| action | varchar(50) | NN | Clave de la acción. |
| description | varchar(500) | NN | Descripción. |
| created_at | timestamp | — | Fecha de creación del registro. |
| updated_at | timestamp | — | Fecha de última modificación. |

## contact_messages

Consultas enviadas desde el formulario público de contacto.

| Columna | Tipo | Restricciones | Descripción |
|---|---|---|---|
| id | bigint unsigned | PK, NN | Identificador único. |
| name | varchar(100) | NN | Nombre de quien escribe (dato personal). |
| email | varchar(255) | NN | Correo para responder (dato personal). |
| message | text | NN | Texto de la consulta. |
| attended_at | timestamp | — | Fecha en que se marcó como atendida. |
| created_at | timestamp | — | Fecha de creación del registro. |
| updated_at | timestamp | — | Fecha de última modificación. |

## personal_access_tokens

Tokens de acceso a la API (Laravel Sanctum).

| Columna | Tipo | Restricciones | Descripción |
|---|---|---|---|
| id | bigint unsigned | PK, NN | Identificador único. |
| tokenable_type | varchar(255) | NN | Uso interno del framework. |
| tokenable_id | bigint unsigned | NN | Uso interno del framework. |
| name | text | NN | Nombre. |
| token | varchar(64) | UQ, NN | Uso interno del framework. |
| abilities | text | — | Uso interno del framework. |
| last_used_at | timestamp | — | Uso interno del framework. |
| expires_at | timestamp | — | Uso interno del framework. |
| created_at | timestamp | — | Fecha de creación del registro. |
| updated_at | timestamp | — | Fecha de última modificación. |

## password_reset_tokens

Solicitudes de recuperación de contraseña (Laravel).

| Columna | Tipo | Restricciones | Descripción |
|---|---|---|---|
| email | varchar(255) | PK, NN | Correo electrónico. |
| token | varchar(255) | NN | Uso interno del framework. |
| created_at | timestamp | — | Fecha de creación del registro. |

## sessions

Sesiones web activas (Laravel).

| Columna | Tipo | Restricciones | Descripción |
|---|---|---|---|
| id | varchar(255) | PK, NN | Identificador único. |
| user_id | bigint unsigned | — | Cuenta relacionada. |
| ip_address | varchar(45) | — | Uso interno del framework. |
| user_agent | text | — | Uso interno del framework. |
| payload | longtext | NN | Uso interno del framework. |
| last_activity | int | NN | Uso interno del framework. |

## cache

Almacén de caché (Laravel).

| Columna | Tipo | Restricciones | Descripción |
|---|---|---|---|
| key | varchar(255) | PK, NN | Uso interno del framework. |
| value | mediumtext | NN | Uso interno del framework. |
| expiration | bigint | NN | Uso interno del framework. |

## cache_locks

Bloqueos de caché (Laravel).

| Columna | Tipo | Restricciones | Descripción |
|---|---|---|---|
| key | varchar(255) | PK, NN | Uso interno del framework. |
| owner | varchar(255) | NN | Uso interno del framework. |
| expiration | bigint | NN | Uso interno del framework. |

## jobs

Cola de trabajos (Laravel).

| Columna | Tipo | Restricciones | Descripción |
|---|---|---|---|
| id | bigint unsigned | PK, NN | Identificador único. |
| queue | varchar(255) | NN | Uso interno del framework. |
| payload | longtext | NN | Uso interno del framework. |
| attempts | smallint unsigned | NN | Uso interno del framework. |
| reserved_at | int unsigned | — | Uso interno del framework. |
| available_at | int unsigned | NN | Uso interno del framework. |
| created_at | int unsigned | NN | Fecha de creación del registro. |

## job_batches

Lotes de trabajos (Laravel).

| Columna | Tipo | Restricciones | Descripción |
|---|---|---|---|
| id | varchar(255) | PK, NN | Identificador único. |
| name | varchar(255) | NN | Nombre. |
| total_jobs | int | NN | Uso interno del framework. |
| pending_jobs | int | NN | Uso interno del framework. |
| failed_jobs | int | NN | Uso interno del framework. |
| failed_job_ids | longtext | NN | Uso interno del framework. |
| options | mediumtext | — | Uso interno del framework. |
| cancelled_at | int | — | Uso interno del framework. |
| created_at | int | NN | Fecha de creación del registro. |
| finished_at | int | — | Uso interno del framework. |

## failed_jobs

Trabajos que fallaron (Laravel).

| Columna | Tipo | Restricciones | Descripción |
|---|---|---|---|
| id | bigint unsigned | PK, NN | Identificador único. |
| uuid | varchar(255) | UQ, NN | Uso interno del framework. |
| connection | varchar(255) | NN | Uso interno del framework. |
| queue | varchar(255) | NN | Uso interno del framework. |
| payload | longtext | NN | Uso interno del framework. |
| exception | longtext | NN | Uso interno del framework. |
| failed_at | timestamp | NN | Uso interno del framework. |

## Deprecados / Histórico

| Elemento | Fecha | Cambio |
|---|---|---|
| events.public_token | 13/noviembre/2026 | Renombrada a public_uuid. |
| guests.category_id | 05/diciembre/2026 | Renombrada a guest_category_id. La API conserva el nombre category_id. |
