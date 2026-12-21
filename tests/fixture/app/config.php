<?php

declare(strict_types=1);

/**
 * The app the module's tests run in: the module's provider, a test database
 * (set by tests/bootstrap.php), mail to the log.
 */
return [
    'app' => [
        'env' => 'testing',
        'name' => 'Auth Test App',
        'url' => 'http://app.test',
        'trusted_proxy_hops' => 0,
        'providers' => [
            Handlr\Module\Auth\AuthServiceProvider::class,
        ],
    ],
    'database' => [
        'dsn' => $_ENV['DB_DSN'] ?? '',
        'user' => $_ENV['DB_USER'] ?? '',
        'password' => $_ENV['DB_PASSWORD'] ?? '',
        'options' => [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ],
    ],
    'mail' => [
        'transport' => 'log',
        'from_address' => 'app@app.test',
        'from_name' => 'Auth Test App',
    ],
];
