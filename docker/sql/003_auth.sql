-- Authentication: password hashes and test accounts (credentials are listed in README.md)
ALTER TABLE `users`
    ADD COLUMN `password_hash` VARCHAR(255) NOT NULL DEFAULT '';

UPDATE `users` SET `username` = 'admin', `password_hash` = '$2y$10$ws9raK4BxRvgnHQdkrmf6OZ1S/hii.0ohux7LDF1pusX5JpnF/WGi' WHERE `id` = 1;
UPDATE `users` SET `password_hash` = '$2y$10$p/3QeTxCV63s5JhCWGoOI.RsZf10Hi7lMjzkhDKyQzgbZwwyJHpmy' WHERE `id` = 2;
UPDATE `users` SET `password_hash` = '$2y$10$QXJek7w0DIPxbJefri5wa.E0g9BghieDAtHYTgWcRcVMZp549xhY6' WHERE `id` = 3;
