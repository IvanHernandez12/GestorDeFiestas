-- Empresa: Bigbitbyte
-- Autor: Ivan Hernandez Hinojosa
-- Fecha de creación: 13/noviembre/2026
-- Propósito: Renombra el UUID público de los eventos para el acceso móvil. (migración 2026_11_13_215932_rename_public_token_to_public_uuid_on_events_table)

USE bigbitbyte_db;

alter table `events` rename column `public_token` to `public_uuid`;
