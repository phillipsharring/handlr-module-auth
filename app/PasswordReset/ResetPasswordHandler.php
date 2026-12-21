<?php

declare(strict_types=1);

namespace Handlr\Module\Auth\PasswordReset;

use DateTimeImmutable;
use DateTimeInterface;
use Handlr\Core\EventManager;
use Handlr\Handlers\Handler;
use Handlr\Handlers\HandlerInput;
use Handlr\Handlers\HandlerResult;
use Handlr\Module\Auth\Events\PasswordChangedEvent;
use Handlr\Module\Auth\Passwords;
use Handlr\Module\Auth\PasswordReset\Data\PasswordResetTokensTable;
use Handlr\Module\Auth\Tokens;
use Handlr\Module\Auth\Users\UsersTable;

class ResetPasswordHandler implements Handler
{
    public function __construct(
        private readonly UsersTable $users,
        private readonly PasswordResetTokensTable $resetTokens,
        private readonly Tokens $tokens,
        private readonly Passwords $passwords,
        private readonly EventManager $events,
        private readonly HandlerResult $result,
    ) {}

    public function handle(ResetPasswordInput|HandlerInput $input): HandlerResult
    {
        $record = $this->resetTokens->findFirst([], ['token' => $this->tokens->hash($input->token)]);
        if ($record === null) {
            return $this->result->fail(['This reset link is invalid.']);
        }
        if ($record->used_at !== null) {
            return $this->result->fail(['This reset link has already been used.']);
        }
        if ($this->expired($record->expires_at)) {
            return $this->result->fail(['This reset link has expired. Please request a new one.']);
        }

        $user = $this->users->findById($record->user_id);
        if ($user === null) {
            return $this->result->fail(['This reset link is invalid.']);
        }

        // End remember-me everywhere: a reset is what you do when somebody
        // else might be signed in as you.
        $user->password = $this->passwords->hash($input->password);
        $user->remember_token = null;
        $this->users->update($user);

        // Use up this link and any older one still sitting in the inbox.
        $now = date('Y-m-d H:i:s');
        foreach ($this->resetTokens->findWhere([], ['user_id' => $user->id, 'used_at' => null]) as $unused) {
            $unused->used_at = $now;
            $this->resetTokens->update($unused);
        }

        $this->events->dispatch(PasswordChangedEvent::NAME, new PasswordChangedEvent(['user_id' => $user->id]));

        return $this->result->ok();
    }

    private function expired(DateTimeInterface|string $expiresAt): bool
    {
        $expires = $expiresAt instanceof DateTimeInterface ? $expiresAt : new DateTimeImmutable($expiresAt);

        return $expires < new DateTimeImmutable();
    }
}
