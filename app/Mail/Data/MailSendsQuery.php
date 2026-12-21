<?php

declare(strict_types=1);

namespace Handlr\Module\Auth\Mail\Data;

use Handlr\Database\Query;

/**
 * How many messages of one kind an account was sent recently.
 *
 * Compared with NOW() in SQL: `created_at` is filled in by the column default,
 * so comparing it with a PHP timestamp would mix two clocks.
 */
class MailSendsQuery extends Query
{
    public function sentWithin(string $kind, string $userId, int $seconds): int
    {
        $sql = <<<'SQL'
            SELECT COUNT(*)
            FROM `mail_sends`
            WHERE `user_id` = ?
            AND `kind` = ?
            AND `created_at` > NOW() - INTERVAL ? SECOND
        SQL;

        return (int) $this->scalar($sql, [$this->uuidToBin($userId), $kind, $seconds]);
    }
}
