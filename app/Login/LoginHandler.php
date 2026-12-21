<?php

declare(strict_types=1);

namespace Handlr\Module\Auth\Login;

use Handlr\Core\EventManager;
use Handlr\Handlers\Handler;
use Handlr\Handlers\HandlerInput;
use Handlr\Handlers\HandlerResult;
use Handlr\Module\Auth\Events\UserLoggedInEvent;
use Handlr\Module\Auth\Passwords;
use Handlr\Module\Auth\RememberMe\RememberTokens;
use Handlr\Module\Auth\Users\UsersTable;

/**
 * Checks the credentials and, for remember-me, issues a token. Starting the
 * session and setting the cookie are HTTP, so PostLoginAttempt does them.
 *
 * ok() data: the user. ok() meta: `remember_token`, the raw token, when one
 * was issued.
 */
class LoginHandler implements Handler
{
    private const FAILED = 'Invalid email or password.';

    public function __construct(
        private readonly UsersTable $users,
        private readonly Passwords $passwords,
        private readonly RememberTokens $rememberTokens,
        private readonly EventManager $events,
        private readonly HandlerResult $result,
    ) {}

    public function handle(LoginInput|HandlerInput $input): ?HandlerResult
    {
        $user = $this->users->findByEmail($input->email);

        // Check a password either way, so an unknown address takes as long to
        // refuse as a wrong password, and the timing doesn't say which it was.
        $hash = $user?->password ?? '$2y$12$D/3U5K/3P2aTRgFbN8r8ZOrcsEagPj7KuQTpAalNdtec/jXnSYMOu';
        $passwordOk = $this->passwords->verify($input->password, $hash);
        if ($user === null || !$passwordOk) {
            return $this->result->fail([self::FAILED]);
        }

        if ($user->isBlocked()) {
            return $this->result->fail(['This account has been blocked.']);
        }

        $meta = [];
        if ($input->remember_me) {
            $meta['remember_token'] = $this->rememberTokens->issue($user);
        }

        $this->events->dispatch(UserLoggedInEvent::NAME, new UserLoggedInEvent([
            'user_id' => $user->id,
            'context' => $input->context,
        ]));

        return $this->result->ok($user, $meta);
    }
}
