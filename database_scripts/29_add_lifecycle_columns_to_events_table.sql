-- Empresa: Bigbitbyte
-- Autor: Carlos González Laines
-- Fecha de creación: 02/diciembre/2026
-- Propósito: Mueve el plan al evento y registra la confirmación de fecha y la cancelación. (migración 2026_12_02_000002_add_lifecycle_columns_to_events_table)

USE bigbitbyte_db;

alter table `events` add `plan_id` bigint unsigned null;

alter table `events` add constraint `events_plan_id_foreign` foreign key (`plan_id`) references `plans` (`id`) on delete set null;

alter table `events` add `date_confirmed_at` timestamp null;

alter table `events` add `cancelled_at` timestamp null;
