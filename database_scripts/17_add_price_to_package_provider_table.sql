-- Empresa: Bigbitbyte
-- Autor: Ivan Hernandez Hinojosa
-- Fecha de creación: 14/noviembre/2026
-- Propósito: Guarda el precio individual de cada proveedor en un paquete. (migración 2026_11_14_134429_add_price_to_package_provider_table)

USE bigbitbyte_db;

alter table `package_provider` add `price` decimal(12, 2) not null default '0';
