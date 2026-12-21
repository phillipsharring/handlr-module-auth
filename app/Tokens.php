<?php

declare(strict_types=1);

namespace Handlr\Module\Auth;

/**
 * The secrets the module hands out: remember-me, password-reset and
 * email-verification tokens.
 *
 * Only a token's SHA-256 is ever stored, so a copy of the database (a backup,
 * a leaked dump) holds nothing that works as a login or a link. A plain hash
 * is enough: a token is 32 random bytes, so there is nothing to brute-force.
 */
final class Tokens
{
    public function make(): string
    {
        return bin2hex(random_bytes(32));
    }

    public function hash(string $token): string
    {
        return hash('sha256', $token);
    }
}
