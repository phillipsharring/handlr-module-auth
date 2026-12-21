<?php

declare(strict_types=1);

namespace Handlr\Module\Auth\Events;

use Handlr\Handlers\HandlerInput;
use Handlr\Validation\Validator;
use InvalidArgumentException;

/**
 * Something happened to one account. Carries the user id and nothing else
 * about the user: listeners read the row, so none acts on a stale copy.
 *
 * `context` is what the pipe passed along from the request for listeners
 * (the cookies named in `auth.event_cookies`, say). Empty unless an app
 * asks for something.
 */
abstract class UserEvent implements HandlerInput
{
    public readonly string $user_id;

    /** @var array<string, string> */
    public readonly array $context;

    public function __construct(array $body = [], ?Validator $validator = null)
    {
        $id = $body['user_id'] ?? null;
        if (!is_string($id) || $id === '') {
            throw new InvalidArgumentException(static::class . ' needs a user_id.');
        }
        $this->user_id = $id;
        $this->context = is_array($body['context'] ?? null) ? $body['context'] : [];
    }
}
