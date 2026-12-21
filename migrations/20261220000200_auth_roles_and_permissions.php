<?php

declare(strict_types=1);

use Handlr\Database\Migrations\BaseMigration;

/** `roles`, `permissions` and the two tables joining them to users and each other. */
class Migration_20261220000200_AuthRolesAndPermissions extends BaseMigration
{
    public function up(): void
    {
        foreach (['roles', 'permissions'] as $table) {
            $this->exec(<<<SQL
                CREATE TABLE IF NOT EXISTS `{$table}` (
                    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
                    `name` VARCHAR(255) NOT NULL UNIQUE,
                    `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
                    `updated_at` DATETIME DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP
                ) ENGINE=InnoDB
                DEFAULT CHARSET=utf8mb4
                COLLATE=utf8mb4_0900_ai_ci
            SQL);
        }

        $this->exec(<<<'SQL'
            CREATE TABLE IF NOT EXISTS `role_user` (
                `role_id` INT UNSIGNED NOT NULL,
                `user_id` BINARY(16) NOT NULL,
                `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (`role_id`, `user_id`),
                CONSTRAINT `fk_role_user_role_id` FOREIGN KEY (`role_id`) REFERENCES `roles` (`id`) ON DELETE CASCADE,
                CONSTRAINT `fk_role_user_user_id` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
            ) ENGINE=InnoDB
            DEFAULT CHARSET=utf8mb4
            COLLATE=utf8mb4_0900_ai_ci
        SQL);

        $this->exec(<<<'SQL'
            CREATE TABLE IF NOT EXISTS `permission_role` (
                `permission_id` INT UNSIGNED NOT NULL,
                `role_id` INT UNSIGNED NOT NULL,
                `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (`permission_id`, `role_id`),
                CONSTRAINT `fk_permission_role_permission_id` FOREIGN KEY (`permission_id`) REFERENCES `permissions` (`id`) ON DELETE CASCADE,
                CONSTRAINT `fk_permission_role_role_id` FOREIGN KEY (`role_id`) REFERENCES `roles` (`id`) ON DELETE CASCADE
            ) ENGINE=InnoDB
            DEFAULT CHARSET=utf8mb4
            COLLATE=utf8mb4_0900_ai_ci
        SQL);
    }
}
