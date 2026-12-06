-- Empresa: Bigbitbyte
-- Autor: Ivan Hernandez Hinojosa
-- Fecha de creación: 25/noviembre/2026
-- Propósito: Agrega forma y dimensiones configurables a las mesas de un evento. (migración 2026_11_25_190000_add_shape_and_dimensions_to_tables_table)

USE bigbitbyte_db;

alter table `tables` add `shape` varchar(255) not null default 'round';

alter table `tables` add `width` smallint unsigned not null default '76';

alter table `tables` add `height` smallint unsigned not null default '76';
