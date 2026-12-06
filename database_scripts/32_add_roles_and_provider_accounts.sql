-- Empresa: Bigbitbyte
-- Autor: Carlos González Laines
-- Fecha de creación: 03/diciembre/2026
-- Propósito: Agrega tipo de cuenta a los usuarios y vincula proveedores con su cuenta. (migración 2026_12_03_000001_add_roles_and_provider_accounts)

USE bigbitbyte_db;

alter table `users` add `role` varchar(255) not null default 'organizer';

alter table `users` add `is_active` tinyint(1) not null default '1';

alter table `users` add index `users_role_index`(`role`);

alter table `providers` add `user_id` bigint unsigned null;

alter table `providers` add constraint `providers_user_id_foreign` foreign key (`user_id`) references `users` (`id`) on delete set null;

alter table `providers` add `is_active` tinyint(1) not null default '1';

alter table `providers` add unique `providers_user_id_unique`(`user_id`);
