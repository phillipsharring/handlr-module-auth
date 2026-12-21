<?php

declare(strict_types=1);

namespace Handlr\Module\Auth\Rules;

use Handlr\Preconditions\Violation;

/**
 * A check on an email address someone wants on an account, at signup and when
 * they change it. Null when the address is fine.
 *
 * The module's own (DisposableEmailDomains, DotPaddedGmail) are switched by
 * `auth.checks`. An app adds its own by binding EmailRules with a longer list.
 */
interface EmailRule
{
    public function check(string $email): ?Violation;
}
