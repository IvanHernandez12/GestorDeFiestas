-- Empresa: Bigbitbyte
-- Autor: Ivan Hernandez Hinojosa
-- Fecha de creación: 13/noviembre/2026
-- Propósito: Crea el catálogo de proveedores para los paquetes de eventos. (migración 2026_11_13_213608_create_providers_table)

USE bigbitbyte_db;

create table `providers` (`id` bigint unsigned not null auto_increment primary key, `name` varchar(255) not null, `category` varchar(255) not null, `contact_info` varchar(255) null, `description` text null, `created_at` timestamp null, `updated_at` timestamp null) default character set utf8mb4 collate 'utf8mb4_unicode_ci' engine = InnoDB;
