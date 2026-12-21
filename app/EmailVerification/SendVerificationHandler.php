<?php

declare(strict_types=1);

namespace Handlr\Module\Auth\EmailVerification;

use Handlr\Handlers\Handler;
use Handlr\Handlers\HandlerInput;
use Handlr\Handlers\HandlerResult;
use Handlr\Module\Auth\Mail\MailThrottle;
use Handlr\Module\Auth\Users\UsersTable;

/**
 * A verification link on request. meta `already_verified` or `throttled` say
 * why nothing went out.
 */
class SendVerificationHandler implements Handler
{
    public function __construct(
        private readonly UsersTable $users,
        private readonly MailThrottle $throttle,
        private readonly VerificationMailer $verification,
        private readonly HandlerResult $result,
    ) {}

    public function handle(SendVerificationInput|HandlerInput $input): HandlerResult
    {
        $user = $this->users->findById($input->user_id);
        if ($user === null) {
            return $this->result->fail(['User not found.']);
        }
        if ($user->isVerified()) {
            return $this->result->ok(null, ['already_verified' => true]);
        }

        $refusal = $this->throttle->refusal(MailThrottle::VERIFICATION, $user->id);
        if ($refusal !== null) {
            return $this->result->fail([$refusal], ['throttled' => true]);
        }

        return $this->verification->send($user)
            ? $this->result->ok()
            : $this->result->fail(['Could not send the email. Try again shortly.']);
    }
}
