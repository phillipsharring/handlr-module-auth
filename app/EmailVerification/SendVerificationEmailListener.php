<?php

declare(strict_types=1);

namespace Handlr\Module\Auth\EmailVerification;

use Handlr\Handlers\Handler;
use Handlr\Handlers\HandlerInput;
use Handlr\Handlers\HandlerResult;
use Handlr\Module\Auth\AuthConfig;
use Handlr\Module\Auth\Events\EmailChangedEvent;
use Handlr\Module\Auth\Events\UserSignedUpEvent;
use Handlr\Module\Auth\Users\UsersTable;

/**
 * On `user.email_changed`, always: only someone signed in can change an
 * address, and the change already un-verified it. On `user.signed_up`, only
 * when `auth.signup.send_verification` is on: signup is the one form a
 * stranger can fill in with somebody else's address.
 */
class SendVerificationEmailListener implements Handler
{
    public function __construct(
        private readonly UsersTable $users,
        private readonly VerificationMailer $verification,
        private readonly AuthConfig $config,
    ) {}

    public function handle(UserSignedUpEvent|EmailChangedEvent|HandlerInput $input): ?HandlerResult
    {
        if ($input instanceof UserSignedUpEvent && !$this->config->sendVerificationOnSignup()) {
            return null;
        }

        $user = $this->users->findById($input->user_id);
        if ($user !== null) {
            $this->verification->send($user);
        }

        return null;
    }
}
