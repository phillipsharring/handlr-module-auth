<?php

declare(strict_types=1);

namespace Handlr\Module\Auth\Mail;

use Handlr\Module\Auth\AuthConfig;
use Handlr\Module\Auth\Mail\Data\MailSendRecord;
use Handlr\Module\Auth\Mail\Data\MailSendsQuery;
use Handlr\Module\Auth\Mail\Data\MailSendsTable;

/**
 * How often the module mails one account, per kind of message, decided from
 * the `mail_sends` log. Limits are `auth.mail_throttle`: the shortest gap
 * between two sends and the most in any 24 hours.
 *
 * A sender asks refusal() before it sends and calls record() straight after a
 * send that didn't throw, so a failed send doesn't use up the allowance.
 *
 * Who answers a refusal, and how, is the caller's call: a signed-in person
 * asking for a verification link gets a 429 with the message; "forgot
 * password" refuses silently and still says ok, since a 429 there would say
 * which addresses have accounts.
 *
 * An app can log its own kinds of mail in the same table.
 */
final class MailThrottle
{
    public const STATUS = 429;
    public const VERIFICATION = 'verification';
    public const PASSWORD_RESET = 'password_reset';

    private const DAY = 86400;

    public function __construct(
        private readonly MailSendsQuery $sends,
        private readonly MailSendsTable $table,
        private readonly AuthConfig $config,
    ) {}

    /** The reason to refuse, or null when a send is allowed. */
    public function refusal(string $kind, string $userId): ?string
    {
        $gap = $this->config->mailThrottle('min_interval_seconds');
        if ($gap > 0 && $this->sends->sentWithin($kind, $userId, $gap) > 0) {
            return 'We just sent one. Give it a couple of minutes, then try again.';
        }

        $daily = $this->config->mailThrottle('daily_limit');
        if ($this->sends->sentWithin($kind, $userId, self::DAY) >= $daily) {
            return "We've sent {$daily} today, which is the limit. Check your spam folder, or try again tomorrow.";
        }

        return null;
    }

    /** Log a message that was just sent. Call it after the send, not before. */
    public function record(string $kind, ?string $userId, string $recipient): void
    {
        $this->table->insert(new MailSendRecord([
            'user_id' => $userId,
            'kind' => $kind,
            'recipient' => $recipient,
        ]));
    }
}
