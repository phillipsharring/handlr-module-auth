<?php

declare(strict_types=1);

namespace Handlr\Module\Auth\Profile;

use Handlr\Handlers\HandlerInput;
use Handlr\Validation\Validator;

/** Whose address moves, and to what. Built by callers from input they already validated. */
final class ChangeEmailInput implements HandlerInput
{
    public readonly string $user_id;
    public readonly string $email;

    public function __construct(array $body = [], ?Validator $validator = null)
    {
        $this->user_id = (string) ($body['user_id'] ?? '');
        $this->email = strtolower(trim((string) ($body['email'] ?? '')));
    }
}
