# Plan de Acción e Implementación: Módulo de Fotos y Escáner QR

Documento técnico y de reglas de negocio para el funcionamiento de captura fotográfica en app móvil (**Flutter / Dart**), escaneo QR en aplicación web (**Laravel + Vue**) y consulta del álbum posterior al evento.

---

## 1. Reglas de Negocio Oficiales del Módulo

### 1.1 Requisitos del Plan y Almacenamiento
- **Plan requerido:** Módulo `photos` (incluido en **Plan Avanzado** — `$499 MXN`).
- **Capacidad máxima del álbum:** `200` fotografías por evento.
- **Formato y peso:** `jpg`, `jpeg`, `png` o `webp`, máximo `2,048 KB` (`2 MB`) por archivo.
- **Almacenamiento:** Disco privado local de Laravel (`storage/app/private/event-photos/{event_id}`), combinado con **compresión previa en la app móvil Flutter** (ej. ancho máximo `1280px`, calidad JPEG `80%`).
- **Privacidad de archivos:** Ninguna fotografía se expone en carpetas públicas directas; todas pasan por controladores autorizados.

### 1.2 Escáner QR en la Aplicación Web (Check-in)
- El **escáner de códigos QR** vive dentro de la **aplicación web**.
- **Control de acceso estricto:** Únicamente el administrador/organizador que dio de alta el evento puede acceder al apartado de escaneo usando sus **credenciales de acceso (correo y contraseña)**.
- **Ventana operativa:** Solo disponible durante el **Día del Evento (`EventPhase::EventDay`)**.
- **Efecto del escaneo:** Al leer el QR de un invitado, se registra su asistencia (`guests.attended_at = now()`), lo que **habilita inmediatamente** su acceso al módulo de cámara en la app móvil Flutter.

### 1.3 Ventana de Subida de Fotos (Solo App Móvil de Invitados)
- **El administrador NO sube fotos desde la web.** La carga de fotografías es exclusiva de los invitados desde la app móvil Flutter.
- **Horario permitido:** Únicamente el **Día del Evento (`EventPhase::EventDay`)** hasta las **23:59 (`11:59 PM`)** en zona horaria `America/Mexico_City`. A las `00:00` del día siguiente (`Summary`), la subida se cierra automáticamente.
- **Activación por primer escaneo:**
  - Si ningún invitado ha sido escaneado en recepción, la subida de fotos permanece cerrada todo el día.
  - Al escanear al **primer invitado**, el sistema habilita la subida hasta las `23:59` de ese mismo día.
- **Condición individual:** Solo los invitados con asistencia escaneada (`attended_at != null`) pueden tomar y subir fotos. Quienes no asistieron tienen bloqueada la cámara.

### 1.4 Control Anti-Saturación sin Dejar el Álbum Vacío
Para evitar que un solo asistente acapare las `200` fotos, sin castigar al evento si pocos invitados participan:
1. **Cooldown por tiempo (anti-ráfaga):** espera mínima de **45 a 60 segundos** entre foto y foto por cada `guest_id` (el servidor responde HTTP `429` con segundos restantes).
2. **Techo elástico por invitado:**
   $$\text{techo por invitado} = \max\left(20,\ \left\lceil \frac{200}{\max(1,\ \text{invitados del evento})} \times 2 \right\rceil\right)$$
   - En eventos medianos/grandes, ningún invitado supera el 10% del álbum (`20` fotos), pero basta que `10` invitados activos tomen fotos para llenar el álbum completo.
   - En eventos pequeños, el techo sube automáticamente para no bloquear el límite total de `200`.
3. **Tope global atómico:** `200` fotos validadas mediante transacción con bloqueo (`lockForUpdate()`).

