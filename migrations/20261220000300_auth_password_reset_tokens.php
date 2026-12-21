<?php

declare(strict_types=1);

use Handlr\Database\Migrations\BaseMigration;

class Migration_20261220000300_AuthPasswordResetTokens extends BaseMigration
{
    public function up(): void
    {
        $this->exec(<<<'SQL'
            CREATE TABLE IF NOT EXISTS `password_reset_tokens` (
                `id` BINARY(16) NOT NULL PRIMARY KEY,
                `user_id` BINARY(16) NOT NULL,
                `token` VARCHAR(64) NOT NULL,
                `expires_at` DATETIME NOT NULL,
                `used_at` DATETIME DEFAULT NULL,
                `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
                CONSTRAINT `fk_password_reset_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
            ) ENGINE=InnoDB
            DEFAULT CHARSET=utf8mb4
            COLLATE=utf8mb4_0900_ai_ci
        SQL);

        $this->ensureIndex('password_reset_tokens', 'idx_password_reset_token', 'token');
    }
}
