<?php

declare(strict_types=1);

namespace Handlr\Module\Auth\Logout;

use Handlr\Handlers\HandlerInput;
use Handlr\Validation\Validator;

final class LogoutInput implements HandlerInput
{
    /** Who is logging out. Null when nobody was logged in. */
    public readonly ?string $user_id;

    public function __construct(array $body = [], ?Validator $validator = null)
    {
        $id = $body['user_id'] ?? null;
        $this->user_id = is_string($id) && $id !== '' ? $id : null;
    }
}
