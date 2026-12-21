<?php

declare(strict_types=1);

namespace Handlr\Module\Auth;

/**
 * Hashing and checking passwords, in one place so every path uses the same
 * algorithm and cost.
 */
final class Passwords
{
    private const OPTIONS = ['cost' => 12];

    public function hash(string $password): string
    {
        return password_hash($password, PASSWORD_BCRYPT, self::OPTIONS);
    }

    public function verify(string $password, string $hash): bool
    {
        return password_verify($password, $hash);
    }
}
