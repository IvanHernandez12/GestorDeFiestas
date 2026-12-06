-- Empresa: Bigbitbyte
-- Autor: Ivan Hernandez Hinojosa
-- Fecha de creación: 13/noviembre/2026
-- Propósito: Crea mesas asignadas a eventos y categorías de invitados. (migración 2026_11_13_213607_create_tables_table)

USE bigbitbyte_db;

create table `tables` (`id` bigint unsigned not null auto_increment primary key, `event_id` bigint unsigned not null, `guest_category_id` bigint unsigned null, `table_number` int unsigned not null, `capacity` tinyint unsigned not null default '8', `position_x` decimal(8, 2) not null default '0', `position_y` decimal(8, 2) not null default '0', `created_at` timestamp null, `updated_at` timestamp null) default character set utf8mb4 collate 'utf8mb4_unicode_ci' engine = InnoDB;

alter table `tables` add constraint `tables_event_id_foreign` foreign key (`event_id`) references `events` (`id`) on delete cascade;

alter table `tables` add constraint `tables_guest_category_id_foreign` foreign key (`guest_category_id`) references `guest_categories` (`id`) on delete set null;

alter table `tables` add unique `tables_event_id_table_number_unique`(`event_id`, `table_number`);
