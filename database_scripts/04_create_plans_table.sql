-- Empresa: Bigbitbyte
-- Autor: Ivan Hernandez Hinojosa
-- Fecha de creación: 13/noviembre/2026
-- Propósito: Crea los planes disponibles para las cuentas organizadoras. (migración 2026_11_13_213603_create_plans_table)

USE bigbitbyte_db;

create table `plans` (`id` bigint unsigned not null auto_increment primary key, `name` varchar(255) not null, `slug` varchar(255) not null, `price` decimal(10, 2) not null default '0', `max_events` int unsigned null, `max_guests` int unsigned null, `is_free` tinyint(1) not null default '0', `created_at` timestamp null, `updated_at` timestamp null) default character set utf8mb4 collate 'utf8mb4_unicode_ci' engine = InnoDB;

alter table `plans` add unique `plans_slug_unique`(`slug`);
