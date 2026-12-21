<?php

declare(strict_types=1);

namespace Handlr\Module\Auth\Mail\Data;

use Handlr\Database\Record;

/**
 * One message the app sent. See MailThrottle.
 *
 * @property string|null $user_id
 * @property string $kind
 * @property string $recipient
 * @property mixed $created_at
 */
class MailSendRecord extends Record
{
    protected array $casts = ['created_at' => 'date'];
    protected array $uuidColumns = ['user_id'];
}
