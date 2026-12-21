<?php

declare(strict_types=1);

namespace Handlr\Module\Auth\PasswordReset;

use Handlr\Handlers\Handler;
use Handlr\Handlers\HandlerInput;
use Handlr\Handlers\HandlerResult;
use Handlr\Mail\Mailer;
use Handlr\Module\Auth\AuthConfig;
use Handlr\Module\Auth\Mail\MailThrottle;
use Handlr\Module\Auth\PasswordReset\Data\PasswordResetTokenRecord;
use Handlr\Module\Auth\PasswordReset\Data\PasswordResetTokensTable;
use Handlr\Module\Auth\Tokens;
use Handlr\Module\Auth\Users\UsersTable;

/**
 * Mails a reset link, when the address has an account and the account hasn't
 * had too many lately. Always ok(): the answer must not say which addresses
 * have accounts.
 */
class ForgotPasswordHandler implements Handler
{
    public function __construct(
        private readonly UsersTable $users,
        private readonly PasswordResetTokensTable $resetTokens,
        private readonly Tokens $tokens,
        private readonly Mailer $mailer,
        private readonly MailThrottle $throttle,
        private readonly AuthConfig $config,
        private readonly HandlerResult $result,
    ) {}

    public function handle(ForgotPasswordInput|HandlerInput $input): HandlerResult
    {
        $user = $this->users->findByEmail($input->email);
        if ($user === null || $user->isBlocked()) {
            return $this->result->ok();
        }

        // Over the limit: send nothing, mint nothing, still ok. The person
        // waiting on a link already has one (or five) in their inbox.
        if ($this->throttle->refusal(MailThrottle::PASSWORD_RESET, $user->id) !== null) {
            return $this->result->ok();
        }

        $token = $this->tokens->make();
        $minutes = $this->config->passwordResetMinutes();
        $this->resetTokens->insert(new PasswordResetTokenRecord([
            'user_id' => $user->id,
            'token' => $this->tokens->hash($token),
            'expires_at' => date('Y-m-d H:i:s', time() + $minutes * 60),
        ]));

        $subject = 'Reset Your Password';
        $this->mailer->send(
            $this->mailer->message()
                ->to($user->email)
                ->subject($subject)
                ->view($this->config->view('password_reset'), [
                    'name' => $user->name,
                    'resetUrl' => $this->config->appUrl() . '/reset-password/?token=' . $token,
                    'appName' => $this->config->appName(),
                    'subject' => $subject,
                    'expiresMinutes' => $minutes,
                ])
        );
        $this->throttle->record(MailThrottle::PASSWORD_RESET, $user->id, $user->email);

        return $this->result->ok();
    }
}
