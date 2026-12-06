# Formato Único de Control de Cambios a Base de Datos (F-CCBD)

| Campo | Contenido |
|---|---|
| ID de solicitud | REQ-DB-001 |
| Fecha de petición | 05/12/2026 |
| Solicitante (desarrollador) | Carlos González Laines |
| Tipo de cambio | [ ] Usuario/Rol  [X] Tabla/Relación/Llave  [ ] SP/Trigger  [X] Diccionario de datos |
| Descripción y justificación | Se renombra `guests.category_id` a `guests.guest_category_id` para cumplir la nomenclatura de llaves foráneas del manual (prefijo singular de la tabla origen). La API sigue entregando y recibiendo `category_id`, por lo que la web y la aplicación móvil no cambian. |
| Script SQL propuesto | `database_scripts/33_rename_category_id_on_guests_table.sql` (pegar el enlace del commit en GitHub) |
| Revisado y aprobado por (DBA) | |
| Firma / visto bueno | |
