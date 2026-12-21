<?php

declare(strict_types=1);

namespace Handlr\Module\Auth\Events;

/**
 * `user.logged_in`. Somebody signed in with a password. Not fired for a remember-me cookie or for signup.
 */
final class UserLoggedInEvent extends UserEvent
{
    public const NAME = 'user.logged_in';
}
