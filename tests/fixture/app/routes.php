<?php

declare(strict_types=1);

/**
 * The skeleton's pipe stacks and junctions, which the module's routes go into.
 *
 * @var Handlr\Core\Routes\Router $router
 */

use Handlr\Authentication\Pipes\LoadCurrentUserPipe;
use Handlr\Authentication\Pipes\RequireLoginPipe;
use Handlr\Csrf\CorsPipe;
use Handlr\Csrf\EnsureCsrfTokenPipe;
use Handlr\Csrf\VerifyCsrfTokenPipe;
use Handlr\Csrf\VerifyOriginPipe;
use Handlr\Module\Auth\CheckBlockedPipe;
use Handlr\Module\Auth\RememberMe\RememberMePipe;
use Handlr\Permissions\Pipes\RequirePermissionPipe;
use Handlr\Session\StartSessionPipe;

$router->group('/api', [CorsPipe::class, VerifyOriginPipe::class])
    ->junction('api.basic')
    ->through([StartSessionPipe::class])
        ->junction('api.public')
    ->end()
    ->through([
        StartSessionPipe::class,
        RememberMePipe::class,
        LoadCurrentUserPipe::class,
        CheckBlockedPipe::class,
        EnsureCsrfTokenPipe::class,
        VerifyCsrfTokenPipe::class,
    ])
        ->junction('api.session')
        ->through([RequireLoginPipe::class])
            ->junction('api.authed')
            ->group('/admin', [new RequirePermissionPipe('admin.access')])
                ->junction('api.admin')
            ->end()
        ->end()
    ->end()
->end();
