<?php

declare(strict_types=1);

namespace Handlr\Module\Auth\Rules;

use Handlr\Module\Auth\AuthConfig;
use Handlr\Module\Auth\Users\UsersTable;

/**
 * What makes a username acceptable: its characters, not reserved, not taken.
 * Signup and the profile both ask here, so they can't drift apart.
 */
final class Usernames
{
    /** Names that would read as the site speaking, or collide with its paths. */
    private const RESERVED = [
        'admin', 'administrator', 'api', 'billing', 'contact', 'dashboard', 'help',
        'info', 'login', 'logout', 'marketing', 'mod', 'moderator', 'null', 'pricing',
        'profile', 'root', 'search', 'settings', 'signup', 'staff', 'status',
        'support', 'sysadmin', 'system', 'test', 'undefined', 'user', 'users',
        'webmaster', 'www',
    ];

    public function __construct(
        private readonly AuthConfig $config,
        private readonly UsersTable $users,
    ) {}

    /** Why this username can't be used, or null. `$userId` is the account that would own it. */
    public function refusal(string $username, ?string $userId = null): ?string
    {
        if (preg_match('/^[a-zA-Z0-9_]+$/', $username) !== 1) {
            return 'Username may only contain letters, numbers, and underscores.';
        }
        if ($this->isReserved($username)) {
            return 'This username is not available.';
        }
        $owner = $this->users->findFirst([], ['username' => $username]);
        if ($owner !== null && $owner->id !== $userId) {
            return 'This username is already taken.';
        }

        return null;
    }

    public function isReserved(string $username): bool
    {
        if (!$this->config->check('reserved_usernames')) {
            return false;
        }
        $name = strtolower(trim($username));

        return in_array($name, self::RESERVED, true) || in_array($name, $this->config->extraReservedUsernames(), true);
    }
}
