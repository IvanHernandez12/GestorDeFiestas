-- Empresa: Bigbitbyte
-- Autor: Ivan Hernandez Hinojosa
-- Fecha de creación: 13/noviembre/2026
-- Propósito: Crea eventos organizados por los usuarios. (migración 2026_11_13_213605_create_events_table)

USE bigbitbyte_db;

create table `events` (`id` bigint unsigned not null auto_increment primary key, `user_id` bigint unsigned not null, `venue_id` bigint unsigned null, `name` varchar(255) not null, `category` varchar(255) not null, `event_date` date not null, `guest_count` int unsigned not null default '0', `total_budget` decimal(12, 2) not null default '0', `public_token` char(36) not null, `created_at` timestamp null, `updated_at` timestamp null) default character set utf8mb4 collate 'utf8mb4_unicode_ci' engine = InnoDB;

alter table `events` add constraint `events_user_id_foreign` foreign key (`user_id`) references `users` (`id`) on delete cascade;

alter table `events` add constraint `events_venue_id_foreign` foreign key (`venue_id`) references `venues` (`id`) on delete set null;

alter table `events` add unique `events_public_token_unique`(`public_token`);
