# Formato Único de Control de Cambios a Base de Datos (F-CCBD)

| Campo | Contenido |
|---|---|
| ID de solicitud | REQ-DB-003 |
| Fecha de petición | 05/12/2026 |
| Solicitante (desarrollador) | Carlos González Laines |
| Tipo de cambio | [ ] Usuario/Rol  [X] Tabla/Relación/Llave  [ ] SP/Trigger  [X] Diccionario de datos |
| Descripción y justificación | Se crea la tabla `contact_messages` para guardar las consultas del formulario público de contacto; el superadministrador puede atenderlas y eliminarlas. Se agrega además el script faltante de la columna `guests.status` (migración del 04/12/2026), para que los scripts reproduzcan el esquema. Contiene datos personales (nombre y correo), declarados en el aviso de privacidad. |
| Script SQL propuesto | `database_scripts/34_add_status_to_guests_table.sql` y `35_create_contact_messages_table.sql` (pegar el enlace del commit en GitHub) |
| Revisado y aprobado por (DBA) | |
| Firma / visto bueno | |
