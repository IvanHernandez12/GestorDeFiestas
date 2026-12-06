-- Empresa: Bigbitbyte
-- Autor: Ivan Hernandez Hinojosa
-- Fecha de creación: 14/noviembre/2026
-- Propósito: Añade los campos de precio y capacidad al catálogo de proveedores. (migración 2026_11_14_144042_add_catalog_fields_to_providers_table)

USE bigbitbyte_db;

alter table `providers` add `price` decimal(12, 2) null after `category`;

alter table `providers` add `capacity` int unsigned null after `price`;
