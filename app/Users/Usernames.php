<?php

declare(strict_types=1);

namespace Handlr\Module\Auth\Users;

/**
 * Whether a username belongs to someone else. Its shape and the reserved
 * names are validation rules (`username`, `not_reserved`); this needs the row.
 */
final class Usernames
{
    public const TAKEN = 'This username is already taken.';

    public function __construct(private readonly UsersTable $users) {}

    /** Taken by anyone but `$userId` (the person changing their own). */
    public function isTaken(string $username, ?string $userId = null): bool
    {
        $owner = $this->users->findFirst([], ['username' => $username]);

        return $owner !== null && $owner->id !== $userId;
    }
}
