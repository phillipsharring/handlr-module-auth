<?php

declare(strict_types=1);

use Handlr\Database\Migrations\BaseMigration;

class Migration_20261220000400_AuthEmailVerificationTokens extends BaseMigration
{
    public function up(): void
    {
        $this->exec(<<<'SQL'
            CREATE TABLE IF NOT EXISTS `email_verification_tokens` (
                `id` BINARY(16) NOT NULL PRIMARY KEY,
                `user_id` BINARY(16) NOT NULL,
                `token` VARCHAR(64) NOT NULL,
                `expires_at` DATETIME NOT NULL,
                `used_at` DATETIME DEFAULT NULL,
                `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
                CONSTRAINT `fk_email_verification_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
            ) ENGINE=InnoDB
            DEFAULT CHARSET=utf8mb4
            COLLATE=utf8mb4_0900_ai_ci
        SQL);

        // A link mailed to an address the account has since moved off.
        $this->ensureColumn('email_verification_tokens', 'revoked_at', 'DATETIME DEFAULT NULL AFTER `used_at`');
        $this->ensureIndex('email_verification_tokens', 'idx_email_verification_token', 'token');
        $this->ensureIndex('email_verification_tokens', 'idx_user_id_created_at', ['user_id', 'created_at']);
    }
}
