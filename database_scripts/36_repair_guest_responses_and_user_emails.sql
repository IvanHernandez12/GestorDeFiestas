-- Empresa: Bigbitbyte
-- Autor: Carlos González Laines
-- Fecha de creación: 05/diciembre/2026
-- Propósito: Recupera las respuestas enviadas por QR personal y guarda los correos de las cuentas en minúsculas. (migración 2026_12_05_000004_repair_guest_responses_and_user_emails)

USE bigbitbyte_db;

update `guests` set `invitation_status` = `status` where `status` <> `invitation_status`;

-- El índice único de `users.email` no distingue mayúsculas en MySQL, por lo que no puede haber duplicados.
update `users` set `email` = lower(trim(`email`));
