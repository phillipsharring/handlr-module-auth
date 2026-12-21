<?php

declare(strict_types=1);

namespace Handlr\Module\Auth\Events;

/**
 * `user.signed_up`. A new account exists. Signed up means signed in, so user.logged_in doesn't fire too.
 */
final class UserSignedUpEvent extends UserEvent
{
    public const NAME = 'user.signed_up';
}
