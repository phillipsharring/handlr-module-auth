<?php

declare(strict_types=1);

namespace Handlr\Module\Auth\Events;

/**
 * `user.name_changed`. An account's display name changed.
 */
final class NameChangedEvent extends UserEvent
{
    public const NAME = 'user.name_changed';
}
