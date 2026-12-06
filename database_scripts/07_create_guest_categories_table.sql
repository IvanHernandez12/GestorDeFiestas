-- Empresa: Bigbitbyte
-- Autor: Ivan Hernandez Hinojosa
-- Fecha de creación: 13/noviembre/2026
-- Propósito: Crea categorías de invitados priorizadas por evento. (migración 2026_11_13_213606_create_guest_categories_table)

USE bigbitbyte_db;

create table `guest_categories` (`id` bigint unsigned not null auto_increment primary key, `event_id` bigint unsigned not null, `name` varchar(255) not null, `priority` tinyint unsigned not null default '1', `created_at` timestamp null, `updated_at` timestamp null) default character set utf8mb4 collate 'utf8mb4_unicode_ci' engine = InnoDB;

alter table `guest_categories` add constraint `guest_categories_event_id_foreign` foreign key (`event_id`) references `events` (`id`) on delete cascade;
