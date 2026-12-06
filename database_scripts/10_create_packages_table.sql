-- Empresa: Bigbitbyte
-- Autor: Ivan Hernandez Hinojosa
-- Fecha de creación: 13/noviembre/2026
-- Propósito: Crea paquetes de proveedores asociados a un evento. (migración 2026_11_13_213609_create_packages_table)

USE bigbitbyte_db;

create table `packages` (`id` bigint unsigned not null auto_increment primary key, `event_id` bigint unsigned not null, `name` varchar(255) not null, `description` text null, `estimated_price` decimal(12, 2) not null default '0', `created_at` timestamp null, `updated_at` timestamp null) default character set utf8mb4 collate 'utf8mb4_unicode_ci' engine = InnoDB;

alter table `packages` add constraint `packages_event_id_foreign` foreign key (`event_id`) references `events` (`id`) on delete cascade;
