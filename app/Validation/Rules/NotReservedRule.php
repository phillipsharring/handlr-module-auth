<?php

declare(strict_types=1);

namespace Handlr\Module\Auth\Validation\Rules;

use Handlr\Module\Auth\AuthConfig;
use Handlr\Validation\Rules\BaseRule;

/**
 * Usernames nobody may take: the module's list, plus `auth.reserved_usernames`.
 * Compared without case. Switched off by `auth.checks.reserved_usernames` => false.
 *
 * Rule name: `not_reserved`.
 */
final class NotReservedRule extends BaseRule
{
    public const MESSAGE = 'This username is not available.';

    private const RESERVED = [
        'admin', 'administrator', 'api', 'billing', 'contact', 'dashboard', 'help',
        'info', 'login', 'logout', 'marketing', 'mod', 'moderator', 'null', 'pricing',
        'profile', 'root', 'search', 'settings', 'signup', 'staff', 'status',
        'support', 'sysadmin', 'system', 'test', 'undefined', 'user', 'users',
        'webmaster', 'www',
    ];

    public function __construct(private readonly AuthConfig $config) {}

    public function validate(mixed $value, array $ruleArgs, array $data = []): bool
    {
        if (!$this->config->check('reserved_usernames') || !is_string($value)) {
            return true;
        }
        $name = strtolower(trim($value));
        if (in_array($name, self::RESERVED, true) || in_array($name, $this->config->extraReservedUsernames(), true)) {
            $this->errorMessage = self::MESSAGE;
            return false;
        }

        return true;
    }
}
