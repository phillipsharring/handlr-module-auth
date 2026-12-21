<?php

declare(strict_types=1);

namespace Handlr\Module\Auth\EmailVerification\Data;

use Handlr\Database\Record;

/**
 * `token` is the SHA-256 of the token in the emailed link, never the token.
 *
 * @property string $user_id
 * @property string $token
 * @property mixed $expires_at
 * @property mixed $used_at
 * @property mixed $revoked_at
 * @property mixed $created_at
 */
class EmailVerificationTokenRecord extends Record
{
    protected array $casts = [
        'expires_at' => 'date',
        'used_at' => 'date',
        'revoked_at' => 'date',
        'created_at' => 'date',
    ];
    protected array $uuidColumns = ['user_id'];
}
