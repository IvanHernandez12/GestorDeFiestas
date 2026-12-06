-- Empresa: Bigbitbyte
-- Autor: Ivan Hernandez Hinojosa
-- Fecha de creación: 24/noviembre/2026
-- Propósito: Guarda el estado y las referencias de pago de paquetes de eventos. (migración 2026_11_24_144302_add_payment_status_to_packages_table)

USE bigbitbyte_db;

alter table `packages` add `is_paid` tinyint(1) not null default '0' after `estimated_price`;

alter table `packages` add `payment_reference` char(36) null after `is_paid`;

alter table `packages` add `mercadopago_preference_id` varchar(255) null after `payment_reference`;

alter table `packages` add `mercadopago_payment_id` varchar(255) null after `mercadopago_preference_id`;

alter table `packages` add unique `packages_payment_reference_unique`(`payment_reference`);

alter table `packages` add unique `packages_mercadopago_preference_id_unique`(`mercadopago_preference_id`);

alter table `packages` add unique `packages_mercadopago_payment_id_unique`(`mercadopago_payment_id`);
