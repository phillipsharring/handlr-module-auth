<?php

declare(strict_types=1);

use Handlr\Database\Migrations\BaseMigration;

/** Failed sign-ins, for LoginThrottle. Rows older than a day are deleted as new ones arrive. */
class Migration_20261220000500_AuthLoginFailures extends BaseMigration
{
    public function up(): void
    {
        $this->exec(<<<'SQL'
            CREATE TABLE IF NOT EXISTS `login_failures` (
                `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
                `email` VARCHAR(255) NOT NULL,
                `ip` VARCHAR(45) DEFAULT NULL,
                `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
                INDEX `idx_email_created` (`email`, `created_at`),
                INDEX `idx_ip_created` (`ip`, `created_at`),
                INDEX `idx_created` (`created_at`)
            ) ENGINE=InnoDB
            DEFAULT CHARSET=utf8mb4
            COLLATE=utf8mb4_0900_ai_ci
        SQL);
    }
}
