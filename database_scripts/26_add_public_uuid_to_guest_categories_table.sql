-- Empresa: Bigbitbyte
-- Autor: Ivan Hernandez Hinojosa
-- Fecha de creación: 26/noviembre/2026
-- Propósito: Agrega un token público a cada categoría para compartir una invitación grupal por QR. (migración 2026_11_26_031225_add_public_uuid_to_guest_categories_table)

USE bigbitbyte_db;

alter table `guest_categories` add `public_uuid` char(36) null;

alter table `guest_categories` add unique `guest_categories_public_uuid_unique`(`public_uuid`);
