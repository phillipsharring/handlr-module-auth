<?php

declare(strict_types=1);

namespace Handlr\Module\Auth\EmailVerification;

use DateTimeImmutable;
use DateTimeInterface;
use Handlr\Core\EventManager;
use Handlr\Handlers\Handler;
use Handlr\Handlers\HandlerInput;
use Handlr\Handlers\HandlerResult;
use Handlr\Module\Auth\EmailVerification\Data\EmailVerificationTokensTable;
use Handlr\Module\Auth\Events\EmailVerifiedEvent;
use Handlr\Module\Auth\Tokens;
use Handlr\Module\Auth\Users\UsersTable;

class VerifyEmailHandler implements Handler
{
    public function __construct(
        private readonly UsersTable $users,
        private readonly EmailVerificationTokensTable $verificationTokens,
        private readonly Tokens $tokens,
        private readonly EventManager $events,
        private readonly HandlerResult $result,
    ) {}

    public function handle(VerifyEmailInput|HandlerInput $input): HandlerResult
    {
        $record = $this->verificationTokens->findFirst([], ['token' => $this->tokens->hash($input->token)]);

        // A revoked link (the address changed after it was sent) is as dead as
        // a missing one, and says the same.
        if ($record === null || $record->revoked_at !== null) {
            return $this->result->fail(['This verification link is invalid.']);
        }
        if ($record->used_at !== null) {
            return $this->result->fail(['This verification link has already been used.']);
        }
        $expires = $record->expires_at instanceof DateTimeInterface ? $record->expires_at : new DateTimeImmutable($record->expires_at);
        if ($expires < new DateTimeImmutable()) {
            return $this->result->fail(['This verification link has expired. Please request a new one.']);
        }

        $user = $this->users->findById($record->user_id);
        if ($user === null) {
            return $this->result->fail(['This verification link is invalid.']);
        }

        $now = date('Y-m-d H:i:s');
        $record->used_at = $now;
        $this->verificationTokens->update($record);

        // A second click proves nothing new, so no second event.
        if (!$user->isVerified()) {
            $user->email_verified_at = $now;
            $this->users->update($user);
            $this->events->dispatch(EmailVerifiedEvent::NAME, new EmailVerifiedEvent(['user_id' => $user->id]));
        }

        return $this->result->ok();
    }
}
