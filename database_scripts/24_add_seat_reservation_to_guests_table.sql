-- Empresa: Bigbitbyte
-- Autor: Ivan Hernandez Hinojosa
-- Fecha de creación: 25/noviembre/2026
-- Propósito: Agrega a cada invitado la mesa y silla reservada en el plano. (migración 2026_11_25_190200_add_seat_reservation_to_guests_table)

USE bigbitbyte_db;

alter table `guests` add `table_id` bigint unsigned null;

alter table `guests` add constraint `guests_table_id_foreign` foreign key (`table_id`) references `tables` (`id`) on delete set null;

alter table `guests` add `seat_number` tinyint unsigned null;

alter table `guests` add unique `guests_table_id_seat_number_unique`(`table_id`, `seat_number`);
