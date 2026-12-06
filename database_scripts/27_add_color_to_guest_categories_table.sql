-- Empresa: Bigbitbyte
-- Autor: Jorge Darien Cabrera Bastidas
-- Fecha de creación: 29/noviembre/2026
-- Propósito: Agrega el campo color a las categorías de invitados. (migración 2026_11_29_212116_add_color_to_guest_categories_table)

USE bigbitbyte_db;

alter table `guest_categories` add `color` varchar(7) null after `priority`;
