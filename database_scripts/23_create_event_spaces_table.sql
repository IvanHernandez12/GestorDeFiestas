-- Empresa: Bigbitbyte
-- Autor: Ivan Hernandez Hinojosa
-- Fecha de creación: 25/noviembre/2026
-- Propósito: Crea los espacios personalizables del plano de un evento. (migración 2026_11_25_190100_create_event_spaces_table)

USE bigbitbyte_db;

create table `event_spaces` (`id` bigint unsigned not null auto_increment primary key, `event_id` bigint unsigned not null, `name` varchar(255) not null, `type` varchar(255) not null, `position_x` decimal(8, 2) not null default '0', `position_y` decimal(8, 2) not null default '0', `width` smallint unsigned not null default '160', `height` smallint unsigned not null default '100', `created_at` timestamp null, `updated_at` timestamp null) default character set utf8mb4 collate 'utf8mb4_unicode_ci' engine = InnoDB;

alter table `event_spaces` add constraint `event_spaces_event_id_foreign` foreign key (`event_id`) references `events` (`id`) on delete cascade;
