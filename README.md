<p align="center"><img src="public/references/LogoBigBitByte.png" alt="Logo de Bigbitbyte" width="120"></p>

# Bigbitbyte — Gestor de eventos

Sistema web para planear eventos: invitados e invitaciones con QR, croquis 2D del salón, presupuesto, paquetes de proveedores, planes por evento y administración de cuentas.

**Equipo:** Carlos González Laines · Jorge Darien Cabrera Bastidas · Ivan Hernández Hinojosa
La aplicación móvil para invitados se mantiene fuera de este repositorio.

## Tecnología

PHP 8.3+ · Laravel 13 · Inertia + Vue 3 · Tailwind CSS 4 · Konva · MySQL 8 (entrega) · SQLite (desarrollo y pruebas)

## Instalación

```bash
composer install
npm install
cp .env.example .env
php artisan key:generate
php artisan migrate --seed
npm run build
php artisan serve
```

Define `SUPERADMIN_PASSWORD` en `.env` antes de sembrar la cuenta superadministradora.

### MySQL

1. Cambia las contraseñas de `database_scripts/00_crear_base_usuarios_y_roles.sql` en una copia local y ejecútala como `root`.
2. Ejecuta las migraciones con `DB_ADMIN`.
3. Configura la aplicación con `DB_CONNECTION=mysql`, `DB_DATABASE=bigbitbyte_db` y `DB_USERNAME=DB_DEV`.

PHP necesita la extensión `pdo_mysql`.

### Docker

Define `MYSQL_APP_PASSWORD` y `MYSQL_ROOT_PASSWORD` en `.env` y ejecuta `docker compose up --build`. La primera vez, carga los catálogos con `docker compose exec app php artisan db:seed --force`.

## Calidad

```bash
vendor/bin/pest
vendor/bin/pint
```

## Documentación

| Tema | Ubicación |
|---|---|
| Reglas del sistema | `docs/SPEC.md` |
| Tareas y definición de terminado | `docs/TASKS.md` |
| Diccionario de datos y diagrama ER | `docs/base_de_datos/` |
| Control de cambios de base de datos | `docs/base_de_datos/F-CCBD/` |
| Scripts SQL y respaldo | `database_scripts/` |
| Evidencias | `docs/evidencias/` |
