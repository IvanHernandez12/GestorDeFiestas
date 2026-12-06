-- Empresa: Bigbitbyte
-- Autor: Ivan Hernandez Hinojosa
-- Fecha de creación: 13/noviembre/2026
-- Propósito: Relaciona los proveedores incluidos en cada paquete. (migración 2026_11_13_213610_create_package_provider_table)

USE bigbitbyte_db;

create table `package_provider` (`id` bigint unsigned not null auto_increment primary key, `package_id` bigint unsigned not null, `provider_id` bigint unsigned not null, `created_at` timestamp null, `updated_at` timestamp null) default character set utf8mb4 collate 'utf8mb4_unicode_ci' engine = InnoDB;

alter table `package_provider` add constraint `package_provider_package_id_foreign` foreign key (`package_id`) references `packages` (`id`) on delete cascade;

alter table `package_provider` add constraint `package_provider_provider_id_foreign` foreign key (`provider_id`) references `providers` (`id`) on delete cascade;

alter table `package_provider` add unique `package_provider_package_id_provider_id_unique`(`package_id`, `provider_id`);
