-- Empresa: Bigbitbyte
-- Autor: Carlos González Laines
-- Fecha de creación: 02/diciembre/2026
-- Propósito: Crea el registro de asistencia, compras de plan, fotografías y bitácora. (migración 2026_12_02_000003_create_event_history_tables)

USE bigbitbyte_db;

alter table `guests` add `attended_at` timestamp null;

create table `plan_purchases` (`id` bigint unsigned not null auto_increment primary key, `event_id` bigint unsigned not null, `user_id` bigint unsigned not null, `from_plan_id` bigint unsigned null, `to_plan_id` bigint unsigned null, `amount` decimal(10, 2) not null, `status` varchar(20) not null, `reference` char(36) not null, `paid_at` timestamp null, `created_at` timestamp null, `updated_at` timestamp null) default character set utf8mb4 collate 'utf8mb4_unicode_ci' engine = InnoDB;

alter table `plan_purchases` add constraint `plan_purchases_event_id_foreign` foreign key (`event_id`) references `events` (`id`) on delete cascade;

alter table `plan_purchases` add constraint `plan_purchases_user_id_foreign` foreign key (`user_id`) references `users` (`id`) on delete cascade;

alter table `plan_purchases` add constraint `plan_purchases_from_plan_id_foreign` foreign key (`from_plan_id`) references `plans` (`id`) on delete set null;

alter table `plan_purchases` add constraint `plan_purchases_to_plan_id_foreign` foreign key (`to_plan_id`) references `plans` (`id`) on delete set null;

alter table `plan_purchases` add unique `plan_purchases_reference_unique`(`reference`);

create table `event_photos` (`id` bigint unsigned not null auto_increment primary key, `event_id` bigint unsigned not null, `guest_id` bigint unsigned null, `path` varchar(255) not null, `original_name` varchar(255) not null, `size` int unsigned not null, `created_at` timestamp null, `updated_at` timestamp null) default character set utf8mb4 collate 'utf8mb4_unicode_ci' engine = InnoDB;

alter table `event_photos` add constraint `event_photos_event_id_foreign` foreign key (`event_id`) references `events` (`id`) on delete cascade;

alter table `event_photos` add constraint `event_photos_guest_id_foreign` foreign key (`guest_id`) references `guests` (`id`) on delete set null;

create table `event_activities` (`id` bigint unsigned not null auto_increment primary key, `event_id` bigint unsigned not null, `user_id` bigint unsigned null, `action` varchar(50) not null, `description` varchar(500) not null, `created_at` timestamp null, `updated_at` timestamp null) default character set utf8mb4 collate 'utf8mb4_unicode_ci' engine = InnoDB;

alter table `event_activities` add constraint `event_activities_event_id_foreign` foreign key (`event_id`) references `events` (`id`) on delete cascade;

alter table `event_activities` add constraint `event_activities_user_id_foreign` foreign key (`user_id`) references `users` (`id`) on delete set null;
