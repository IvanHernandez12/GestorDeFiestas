# Formato Único de Control de Cambios a Base de Datos (F-CCBD)

| Campo | Contenido |
|---|---|
| ID de solicitud | REQ-DB-004 |
| Fecha de petición | 05/12/2026 |
| Solicitante (desarrollador) | Carlos González Laines |
| Tipo de cambio | [ ] Usuario/Rol  [ ] Tabla/Relación/Llave  [ ] SP/Trigger  [ ] Diccionario de datos  [X] Corrección de datos |
| Descripción y justificación | Corrección de datos sin cambios de esquema. (1) Las respuestas enviadas desde el QR personal solo se guardaban en `guests.status`; se copian a `guests.invitation_status`, que es la columna que consulta el organizador. (2) Los correos de `users` se guardan en minúsculas para que el acceso no distinga mayúsculas. (3) Se liberan las sillas de los invitados que rechazaron. Antes de aplicar en un entorno con datos reales se genera un respaldo. |
| Script SQL propuesto | `database_scripts/36_repair_guest_responses_and_user_emails.sql` y `37_free_seats_of_declined_guests.sql` (pegar el enlace del commit en GitHub) |
| Revisado y aprobado por (DBA) | |
| Firma / visto bueno | |
