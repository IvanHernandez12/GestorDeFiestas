-- Empresa: Bigbitbyte
-- Autor: Carlos González Laines
-- Fecha de creación: 05/diciembre/2026
-- Propósito: Crea la base de datos, los roles y los usuarios. Ejecutar como root.

-- Sustituir las contraseñas antes de ejecutar. No subir contraseñas reales al repositorio.
CREATE DATABASE IF NOT EXISTS bigbitbyte_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

CREATE ROLE IF NOT EXISTS 'rol_aplicacion';
GRANT SELECT, INSERT, UPDATE, DELETE ON bigbitbyte_db.* TO 'rol_aplicacion';

CREATE ROLE IF NOT EXISTS 'rol_administrador';
GRANT ALL PRIVILEGES ON bigbitbyte_db.* TO 'rol_administrador';

CREATE USER IF NOT EXISTS 'DB_DEV'@'localhost' IDENTIFIED BY 'CAMBIAR_PASSWORD_APP';
GRANT 'rol_aplicacion' TO 'DB_DEV'@'localhost';
SET DEFAULT ROLE 'rol_aplicacion' TO 'DB_DEV'@'localhost';

CREATE USER IF NOT EXISTS 'DB_ADMIN'@'localhost' IDENTIFIED BY 'CAMBIAR_PASSWORD_ADMIN';
GRANT 'rol_administrador' TO 'DB_ADMIN'@'localhost';
SET DEFAULT ROLE 'rol_administrador' TO 'DB_ADMIN'@'localhost';