### 1.5 Visualización del Álbum y Metadatos Privados
- **Cuándo se muestran las fotos:** Únicamente a partir del **día siguiente al evento (`00:00` de `Día +1`, fase `Summary`)** y durante los **`15 días` de `Eventos Pasados` (`Past`)**. Durante el día del evento (`EventDay`) ni administrador ni invitados ven la galería.
- **Quiénes ven en App Móvil (Flutter):**
  - Únicamente invitados con asistencia escaneada (`attended_at != null`). Invitados sin asistencia registrada no ven ni suben fotos.
  - En la app móvil solo se muestran las imágenes del álbum; **no se muestran** nombres de autores, categorías ni fecha de captura.
- **Qué ve el Administrador en Web:**
  - Ve el álbum completo en la vista del evento, junto con descarga individual y descarga masiva en `.zip` (`/events/{event}/photos.zip`).
  - Ve los **metadatos privados** de cada fotografía (visibles **solo** para el administrador):
    - **Nombre del invitado** que la tomó
    - **Categoría asignada** (o `"General"` si no pertenece a una categoría específica)
    - **Fecha y hora** de captura/subida

---

## 2. Arquitectura y Flujo de Conexión

```text
1. [Web Admin - Auth Correo/Contraseña]
   └─ Abre Escáner QR el Día del Evento (EventDay)
   └─ Escanea QR del invitado ──▶ POST /api/events/{event}/check-in-qr
                                      └─ Marca guests.attended_at = now()

2. [App Móvil Flutter - Invitado (sin login, por qr_token)]
   └─ Consulta pase ──────────────▶ GET /api/public/guest/{qr_token}
                                      └─ checked_in: true/false
                                      └─ can_upload_photos: true solo si EventDay + Plan + checked_in
                                      └─ can_view_photos: true solo si (Summary|Past) + Plan + checked_in
                                      └─ photo_quota: { total_limit, total_used, guest_limit, guest_used, cooldown_remaining }

3. [App Móvil Flutter - Captura]
   └─ Comprime foto (~1280px, JPEG 80%)
   └─ Envía multipart ────────────▶ POST /api/public/guest/{qr_token}/photos
                                      └─ Valida EventDay (<= 23:59), Plan, attended_at != null,
                                         al menos 1 escaneo, cooldown, techo elástico y límite 200.

4. [Día siguiente (00:00 Summary) y 15 días (Past)]
   ├─ [App Móvil Flutter] ────────▶ GET /api/public/guest/{qr_token}/photos
   │                                  └─ Devuelve fotos sin autor, categoría ni fecha de toma.
   └─ [Web Admin - Auth] ─────────▶ GET /api/events/{event}/photos
                                      └─ Devuelve fotos + guest_name, category_name, taken_at + ZIP.
```

---

## 3. Plan de Implementación por Fases

### Fase 1: Reglas y Endpoints en Backend (Laravel)
1. **`config/business.php`:**
   - Agregar en `photos`: `cooldown_seconds => 45`, `default_per_guest_cap => 20`.
2. **`app/Services/EventAccess.php`:**
   - Ajustar reglas:
     - `uploadPhotos`: `['photos', [EventPhase::EventDay]]` (solo día del evento hasta las 23:59).
     - `viewPhotos`: `['photos', [EventPhase::Summary, EventPhase::Past]]` (solo a partir del día siguiente).
     - Deshabilitar subida por parte del organizador web (solo invitados vía `storeFromGuest`).
3. **`app/Models/EventPhoto.php` y `app/Services/EventPhotoStore.php`:**
   - Agregar relación `guest(): BelongsTo` en `EventPhoto`.
   - Implementar validaciones en `EventPhotoStore`:
     - Verificar que el evento tenga al menos un invitado con `attended_at != null` y que el `$guest` actual tenga `attended_at != null`.
     - Validar cooldown por `guest_id` (HTTP `429` con segundos restantes).
     - Validar techo elástico por `guest_id` y límite global de `200`.
4. **`app/Http/Controllers/GuestController.php` y `routes/api.php`:**
   - Agregar `POST /api/events/{event}/check-in-qr` (protegido con `auth:sanctum` + dueño del evento + `Gate::authorize('checkIn', $event)`) que reciba `{ qr_token }` y registre `attended_at` devolviendo datos del invitado y su mesa/silla.
