<?php

declare(strict_types=1);

/**
 * Runs once before the suite: a fixture app in tests/fixture, pointed at a
 * test database that's rebuilt from the module's migrations on every run
 * (which doubles as a check that they apply from zero).
 *
 * The server comes from HANDLR_TEST_DB_DSN / _USER / _PASSWORD, the same
 * variables the framework's MySQL tests use (`make test-module-auth` sets
 * them). Without them the database tests can't run, so the suite stops.
 */

require_once __DIR__ . '/../vendor/autoload.php';

use Handlr\Database\DbInterface;
use Handlr\Database\Migrations\MigrationRunner;
use Tests\TestApp;

define('HANDLR_APP_ROOT', __DIR__ . '/fixture');

$server = getenv('HANDLR_TEST_DB_DSN') ?: '';
if ($server === '') {
    fwrite(STDERR, "tests: set HANDLR_TEST_DB_DSN (a MySQL server, no dbname), _USER and _PASSWORD.\n");
    exit(1);
}

$database = 'handlr_module_auth_test';
$_ENV['DB_DSN'] = rtrim($server, ';') . ";dbname={$database};charset=utf8mb4";
$_ENV['DB_USER'] = getenv('HANDLR_TEST_DB_USER') ?: 'root';
$_ENV['DB_PASSWORD'] = getenv('HANDLR_TEST_DB_PASSWORD') ?: '';
$_ENV['APP_ENV'] = 'testing';

$pdo = new PDO($server, $_ENV['DB_USER'], $_ENV['DB_PASSWORD'], [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
$pdo->exec("DROP DATABASE IF EXISTS `{$database}`");
$pdo->exec("CREATE DATABASE `{$database}` CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci");
$pdo = null;

$app = (new TestApp())->build();

ob_start();
try {
    (new MigrationRunner($app->container->get(DbInterface::class), [...$app->registry->migrationPaths(), HANDLR_APP_ROOT . '/migrations']))->migrate();
    ob_end_clean();
} catch (Throwable $e) {
    fwrite(STDERR, (string) ob_get_clean());
    throw $e;
}
