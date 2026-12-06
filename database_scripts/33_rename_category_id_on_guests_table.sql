-- Empresa: Bigbitbyte
-- Autor: Carlos González Laines
-- Fecha de creación: 05/diciembre/2026
-- Propósito: Renombra la llave foránea de invitados a guest_category_id, según el manual de base de datos. (migración 2026_12_05_000001_rename_category_id_on_guests_table)

USE bigbitbyte_db;

alter table `guests` rename column `category_id` to `guest_category_id`;
