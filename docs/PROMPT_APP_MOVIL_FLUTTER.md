# Prompt de Continuación (Flutter / Dart): Módulo Organizador / Administrador de Evento

> **Contexto previo:** En este proyecto Flutter ya está implementado el **Modo Invitado** (pase por `qr_token`, cámara con compresión/cooldown y galería post-evento). **No modifiques ni rompas el funcionamiento existente del Modo Invitado.**
> Esta tarea agrega únicamente el **Acceso y Vistas del Organizador (Administrador de Evento)** conectado al mismo backend Laravel (`GestorDeFiestas by BigBitByte`), cuyos endpoints ya están listos y probados.

---

## Contexto Técnico de Conexión
- **URL Base:** reutiliza la `baseUrl` ya configurada en el cliente HTTP de este proyecto Flutter.
- **Headers obligatorios:**
  - En todas las peticiones: `Accept: application/json`
  - En todas las rutas del organizador (excepto login): `Authorization: Bearer {token}`
- **Navegación inicial:** desde la pantalla de inicio o menú principal de la app, mantén el acceso existente para **Invitado (QR)** y agrega la opción/acceso para **Organizador / Administrador** (si ya existe sesión guardada con token válido, entrar directo a sus eventos; si no, mostrar pantalla de Login).

---

## Requerimientos del Nuevo Módulo Organizador

### 1. Login del Organizador
- Pantalla con campos de **correo** y **contraseña** y botón **Iniciar sesión**.
- **Endpoint:** `POST /api/auth/login`
  - Body JSON: `{ "email": "...", "password": "..." }`
  - Respuesta `200 OK`:
    ```json
    {
      "user": { "id": 1, "name": "Organizador", "email": "...", "role": "organizer" },
      "token": "1|abcdef..."
    }
    ```
  - Errores: `401` (credenciales inválidas), `403` (cuenta desactivada).
- Guardar el `token` localmente para persistir sesión y habilitar botón de **Cerrar sesión** (`POST /api/auth/logout` con Bearer token).

---

### 2. Listado Sincronizado de Eventos (`GET /api/events`)
Al iniciar sesión, consultar `GET /api/events` (con `Authorization: Bearer {token}`).
El servidor devuelve el arreglo de eventos vigentes del usuario (sincronizados en tiempo real con la web; los eventos expirados después de 15 días post-evento ya no los devuelve la API).

Cada elemento viene con esta estructura:
```json
{
  "id": 5,
  "name": "Boda de Prueba",
  "category": "Boda",
  "event_date": "2026-12-20",
  "guest_count": 100,
  "phase": "planning",
  "phase_label": "Planeación",
  "permissions": {
    "checkIn": false,
    "viewPhotos": false,
    "viewLayout": true
  }
}
```
Distribuye la vista del organizador en **3 comportamientos estrictos** según `phase` y `permissions`:

---

#### A) Eventos Próximos (`phase == 'planning'`)
- Mostrarlos como **tarjetas bloqueadas** (no clicables / deshabilitadas; no permiten abrir detalle, lista de invitados ni escáner QR).
- Cada tarjeta debe mostrar únicamente:
  1. **Nombre del evento** (`name`)
  2. **Fecha del evento** (`event_date`)
  3. **Tiempo restante para habilitar el escaneo QR** (ej. `"Faltan X días para escanear QR"` o `"Mañana podrás escanear QR"`).

---

