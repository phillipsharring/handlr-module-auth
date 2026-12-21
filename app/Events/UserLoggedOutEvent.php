<?php

declare(strict_types=1);

namespace Handlr\Module\Auth\Events;

/**
 * `user.logged_out`. Somebody signed out.
 */
final class UserLoggedOutEvent extends UserEvent
{
    public const NAME = 'user.logged_out';
}
