<?php

declare(strict_types=1);

use Handlr\Database\Migrations\BaseMigration;

/** Mail the app sent, for MailThrottle. An app can log its own kinds here too. */
class Migration_20261220000600_AuthMailSends extends BaseMigration
{
    public function up(): void
    {
        $this->exec(<<<'SQL'
            CREATE TABLE IF NOT EXISTS `mail_sends` (
                `id` BINARY(16) NOT NULL PRIMARY KEY,
                `user_id` BINARY(16) DEFAULT NULL,
                `kind` VARCHAR(40) NOT NULL,
                `recipient` VARCHAR(255) NOT NULL,
                `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
                INDEX `idx_user_kind_created` (`user_id`, `kind`, `created_at`),
                INDEX `idx_recipient_kind_created` (`recipient`, `kind`, `created_at`),
                CONSTRAINT `fk_mail_sends_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
            ) ENGINE=InnoDB
            DEFAULT CHARSET=utf8mb4
            COLLATE=utf8mb4_0900_ai_ci
        SQL);
    }
}
