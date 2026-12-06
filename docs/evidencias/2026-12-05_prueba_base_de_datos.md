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
