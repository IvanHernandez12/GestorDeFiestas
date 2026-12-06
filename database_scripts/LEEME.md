# Scripts SQL de Bigbitbyte

Copia en SQL (MySQL 8) de las migraciones de Laravel, para revisión y auditoría.

- El mecanismo oficial de cambios es la migración: `php artisan migrate`.
- Los scripts se aplican en orden numérico sobre una base vacía; `00` se ejecuta como root.
- Las migraciones que solo mueven datos no generan script.
- Cada cambio nuevo agrega su migración, su script, su formato F-CCBD y su entrada en `docs/base_de_datos/diccionario.md`.
