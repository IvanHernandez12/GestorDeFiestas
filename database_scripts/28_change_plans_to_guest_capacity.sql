-- Empresa: Bigbitbyte
-- Autor: Carlos González Laines
-- Fecha de creación: 02/diciembre/2026
-- Propósito: Cambia los planes a capacidad por invitados y módulos. (migración 2026_12_02_000001_change_plans_to_guest_capacity)

USE bigbitbyte_db;

alter table `plans` add `modules` json null;

alter table `plans` drop `max_events`;
