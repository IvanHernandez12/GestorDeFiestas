# Especificación del Sistema: Gestor de eventos Bigbitbyte

## 1. Módulo de Planes y Auth
Los planes se compran **por evento** y se miden por capacidad de invitados. Cada usuario gestiona **un evento activo a la vez**. Catálogo en `config/business.php`.

| Plan | Precio (MXN / evento) | Invitados | Módulos |
| :--- | :---: | :---: | :--- |
| Gratuito | $0 | 10 | Invitados e invitaciones QR |
| Básico | $100 | 50 | + Croquis 2D, presupuesto, proveedores |
| Intermedio | $250 | 100 | + 10% de descuento en proveedores, reportes (impresión y CSV) |
| Avanzado | $499 | 250 | + Álbum (200 fotos de 2 MB), asistente de acomodo, bitácora y folio |

- Todo evento inicia en Gratuito. En planeación puede ampliarse pagando la diferencia, conservando los datos.
- La compra de planes opera solo en modo simulación (`PAYMENT_SIMULATION=true`).
- **App Móvil:** Los invitados no tienen login. Acceden mediante un token UUID público generado por el evento.

## Ciclo de vida del evento
La fecha del evento es el Día 0, evaluada en la zona horaria `business.timezone`.

| Etapa | Ventana | Permisos |
| :--- | :--- | :--- |
| Planeación | Hasta Día -1 | Edición según plan |
| Día del evento | Día 0 | Solo lectura; se registra asistencia y se suben fotos |
| Resumen | Día +1 | Consulta y fotos; no se puede crear otro evento |
| Pasado | Día +2 a +16 | Consulta con vista de plan Gratuito; descarga de fotos; ya se puede crear otro evento |
| Expirado | Día +17 | Fuera de la vista |

- La fecha se elige entre 15 días y 6 meses a partir de hoy, se confirma en un diálogo y no puede modificarse.
- El organizador no puede eliminar eventos. Soporte puede cancelarlos: `php artisan events:cancel {evento} --reason="..."`.
- Las confirmaciones de asistencia se cierran a partir del Día 0.

## 2. Módulo de Eventos y Salones
- **Creación:** Nombre, Categoría (Boda, Cumpleaños, etc.), Fecha (confirmada), Invitados y, de forma opcional, salón y reglamento. El presupuesto total se captura en planes de pago.
- **Salones (Tabla `venues`):** `id`, `name`, `address`, `lat`, `lng`, `capacity`, `min_price`, `max_price`, `contact_info`, `google_maps_url`.
- **Lógica de Precios (Estimación):** 
  El precio se calcula automáticamente según la capacidad:
  - Hasta 50 personas: $3,000 - $8,000 MXN
  - 51 - 150 personas: $7,000 - $25,000 MXN
  - 151 - 300 personas: $20,000 - $60,000 MXN
  - Más de 300 personas: $50,000 - $200,000+ MXN
- **Presupuesto:** El sistema toma el `min_price` del salón seleccionado y lo resta al presupuesto total. El presupuesto restante se usa para calcular los paquetes de proveedores.

## 3. Distribución de Mesas (Algoritmo y Konva.js)
- **Regla:** Máx 8 personas por mesa.
- **Prioridad:** Cat 1 (más cerca del escenario/pista de baile/mesa de novios), Cat 2, etc.
- **Algoritmo:** Divide a los invitados de Cat 1 en bloques de 8 (ej. 20 = 8+8+4) y asigna las mesas más cercanas al punto focal.
- **Interfaz:** Canvas interactivo (Konva.js) donde el organizador puede arrastrar mesas y áreas, respetando el aforo del salón.

## 4. Paquetes Dinámicos
- Basado en el presupuesto restante y el tipo de evento.
- El usuario puede seleccionar/deseleccionar proveedores (ej. quitar pastel) y el total se recalcula en tiempo real.

## 5. App Móvil (Flutter) - Invitados
- **Invitación:** Datos del evento, reglamento, QR de acceso.
- **Cómo llegar:** Mapa con ruta desde ubicación actual al salón (abre Google Maps/Waze).
- **Álbum:** Toma fotos y las sube a la galería del evento (plan Avanzado, Día 0 y Día +1).