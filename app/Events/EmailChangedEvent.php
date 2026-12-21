<?php

declare(strict_types=1);

namespace Handlr\Module\Auth\Events;

/**
 * `user.email_changed`. An account's address changed. The new address is unverified at this point; see EmailVerifiedEvent.
 */
final class EmailChangedEvent extends UserEvent
{
    public const NAME = 'user.email_changed';
}
