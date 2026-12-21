<?php

declare(strict_types=1);

use Handlr\Database\Migrations\BaseMigration;

/**
 * `users`: created barebones if missing, then every column sign-in needs,
 * added only where missing. An app that already has the table (every app made
 * from the skeleton) gets nothing, or just the columns it never had.
 */
class Migration_20261220000000_AuthUsers extends BaseMigration
{
    public function up(): void
    {
        if (!$this->tableExists('users')) {
            $this->exec(<<<'SQL'
                CREATE TABLE `users` (
                    `id` BINARY(16) NOT NULL PRIMARY KEY,
                    `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
                    `updated_at` DATETIME DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP
                ) ENGINE=InnoDB
                DEFAULT CHARSET=utf8mb4
                COLLATE=utf8mb4_0900_ai_ci
            SQL);
        }

        $this->ensureColumn('users', 'name', "VARCHAR(255) NOT NULL DEFAULT ''");
        $this->ensureColumn('users', 'username', 'VARCHAR(30) DEFAULT NULL');
        if ($this->ensureColumn('users', 'email', "VARCHAR(255) NOT NULL DEFAULT ''")) {
            $this->ensureIndex('users', 'users_email_unique', 'email', unique: true);
        }
        $this->ensureColumn('users', 'password', "VARCHAR(255) NOT NULL DEFAULT ''");
        $this->ensureColumn('users', 'remember_token', 'VARCHAR(100) DEFAULT NULL');
        $this->ensureColumn('users', 'last_login_at', 'DATETIME DEFAULT NULL');
        $this->ensureColumn('users', 'email_verified_at', 'DATETIME DEFAULT NULL');
        $this->ensureColumn('users', 'blocked_at', 'DATETIME DEFAULT NULL');
        $this->ensureColumn('users', 'signup_ip', 'VARCHAR(45) DEFAULT NULL');

        // Remember-me looks a user up by token on every cookie sign-in.
        $this->ensureIndex('users', 'idx_users_remember_token', 'remember_token');
    }
}
