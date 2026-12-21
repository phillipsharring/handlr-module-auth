<?php

declare(strict_types=1);

namespace Handlr\Module\Auth\EmailVerification;

use Handlr\Handlers\HandlerInput;
use Handlr\Validation\Validator;
use InvalidArgumentException;

final class SendVerificationInput implements HandlerInput
{
    public readonly string $user_id;

    public function __construct(array $body = [], ?Validator $validator = null)
    {
        $id = $body['user_id'] ?? null;
        $this->user_id = is_string($id) && $id !== '' ? $id : throw new InvalidArgumentException('SendVerificationInput needs a user_id.');
    }
}
