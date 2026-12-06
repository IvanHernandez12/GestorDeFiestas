-- Empresa: Bigbitbyte
-- Autor: Ivan Hernandez Hinojosa
-- Fecha de creación: 13/noviembre/2026
-- Propósito: Asocia cada usuario a su plan de servicio. (migración 2026_11_13_213712_add_plan_id_to_users_table)

USE bigbitbyte_db;

alter table `users` add `plan_id` bigint unsigned null after `id`;

alter table `users` add constraint `users_plan_id_foreign` foreign key (`plan_id`) references `plans` (`id`) on delete set null;
