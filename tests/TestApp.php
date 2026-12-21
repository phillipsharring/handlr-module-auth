<?php

declare(strict_types=1);

namespace Tests;

use Handlr\Config\ConfigLoader;
use Handlr\Core\Application;
use Handlr\Core\Container\Container;
use Handlr\Core\EventManager;
use Handlr\Core\ServiceProviderRegistry;
use Handlr\Database\ChangeRecorder;
use Handlr\Database\Db;
use Handlr\Database\DbInterface;
use Handlr\Database\NullRecorder;
use Psr\Log\LoggerInterface;

/**
 * Builds the fixture app the way an app's bootstrap.php does. A new one each
 * call, so no test sees another's container.
 */
final class TestApp
{
    public function __construct(private readonly MemoryLogger $logger = new MemoryLogger()) {}

    public function build(): Application
    {
        $container = new Container();
        $container->singleton(EventManager::class);
        $container->singleton(LoggerInterface::class, $this->logger);
        $container->bind(DbInterface::class, Db::class);
        $container->bind(ChangeRecorder::class, NullRecorder::class);

        $config = (new ConfigLoader())->load(HANDLR_APP_ROOT . '/app/config.php', $container);
        $container->singleton(DbInterface::class, $container->get(DbInterface::class));

        $registry = new ServiceProviderRegistry($container);
        $registry->addMany($config->get('app.providers', []));
        $registry->applyConfigDefaults($config);
        $registry->registerAll();
        $registry->applyEvents($container->get(EventManager::class));
        $container->singleton(ServiceProviderRegistry::class, $registry);

        return new Application($container, $config, $registry, HANDLR_APP_ROOT);
    }
}
