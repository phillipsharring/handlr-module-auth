<?php

declare(strict_types=1);

namespace Handlr\Module\Auth\Profile;

use Handlr\Core\EventManager;
use Handlr\Handlers\Handler;
use Handlr\Handlers\HandlerInput;
use Handlr\Handlers\HandlerResult;
use Handlr\Module\Auth\EmailVerification\Data\EmailVerificationTokensTable;
use Handlr\Module\Auth\Events\EmailChangedEvent;
use Handlr\Module\Auth\Mail\MailThrottle;
use Handlr\Module\Auth\Rules\EmailRules;
use Handlr\Module\Auth\Users\UsersTable;

/**
 * Moves an account to a new email address: the one place that does, for the
 * owner on their profile and for an admin screen.
 *
 * The new address is unverified until somebody reads mail there, and unused
 * links mailed to the old address stop working (revoked, not deleted, so the
 * rows stay as a record of what was sent). `user.email_changed` sends a link
 * to the new address.
 *
 * ok() meta `email_changed` says whether anything changed. fail() meta
 * `throttled` means too many verification emails lately, and a change would
 * send another.
 */
class ChangeEmailHandler implements Handler
{
    public function __construct(
        private readonly UsersTable $users,
        private readonly EmailVerificationTokensTable $verificationTokens,
        private readonly EmailRules $emailRules,
        private readonly MailThrottle $throttle,
        private readonly EventManager $events,
        private readonly HandlerResult $result,
    ) {}

    public function handle(ChangeEmailInput|HandlerInput $input): HandlerResult
    {
        $user = $this->users->findById($input->user_id);
        if ($user === null) {
            return $this->result->fail(['User not found.']);
        }

        // Saving the address you already have isn't a change. Compared
        // case-insensitively: a stored address isn't guaranteed lowercase, and
        // un-verifying somebody for pressing Save would be wrong.
        if (strcasecmp($user->email, $input->email) === 0) {
            return $this->result->ok($user, ['email_changed' => false]);
        }

        $existing = $this->users->findByEmail($input->email);
        if ($existing !== null && $existing->id !== $user->id) {
            return $this->result->fail(['email' => 'A user with this email already exists.']);
        }

        $violation = $this->emailRules->check($input->email);
        if ($violation !== null) {
            return $this->result->fail(['email' => $violation->message]);
        }

        // Asked before anything moves: refusing afterwards would leave the
        // address changed and unverified with no link on its way.
        $refusal = $this->throttle->refusal(MailThrottle::VERIFICATION, $user->id);
        if ($refusal !== null) {
            return $this->result->fail([$refusal], ['throttled' => true]);
        }

        $user->email = $input->email;
        $user->email_verified_at = null;
        $this->users->update($user);

        $now = date('Y-m-d H:i:s');
        foreach ($this->verificationTokens->findWhere([], ['user_id' => $user->id, 'used_at' => null, 'revoked_at' => null]) as $token) {
            $token->revoked_at = $now;
            $this->verificationTokens->update($token);
        }

        $this->events->dispatch(EmailChangedEvent::NAME, new EmailChangedEvent(['user_id' => $user->id]));

        return $this->result->ok($user, ['email_changed' => true]);
    }
}
