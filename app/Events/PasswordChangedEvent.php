<?php

declare(strict_types=1);

namespace Handlr\Module\Auth\Events;

/**
 * `user.password_changed`. An account's password changed, from the profile or through a reset link. Remember-me is already off on every device.
 */
final class PasswordChangedEvent extends UserEvent
{
    public const NAME = 'user.password_changed';
}
