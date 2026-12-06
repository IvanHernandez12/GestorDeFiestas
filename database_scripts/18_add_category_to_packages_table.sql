-- Empresa: Bigbitbyte
-- Autor: Ivan Hernandez Hinojosa
-- Fecha de creación: 14/noviembre/2026
-- Propósito: Añade la categoría de catálogo a los paquetes de proveedores. (migración 2026_11_14_144029_add_category_to_packages_table)

USE bigbitbyte_db;

alter table `packages` add `category` varchar(255) null after `event_id`;

alter table `packages` modify `event_id` bigint unsigned null;