#### B) Evento de Hoy (`phase == 'event_day'` y `permissions.checkIn == true`)
- Únicamente cuando el evento coincide con el día de hoy (`phase == 'event_day'`), el administrador puede entrar a él.
- Al entrar al evento de hoy, se muestran **dos pestañas / vistas contiguas** (una al lado de la otra o con botón inmediato para alternar):

  1. **Vista 1 — Lista de Invitados (vista inicial al entrar):**
     - Consume `GET /api/events/{eventId}/guests` (`Authorization: Bearer {token}`).
     - Respuesta `200 OK`:
       ```json
       {
         "guests": [
           {
             "id": 12,
             "name": "José Pérez",
             "qr_token": "550e8400-e29b-41d4-a716-446655440000",
             "invitation_status": "confirmed",
             "attended_at": null,
             "category": { "id": 3, "name": "Familia", "color": "#F43F5E" },
             "table": { "table_number": 4 },
             "seat_number": 2
           }
         ]
       }
       ```
     - Mostrar buscador por nombre, categoría (con su color), mesa/silla (si `table != null`) y estado de asistencia (`Llegó` si `attended_at != null`, o `Pendiente`).
     - Incluir botón/pestaña justo al lado: **"Escanear QR"**.

  2. **Vista 2 — Escáner QR de Invitados:**
     - Abre la cámara con lector QR (extraer UUID `qr_token` con regex `[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}`, ya sea QR de texto plano o enlace URL de invitación).
     - Al detectar un código QR válido, pausar brevemente la detección para evitar disparos múltiples y enviar:
       `POST /api/events/{eventId}/check-in-qr`
       - Headers: `Authorization: Bearer {token}`, `Content-Type: application/json`
       - Body: `{ "qr_token": "..." }`
       - Respuesta `200 OK`:
         ```json
         {
           "already_checked_in": false,
           "guest": {
             "id": 12,
             "name": "José",
             "attended_at": "2026-12-20T19:15:00Z",
             "category": { "name": "Familia", "color": "#F43F5E" },
             "table": { "table_number": 4 },
             "seat_number": 2
           }
         }
         ```
       - Errores posibles: `404` (el QR no pertenece a este evento), `422` (invitado rechazó invitación), `403` (fuera de la fecha del evento).
     - **Flujo visual obligatorio tras escanear:**
       - Mostrar una **pequeña ventana / diálogo en color verde** con el mensaje **`"{guest.name} llegó"`** (por ejemplo: **`"José llegó"`**), mostrando opcionalmente su categoría/mesa o un aviso si `already_checked_in == true`.
       - Actualizar inmediatamente el `attended_at` de ese invitado en la lista local.
       - Al cerrar la ventana verde (por toque en "Siguiente" o auto-cierre breve), **volver a abrir automáticamente el escáner QR** para seguir recibiendo invitados sin interrupciones.

---

#### C) Eventos Pasados (`phase == 'summary'` o `phase == 'past'` — 15 días posteriores)
- **Filtro obligatorio:** Mostrar **únicamente** los eventos donde `permissions.viewPhotos == true`. Si un evento pasado no tenía plan con álbum de fotos, **se ignora y no se muestra** en este apartado.
- Al tocar un evento pasado con álbum:
  - Entra **directamente y únicamente al Álbum de Fotos** (no mostrar resumen ni vista previa del evento, ya que eso se consulta en la web).
  - Consume `GET /api/events/{event}/photos` (`Authorization: Bearer {token}`):
    ```json
    {
      "limit": 200,
      "photos": [
        {
          "id": 101,
          "name": "foto.jpg",
          "url": "/events/5/photos/101",
          "api_url": "/api/events/5/photos/101",
          "guest_name": "José Pérez",
          "category_name": "Familia",
          "category_color": "#F43F5E",
          "taken_at": "2026-12-20T21:14:00-06:00"
        }
      ]
    }
    ```
  - Cargar cada imagen usando `$baseUrl${photo.api_url}` enviando el header `Authorization: Bearer {token}`.
  - Mostrar debajo/en el visor de cada fotografía los **metadatos del administrador**: nombre de quién la tomó (`guest_name`), categoría (`category_name`) y fecha/hora (`taken_at`).

---

## Indicaciones de Implementación y Verificación

1. **Inspecciona el código actual** en `pubspec.yaml` y `lib/` para reutilizar el cliente HTTP, tema, modelos base y rutas ya creados en el prompt anterior.
2. **Dependencias:** agrega solo las faltantes compatibles con el proyecto para el escáner QR en vivo (ej. `mobile_scanner`) y persistencia de token (`flutter_secure_storage` o `shared_preferences`), verificando permisos de cámara en `AndroidManifest.xml` e `Info.plist`.
3. **Separa limpiamente** los servicios/modelos/pantallas del organizador sin alterar las rutas ni lógica del Modo Invitado.
4. **Verificación:** ejecuta `flutter analyze` y `flutter test`, añadiendo pruebas unitarias/widget para:
   - Clasificación de eventos (`planning` bloqueado con cuenta regresiva, `event_day` habilitado, `summary`/`past` filtrado solo cuando `permissions.viewPhotos == true`).
   - Flujo de respuesta `POST /api/events/{id}/check-in-qr` y actualización del invitado en la lista.
