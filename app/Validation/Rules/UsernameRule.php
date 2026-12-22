<?php

declare(strict_types=1);

namespace Handlr\Module\Auth\Validation\Rules;

use Handlr\Validation\Rules\BaseRule;

/**
 * A username's shape: letters, numbers and underscores. Length is the
 * `string|min:3,max:30` before it.
 *
 * Rule name: `username`.
 */
final class UsernameRule extends BaseRule
{
    public const MESSAGE = 'Username may only contain letters, numbers, and underscores.';

    public function validate(mixed $value, array $ruleArgs, array $data = []): bool
    {
        if (!is_string($value) || preg_match('/^[a-zA-Z0-9_]+$/', trim($value)) !== 1) {
            $this->errorMessage = self::MESSAGE;
            return false;
        }

        return true;
    }

    public function sanitizer(): ?string
    {
        return 'string';
    }
}
