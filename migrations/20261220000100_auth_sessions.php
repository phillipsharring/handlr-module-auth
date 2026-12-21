<?php

declare(strict_types=1);

use Handlr\Database\Migrations\BaseMigration;

/** `sessions`, for the framework's DatabaseSessionDriver. */
class Migration_20261220000100_AuthSessions extends BaseMigration
{
    public function up(): void
    {
        $this->exec(<<<'SQL'
            CREATE TABLE IF NOT EXISTS `sessions` (
                `id` VARCHAR(32) NOT NULL PRIMARY KEY,
                `data` TEXT,
                `access` INT UNSIGNED DEFAULT NULL
            ) ENGINE=InnoDB
            DEFAULT CHARSET=utf8mb4
            COLLATE=utf8mb4_0900_ai_ci
        SQL);
    }
}
