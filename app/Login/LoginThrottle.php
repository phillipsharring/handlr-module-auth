<?php

declare(strict_types=1);

namespace Handlr\Module\Auth\Login;

use Handlr\Database\DbInterface;
use Handlr\Module\Auth\AuthConfig;

/**
 * Limits on failed sign-ins, so a password can't be guessed at speed.
 *
 * At most `per_email` failures for one address, and `per_ip` from one IP, in
 * any `window_minutes` (`auth.login_throttle`). Asked before the password is
 * checked, so past the limit even the right password is refused until the
 * window moves on. That's the point: otherwise the limit only slows the wrong
 * guesses.
 *
 * The same refusal for an address with or without an account, and the same
 * wording whichever limit was hit, so it reveals nothing about either. The
 * per-IP limit is the looser one on purpose: an office or a phone carrier puts
 * many people behind one address.
 *
 * Counts only failures, recorded by PostLoginAttempt. A successful sign-in
 * resets nothing; the window does.
 */
final class LoginThrottle
{
    public const STATUS = 429;

    public function __construct(
        private readonly DbInterface $db,
        private readonly AuthConfig $config,
    ) {}

    public function message(): string
    {
        $minutes = $this->config->loginThrottle('window_minutes');

        return "Too many sign-in attempts. Wait {$minutes} minutes and try again, or reset your password.";
    }

    public function refused(string $email, ?string $ip): bool
    {
        if ($this->failures('`email` = ?', [$email]) >= $this->config->loginThrottle('per_email')) {
            return true;
        }

        return $ip !== null && $this->failures('`ip` = ?', [$ip]) >= $this->config->loginThrottle('per_ip');
    }

    public function recordFailure(string $email, ?string $ip): void
    {
        $this->db->execute(
            'INSERT INTO `login_failures` (`email`, `ip`) VALUES (?, ?)',
            [mb_substr($email, 0, 255), $ip]
        );

        // Nothing reads a row older than the window; a day is generous. Cheap
        // on the created_at index, and keeps the table small without a cron.
        $this->db->execute('DELETE FROM `login_failures` WHERE `created_at` < NOW() - INTERVAL 1 DAY');
    }

    /** @param list<string> $params */
    private function failures(string $where, array $params): int
    {
        $sql = <<<SQL
            SELECT COUNT(*)
            FROM `login_failures`
            WHERE {$where}
            AND `created_at` > NOW() - INTERVAL ? MINUTE
        SQL;

        return (int) $this->db->execute($sql, [...$params, $this->config->loginThrottle('window_minutes')])->fetchColumn();
    }
}
