# Formato Único de Control de Cambios a Base de Datos (F-CCBD)

| Campo | Contenido |
|---|---|
| ID de solicitud | REQ-DB-002 |
| Fecha de petición | 05/12/2026 |
| Solicitante (desarrollador) | Carlos González Laines |
| Tipo de cambio | [X] Usuario/Rol  [ ] Tabla/Relación/Llave  [ ] SP/Trigger  [ ] Diccionario de datos |
| Descripción y justificación | Se definen los roles `rol_aplicacion` (SELECT, INSERT, UPDATE, DELETE) y `rol_administrador`, con los usuarios `DB_DEV` y `DB_ADMIN`, para separar la conexión de la aplicación de los cambios de estructura. `DELETE` es necesario para quitar invitados, mesas y sesiones. |
| Script SQL propuesto | `database_scripts/00_crear_base_usuarios_y_roles.sql` (pegar el enlace del commit en GitHub) |
| Revisado y aprobado por (DBA) | |
| Firma / visto bueno | |
