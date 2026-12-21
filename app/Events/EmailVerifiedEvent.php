<?php

declare(strict_types=1);

namespace Handlr\Module\Auth\Events;

/**
 * `user.email_verified`. Somebody proved they read mail at their address: after signup, and again after every address change. This, not user.email_changed, is when an address is safe to use elsewhere (a payment provider's customer record, say).
 */
final class EmailVerifiedEvent extends UserEvent
{
    public const NAME = 'user.email_verified';
}
