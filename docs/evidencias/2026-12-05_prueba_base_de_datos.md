# Evidencia: prueba de base de datos en MySQL

**Empresa:** Bigbitbyte · **Fecha:** 05/diciembre/2026 · **Entorno:** MySQL 8.0.45, instancia temporal local en el puerto 3399 (no es la base de entrega).

| Prueba | Resultado |
|---|---|
| Ejecutar `00` (base, roles y usuarios) y los 33 scripts en orden sobre una base vacía | Sin errores: 22 tablas y 23 llaves foráneas |
| Comparar columnas contra la base SQLite creada por las migraciones | Sin diferencias |
| `DB_DEV`: insertar, consultar, modificar y borrar | Permitido |
| `DB_DEV`: crear una tabla | Rechazado (`ERROR 1142 CREATE command denied`) |
| `respaldo.ps1` | Generó `Backup_Bigbitbyte_20261205.sql` (28920 bytes) |
| Restaurar el respaldo en una base nueva | 22 tablas, igual que el origen |

**Pendiente:** ejecutar la aplicación sobre MySQL. El PHP del equipo donde se hizo la prueba no tiene el controlador `pdo_mysql`; las pruebas automáticas corren en SQLite.

## Segunda prueba (tabla de mensajes de contacto)

Misma fecha y tipo de entorno (instancia temporal de MySQL 8 en el puerto 3399).

| Prueba | Resultado |
|---|---|
| Ejecutar `00` y los 35 scripts en orden sobre una base vacía | Sin errores: 23 tablas y 23 llaves foráneas |
| Comparar nombres de columnas contra la base SQLite de las migraciones | Sin diferencias |
| `DB_DEV`: insertar, modificar y borrar en `contact_messages` | Permitido |
| `DB_DEV`: crear una tabla | Rechazado (`ERROR 1142`) |
| `respaldo.ps1` y restauración en una base nueva | 23 tablas, igual que el origen |

## Tercera prueba (correcciones de datos)

Misma fecha y tipo de entorno (instancia temporal de MySQL 8 en el puerto 3399).

| Prueba | Resultado |
|---|---|
| Ejecutar `00` y los 37 scripts en orden sobre una base vacía | Sin errores: 23 tablas y 23 llaves foráneas |
| Ejecutar `36` y `37` dos veces sobre filas de ejemplo | Sin errores; correo en minúsculas, respuesta recuperada y silla liberada |
