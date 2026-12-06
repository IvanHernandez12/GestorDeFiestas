-- Empresa: Bigbitbyte
-- Autor: Ivan Hernandez Hinojosa
-- Fecha de creación: 26/noviembre/2026
-- Propósito: Agrega el estado de la invitación de cada invitado para seguimiento por categoría. (migración 2026_11_26_031224_add_invitation_status_to_guests_table)

USE bigbitbyte_db;

alter table `guests` add `invitation_status` varchar(20) not null default 'pending';

alter table `guests` add index `guests_category_id_invitation_status_index`(`category_id`, `invitation_status`);
