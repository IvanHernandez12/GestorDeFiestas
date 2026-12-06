-- Empresa: Bigbitbyte
-- Autor: Carlos González Laines
-- Fecha de creación: 05/diciembre/2026
-- Propósito: Libera las sillas que conservaban los invitados que rechazaron. (migración 2026_12_05_000005_free_seats_of_declined_guests)

USE bigbitbyte_db;

update `guests` set `table_id` = null, `seat_number` = null where `invitation_status` = 'rejected' and `table_id` is not null;
