-- Empresa: Bigbitbyte
-- Autor: Carlos González Laines
-- Fecha de creación: 02/diciembre/2026
-- Propósito: Permite conciliar con MercadoPago las compras de plan. (migración 2026_12_02_000005_add_mercadopago_columns_to_plan_purchases_table)

USE bigbitbyte_db;

alter table `plan_purchases` add `mercadopago_preference_id` varchar(255) null;

alter table `plan_purchases` add `mercadopago_payment_id` varchar(255) null;

alter table `plan_purchases` add unique `plan_purchases_mercadopago_payment_id_unique`(`mercadopago_payment_id`);
