<?php

declare(strict_types=1);

namespace Handlr\Module\Auth\Logout;

use Handlr\Core\EventManager;
use Handlr\Handlers\Handler;
use Handlr\Handlers\HandlerInput;
use Handlr\Handlers\HandlerResult;
use Handlr\Module\Auth\Events\UserLoggedOutEvent;
use Handlr\Module\Auth\RememberMe\RememberTokens;

/**
 * Forgets the user's remember-me token, so no cookie signs them back in.
 * Clearing the cookie and ending the session are HTTP, so GetLogout does them.
 */
class LogoutHandler implements Handler
{
    public function __construct(
        private readonly RememberTokens $rememberTokens,
        private readonly EventManager $events,
        private readonly HandlerResult $result,
    ) {}

    public function handle(LogoutInput|HandlerInput $input): HandlerResult
    {
        if ($input->user_id !== null) {
            $this->rememberTokens->forget($input->user_id);
            $this->events->dispatch(UserLoggedOutEvent::NAME, new UserLoggedOutEvent(['user_id' => $input->user_id]));
        }

        return $this->result->ok();
    }
}
