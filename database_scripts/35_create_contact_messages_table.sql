-- Empresa: Bigbitbyte
-- Autor: Carlos González Laines
-- Fecha de creación: 05/diciembre/2026
-- Propósito: Crea la tabla de mensajes del formulario de contacto. (migración 2026_12_05_000003_create_contact_messages_table)

USE bigbitbyte_db;

create table `contact_messages` (`id` bigint unsigned not null auto_increment primary key, `name` varchar(100) not null, `email` varchar(255) not null, `message` text not null, `attended_at` timestamp null, `created_at` timestamp null, `updated_at` timestamp null) default character set utf8mb4 collate 'utf8mb4_unicode_ci' engine = InnoDB;
