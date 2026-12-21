<?php

declare(strict_types=1);

namespace Handlr\Module\Auth\Rules;

use Handlr\Preconditions\Violation;

/**
 * Gmail addresses padded out with dots, like a.b.c.d@gmail.com.
 *
 * Gmail ignores dots in the local part, so every dotted spelling delivers to
 * the same inbox. Bots use that to submit one victim's address to signup forms
 * over and over, each spelling looking new, and each one sends a verification
 * email from the app's mail account.
 *
 * Three or more dots is refused. Two still pass, because first.middle.last is
 * how real people write their address. Anything after a `+` is ignored, since
 * Gmail ignores it too and a tag is a legitimate thing to use. Switched by
 * `auth.checks.dot_padded_gmail`.
 */
final class DotPaddedGmail implements EmailRule
{
    public const MESSAGE = 'Gmail ignores dots in addresses, so please enter yours without them.';

    private const DOMAINS = ['gmail.com', 'googlemail.com'];
    private const MAX_DOTS = 2;

    public function check(string $email): ?Violation
    {
        $at = strrpos($email, '@');
        if ($at === false) {
            return null;
        }
        $domain = strtolower(trim(substr($email, $at + 1)));
        if (!in_array($domain, self::DOMAINS, true)) {
            return null;
        }
        $local = explode('+', substr($email, 0, $at), 2)[0];

        return substr_count($local, '.') > self::MAX_DOTS ? new Violation(self::MESSAGE, 'dot_padded_gmail') : null;
    }
}
