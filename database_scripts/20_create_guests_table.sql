-- Empresa: Bigbitbyte
-- Autor: Ivan Hernandez Hinojosa
-- Fecha de creación: 20/noviembre/2026
-- Propósito: Crea la tabla de invitados vinculados a eventos y categorías. (migración 2026_11_21_002319_create_guests_table)

USE bigbitbyte_db;

create table `guests` (`id` bigint unsigned not null auto_increment primary key, `event_id` bigint unsigned not null, `name` varchar(255) not null, `email` varchar(255) null, `category_id` bigint unsigned not null, `qr_token` char(36) not null, `created_at` timestamp null, `updated_at` timestamp null) default character set utf8mb4 collate 'utf8mb4_unicode_ci' engine = InnoDB;

alter table `guests` add constraint `guests_event_id_foreign` foreign key (`event_id`) references `events` (`id`) on delete cascade;

alter table `guests` add constraint `guests_category_id_foreign` foreign key (`category_id`) references `guest_categories` (`id`) on delete cascade;

alter table `guests` add unique `guests_qr_token_unique`(`qr_token`);
