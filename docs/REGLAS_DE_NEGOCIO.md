# Reglas de Negocio — Gestor de Fiestas by BigBitByte

Documento oficial de reglas de negocio para el ciclo de vida de eventos, planes de servicio, permisos y restricciones de acceso.

---

## 1. Planes, Precios y Capacidades

Los planes dejan de medirse por número de eventos y pasan a medirse **por capacidad de invitados**. Cada usuario puede gestionar **un (1) evento activo a la vez**.

| Plan | Precio (MXN / evento) | Límite de Invitados | Módulos y Permisos Habilitados |
| :--- | :---: | :---: | :--- |
| **Gratuito** | `$0` | Hasta **10** | Únicamente **Invitados** (registro/RSVP) e **Invitaciones QR**. Se ocultan en el dashboard: Croquis 2D, Presupuesto/Seguimiento y Proveedores/Paquetes. |
| **Básico** | `$100` | Hasta **50** | Invitados, Invitaciones QR, Croquis 2D, Presupuesto/Seguimiento y Proveedores/Paquetes. |
| **Intermedio** | `$250` | Hasta **100** | Todo lo del Plan Básico + beneficios comerciales de nivel Intermedio (descuentos en proveedores/almacenamiento y reportes). |
| **Avanzado** | `$499` | Hasta **250** | Todo lo del Plan Intermedio + beneficios comerciales de nivel Avanzado (paquete de fotos, asistente de acomodo y bitácora/folio). |

### Cambio de plan (Upgrade)
- Si un usuario inicia en **Plan Gratuito** con un evento ya creado y actualiza a un plan superior (**Básico**, **Intermedio** o **Avanzado**), **su evento actual se actualiza automáticamente** para ampliar el límite de invitados y desbloquear los módulos del nuevo plan, conservando todos los invitados y datos previamente registrados.

---

## 2. Creación y Confirmación de Evento

1. **Un evento activo por vez:** Un usuario no puede crear un nuevo evento mientras tenga uno en curso (Fase 1, Fase 2 o Día +1).
2. **Horizonte máximo de fecha:** La fecha elegible para el evento (`event_date`) tiene un límite máximo de **6 meses hacia adelante** a partir de la fecha actual.
3. **Ventana de advertencia y confirmación irreversible:**
   - Antes de guardar el evento, el sistema debe mostrar un modal de confirmación preguntando si la fecha indicada es correcta.
   - Se advertirá explícitamente que **una vez confirmada la fecha, el evento será irreversible y no podrá eliminarse ni modificarse su fecha**.
   - El modal incluirá un **pequeño calendario** para que el usuario pueda corregir la fecha antes de confirmar si detecta un error.

---

## 3. Ciclo de Vida del Evento (Fases)

Tomando `event_date` como el **Día 0**:

| Etapa | Ventana de Tiempo | Comportamiento y Permisos |
| :--- | :--- | :--- |
| **Fase 1: Planeación** | Desde la creación hasta `Día -1` | Edición completa habilitada según los permisos y límite de invitados del plan activo del usuario. |
| **Fase 2: Día del Evento** | `Día 0` (`event_date`) | **Solo lectura operativa.** El usuario puede ver los invitados confirmados y su ubicación en el mapa 2D, pero **no puede modificar nada** (no mover mesas, no agregar ni editar invitados). |
| **Post-evento (Resumen)** | `Día +1` (día siguiente) | El usuario puede consultar el resumen de su evento recién terminado. **Todavía no puede crear un nuevo evento.** |
| **Fase 3: Eventos Pasados** | `Día +2` hasta `Día +16` (**15 días**) | • A partir del **Día +2**, el usuario ya puede **crear un nuevo evento**, el cual arranca en **Fase 1 con Plan Gratuito**.<br>• Desde ese **Día +2** comienzan a correr **15 días** en los que el evento anterior permanece disponible en el apartado **"Ver eventos pasados"**.<br>• En **"Ver eventos pasados"** solo se pueden consultar detalles (quién asistió, quién faltó), **sin editar nada**.<br>• Si el evento contaba con plan de fotos, dispone de estos **15 días** para descargarlas.<br>• Durante esta etapa, la consulta del evento pasado opera con vista/permisos equivalentes al **Plan Gratuito**. |
| **Expiración de Historial** | `Día +17` en adelante | Se cumplen los 15 días de consulta y el evento pasado expira de la vista. El usuario conserva acceso al sistema para crear y organizar un nuevo evento. |

---

## 4. Restricciones Generales

- **Eliminación:** Una vez confirmada la fecha del evento, el usuario **no tiene facultad para eliminarlo**.
- **Nuevos eventos:** Todo nuevo evento creado a partir del `Día +2` inicia siempre en **Fase 1** bajo el **Plan Gratuito** (10 invitados), pudiendo escalarse mediante pago en cualquier momento de la Fase 1.

---

## 5. Módulo de Fotos y Escáner QR (Plan Avanzado)

Las reglas detalladas y arquitectura de implementación se encuentran documentadas en [PLAN_MODULO_FOTOS_Y_QR.md](PLAN_MODULO_FOTOS_Y_QR.md). En resumen:

1. **Escáner QR en Web:** El administrador accede con su correo y contraseña al apartado de escaneo de QR dentro de la aplicación web durante el `Día 0` (`EventDay`). Escanear al invitado registra su asistencia (`attended_at`) y habilita su cámara en la app móvil (Flutter).
2. **Subida exclusiva de invitados en App Móvil:** El administrador no sube fotos desde la web. Solo invitados con QR escaneado pueden subir fotos el `Día 0` hasta las `23:59` (`America/Mexico_City`). Si ningún invitado es escaneado, la subida nunca se abre.
3. **Límites anti-saturación:** Máximo `200` fotos por evento, cooldown de `45–60 s` entre tomas por invitado y techo elástico por participante (`max(20, ceil(200 / invitados * 2))`) para evitar monopolio sin dejar vacío el álbum.
4. **Visibilidad del álbum:** Tanto el administrador (web) como los invitados con asistencia escaneada (Flutter) pueden ver las fotos únicamente a partir del **día siguiente (`00:00` del `Día +1`)** y durante los `15 días` de eventos pasados.
5. **Metadatos privados:** El nombre del invitado, su categoría (o `"General"`) y la fecha de captura se muestran **exclusivamente** al administrador en la web y nunca en la app móvil ni endpoints públicos.
