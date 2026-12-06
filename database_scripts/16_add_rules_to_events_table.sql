-- Empresa: Bigbitbyte
-- Autor: Ivan Hernandez Hinojosa
-- Fecha de creación: 14/noviembre/2026
-- Propósito: Guarda el reglamento opcional de cada evento. (migración 2026_11_14_134428_add_rules_to_events_table)

USE bigbitbyte_db;

alter table `events` add `rules` text null;
