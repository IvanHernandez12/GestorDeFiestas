-- Empresa: Bigbitbyte
-- Autor: Ivan Hernandez Hinojosa
-- Fecha de creación: 13/noviembre/2026
-- Propósito: Crea salones con ubicación, aforo y rangos de precio. (migración 2026_11_13_213604_create_venues_table)

USE bigbitbyte_db;

create table `venues` (`id` bigint unsigned not null auto_increment primary key, `name` varchar(255) not null, `address` varchar(255) not null, `lat` decimal(10, 7) not null, `lng` decimal(10, 7) not null, `capacity` int not null, `min_price` decimal(12, 2) not null, `max_price` decimal(12, 2) not null, `contact_info` varchar(255) null, `google_maps_url` varchar(255) null) default character set utf8mb4 collate 'utf8mb4_unicode_ci' engine = InnoDB;