5. **`app/Http/Controllers/EventPhotoController.php` y `PublicGuestController.php`:**
   - Retirar/bloquear ruta de subida del organizador (`store`) o restringirla para cumplir la regla web.
   - En `EventPhotoController::index` (exclusivo admin): incluir `guest_name`, `category_name` (`$photo->guest?->category?->name ?? 'General'`) y `taken_at` (`$photo->created_at`).
   - Agregar endpoints públicos para Flutter:
     - `GET /api/public/guest/{qr_token}/photos` (solo si `checked_in === true` y etapa `Summary` o `Past`; devuelve únicamente `id` y `url`, sin datos de autor/categoría/fecha).
     - `GET /api/public/guest/{qr_token}/photos/{photo}` (entrega la imagen validando `qr_token`, asistencia y etapa).
   - Actualizar `PublicGuestController::show` para exponer `checked_in`, `can_upload_photos`, `can_view_photos` y `photo_quota`.

### Fase 2: Interfaz Web (Vue 3 + Inertia)
1. **Escáner QR de Invitados para el Administrador:**
   - Crear apartado/modal de **Escáner QR** dentro de la vista del evento (`Events/Show.vue` o vista dedicada protegida por sesión autenticada del creador del evento), habilitado en `EventDay`.
   - Soportar lectura por cámara web (ej. usando `BarcodeDetector` / librería ligera QR en navegador) con respaldo de ingreso/pegado manual de código QR, mostrando confirmación inmediata con nombre, categoría y mesa asignada.
2. **Álbum del Administrador (`resources/js/Components/EventAlbum.vue`):**
   - Eliminar el botón `"Subir fotos"` del panel web.
   - Mostrar aviso informativo en `Planning` y `EventDay` indicando que el álbum se habilitará al día siguiente a las `00:00`.
   - En `Summary` y `Past`, mostrar debajo de cada fotografía: **Invitado**, **Categoría** (etiqueta con color) y **Fecha/Hora**, junto con filtros por categoría/invitado y el botón de descarga `.zip`.
3. **Invitación Pública (`resources/js/Pages/Public/GuestInvitation.vue`):**
   - Alinearla con las mismas reglas (ocultar/bloquear subida web si la captura es exclusiva de Flutter o mantener coherencia con el estado `checked_in` y horarios).

### Fase 3: Contrato e Integración en App Móvil (Flutter / Dart)
1. **Antes del check-in (`checked_in == false`):**
   - Botón de cámara bloqueado con mensaje claro de que debe escanear su QR en recepción.
2. **En `EventDay` con `checked_in == true`:**
   - Cámara habilitada con compresión local (`flutter_image_compress` / `image` en Dart a máx. `1280px`, calidad `80%`).
   - Mostrar contador de fotos disponibles (`photo_quota.guest_remaining`) y temporizador de cooldown cuando reciba HTTP `429`.
3. **A partir de `Summary` (día siguiente) y por `15 días` (`Past`):**
   - Si `can_view_photos == true`, cargar galería desde `GET /api/public/guest/{qr_token}/photos` mostrando únicamente las imágenes.

### Fase 4: Pruebas Automatizadas (Pest / PHPUnit)
- Verificar en tests:
  - El administrador no puede subir fotos desde web ni endpoints admin.
  - Invitado sin `attended_at` recibe `403` al intentar subir (`EventDay`) o ver (`Summary`/`Past`).
  - Sin ningún invitado escaneado en el evento, no se permite subir fotos.
  - Al llegar a `00:00` del día siguiente (`Summary`), se bloquean nuevas subidas y se habilita la visualización para admin e invitados con `attended_at`.
  - Cooldown devuelve `429` y el techo elástico bloquea al superar la cuota individual sin impedir llegar a `200` entre varios invitados.
  - Los metadatos (`guest_name`, `category_name`, `taken_at`) aparecen en `GET /api/events/{event}/photos` (admin) y **nunca** en `GET /api/public/guest/{qr_token}/photos`.
