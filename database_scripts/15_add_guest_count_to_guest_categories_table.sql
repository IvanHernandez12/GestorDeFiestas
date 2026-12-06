-- Empresa: Bigbitbyte
-- Autor: Ivan Hernandez Hinojosa
-- Fecha de creación: 13/noviembre/2026
-- Propósito: Guarda la cantidad de invitados asignados a cada categoría. (migración 2026_11_13_220912_add_guest_count_to_guest_categories_table)

USE bigbitbyte_db;

alter table `guest_categories` add `guest_count` int unsigned not null default '0' after `name`;
