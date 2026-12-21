<?php

declare(strict_types=1);

use Handlr\Database\Db;
use Handlr\Database\DbInterface;
use Handlr\Database\Migrations\MigrationRunner;
use Tests\TestApp;

/**
 * The module's migrations meeting the schemas apps already have: they add
 * what's missing, change nothing that's there, and a second run does nothing.
 *
 * Each test gets its own database (DDL can't be rolled back), named for this
 * file so it can't touch the suite's main test database.
 */

const ADOPTION_DB = 'handlr_module_auth_adoption_test';

function adoptionDb(): Db
{
    $server = getenv('HANDLR_TEST_DB_DSN');
    $pdo = new PDO($server, $_ENV['DB_USER'], $_ENV['DB_PASSWORD'], [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
    $pdo->exec('DROP DATABASE IF EXISTS `' . ADOPTION_DB . '`');
    $pdo->exec('CREATE DATABASE `' . ADOPTION_DB . '` CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci');

    $suiteDsn = $_ENV['DB_DSN'];
    $_ENV['DB_DSN'] = str_replace('dbname=handlr_module_auth_test', 'dbname=' . ADOPTION_DB, $suiteDsn);
    try {
        return (new TestApp())->build()->container->get(DbInterface::class);
    } finally {
        $_ENV['DB_DSN'] = $suiteDsn;
    }
}

function migrateModule(Db $db): void
{
    ob_start();
    try {
        (new MigrationRunner($db, [dirname(__DIR__, 2) . '/migrations']))->migrate();
    } finally {
        ob_end_clean();
    }
}

/** @return array<string, string> column => full type, e.g. `varchar(30)` */
function columnsOf(Db $db, string $table): array
{
    $rows = $db->execute(
        'SELECT `COLUMN_NAME`, `COLUMN_TYPE` FROM `INFORMATION_SCHEMA`.`COLUMNS` WHERE `TABLE_SCHEMA` = DATABASE() AND `TABLE_NAME` = ?',
        [$table]
    )->fetchAll(PDO::FETCH_KEY_PAIR);
    ksort($rows);

    return $rows;
}

function tablesOf(Db $db): array
{
    $tables = $db->execute('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN);
    sort($tables);

    return $tables;
}

afterAll(function () {
    $pdo = new PDO(getenv('HANDLR_TEST_DB_DSN'), $_ENV['DB_USER'], $_ENV['DB_PASSWORD']);
    $pdo->exec('DROP DATABASE IF EXISTS `' . ADOPTION_DB . '`');
});

it('builds everything in an empty database', function () {
    $db = adoptionDb();

    migrateModule($db);

    expect(tablesOf($db))->toBe([
        'email_verification_tokens', 'login_failures', 'mail_sends', 'migrations', 'password_reset_tokens',
        'permission_role', 'permissions', 'role_user', 'roles', 'sessions', 'users',
    ]);
    expect(array_keys(columnsOf($db, 'users')))->toContain('email', 'password', 'remember_token', 'blocked_at', 'signup_ip');
});

it('completes a barebones users table, the one the skeleton will ship', function () {
    $db = adoptionDb();
    $db->execute('CREATE TABLE `users` (`id` BINARY(16) NOT NULL PRIMARY KEY, `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP, `updated_at` DATETIME DEFAULT NULL)');

    migrateModule($db);

    expect(columnsOf($db, 'users'))->toMatchArray(['email' => 'varchar(255)', 'username' => 'varchar(30)', 'blocked_at' => 'datetime']);
    $db->execute("INSERT INTO `users` (`id`, `email`) VALUES (UUID_TO_BIN(UUID()), 'a@example.test')");
    expect(fn() => $db->execute("INSERT INTO `users` (`id`, `email`) VALUES (UUID_TO_BIN(UUID()), 'a@example.test')"))->toThrow('Duplicate entry');
});

it('adds only what an app made from the 0.23 skeleton is missing, and keeps its rows', function () {
    $db = adoptionDb();
    // The skeleton's own tables, as every app but binder-quest has them.
    $db->execute(<<<'SQL'
        CREATE TABLE `users` (
            `id` BINARY(16) NOT NULL PRIMARY KEY,
            `name` VARCHAR(255) NOT NULL,
            `username` VARCHAR(30) NOT NULL DEFAULT '',
            `email` VARCHAR(255) UNIQUE NOT NULL,
            `password` VARCHAR(64) NOT NULL,
            `remember_token` VARCHAR(100) NULL,
            `last_login_at` DATETIME DEFAULT NULL,
            `email_verified_at` DATETIME DEFAULT NULL,
            `blocked_at` DATETIME DEFAULT NULL,
            `plan_id` INT UNSIGNED DEFAULT 1,
            `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
            `updated_at` DATETIME DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP
        ) ENGINE=InnoDB
    SQL);
    $db->execute(<<<'SQL'
        CREATE TABLE `email_verification_tokens` (
            `id` BINARY(16) NOT NULL PRIMARY KEY,
            `user_id` BINARY(16) NOT NULL,
            `token` VARCHAR(64) NOT NULL,
            `expires_at` DATETIME NOT NULL,
            `used_at` DATETIME DEFAULT NULL,
            `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
            CONSTRAINT `fk_email_verification_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
        ) ENGINE=InnoDB
    SQL);
    $db->execute("INSERT INTO `users` (`id`, `name`, `email`, `password`, `plan_id`) VALUES (UUID_TO_BIN(UUID()), 'Ada', 'ada@example.test', 'hash', 3)");
    $before = columnsOf($db, 'users');

    migrateModule($db);

    $after = columnsOf($db, 'users');
    expect(array_diff_key($after, $before))->toBe(['signup_ip' => 'varchar(45)']);
    expect(array_intersect_key($after, $before))->toBe($before); // nothing that was there changed
    expect(array_keys(columnsOf($db, 'email_verification_tokens')))->toContain('revoked_at');
    expect(tablesOf($db))->toContain('login_failures', 'mail_sends', 'roles', 'sessions');
    expect($db->execute('SELECT `name`, `plan_id` FROM `users`')->fetch())->toBe(['name' => 'Ada', 'plan_id' => 3]);
});

it('does nothing the second time', function () {
    $db = adoptionDb();
    migrateModule($db);
    $columns = columnsOf($db, 'users');

    // A second app run, or the runner forgetting it ran them: still a no-op.
    $db->execute('DELETE FROM `migrations`');
    migrateModule($db);

    expect(columnsOf($db, 'users'))->toBe($columns);
});
