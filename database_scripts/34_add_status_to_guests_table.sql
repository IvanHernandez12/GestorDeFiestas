-- Empresa: Bigbitbyte
-- Autor: Carlos González Laines
-- Fecha de creación: 05/diciembre/2026
-- Propósito: Agrega el estado de respuesta del invitado y copia el estado de la invitación. (migración 2026_12_04_160847_add_status_to_guests_table)

USE bigbitbyte_db;

alter table `guests` add `status` varchar(20) not null default 'pending' after `invitation_status`;

update `guests` set `status` = `invitation_status`;
