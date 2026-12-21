<?php

declare(strict_types=1);

namespace Handlr\Module\Auth\EmailVerification;

use Handlr\Mail\Mailer;
use Handlr\Module\Auth\AuthConfig;
use Handlr\Module\Auth\EmailVerification\Data\EmailVerificationTokenRecord;
use Handlr\Module\Auth\EmailVerification\Data\EmailVerificationTokensTable;
use Handlr\Module\Auth\Mail\MailThrottle;
use Handlr\Module\Auth\Tokens;
use Handlr\Module\Auth\Users\UserRecord;
use Psr\Log\LoggerInterface;
use Throwable;

/**
 * Mints a verification link for an account's current address and mails it.
 * The one place that does, whoever asks (signup, an email change, the person
 * pressing "send verification email").
 *
 * Doesn't ask the throttle: the callers that can refuse do that first, before
 * anything changes. Records the send, after it, so a failed send costs nothing.
 */
class VerificationMailer
{
    public function __construct(
        private readonly EmailVerificationTokensTable $verificationTokens,
        private readonly Tokens $tokens,
        private readonly Mailer $mailer,
        private readonly MailThrottle $throttle,
        private readonly AuthConfig $config,
        private readonly LoggerInterface $logger,
    ) {}

    /** True when a link went out. */
    public function send(UserRecord $user): bool
    {
        if ($user->isVerified()) {
            return false;
        }

        $token = $this->tokens->make();
        $hours = $this->config->verificationHours();
        $this->verificationTokens->insert(new EmailVerificationTokenRecord([
            'user_id' => $user->id,
            'token' => $this->tokens->hash($token),
            'expires_at' => date('Y-m-d H:i:s', time() + $hours * 3600),
        ]));

        $subject = 'Verify Your Email';
        try {
            $this->mailer->send(
                $this->mailer->message()
                    ->to($user->email)
                    ->subject($subject)
                    ->view($this->config->view('verify_email'), [
                        'name' => $user->name,
                        'verifyUrl' => $this->config->appUrl() . '/verify-email/?token=' . $token,
                        'appName' => $this->config->appName(),
                        'subject' => $subject,
                        'expiresHours' => $hours,
                    ])
            );
        } catch (Throwable $e) {
            // Mail being down shouldn't fail signup or an email change; the
            // person can ask for another link.
            $this->logger->error('Failed to send verification email.', ['user_id' => $user->id, 'error' => $e->getMessage()]);

            return false;
        }

        $this->throttle->record(MailThrottle::VERIFICATION, $user->id, $user->email);

        return true;
    }
}
