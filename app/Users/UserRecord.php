<?php

declare(strict_types=1);

namespace Handlr\Module\Auth\Users;

use Handlr\Database\Record;

/**
 * A row of `users`, with the columns this module reads and writes. An app's
 * own columns are there too (Record is a bag of the row's values); for typed
 * access to them, extend this class and set `auth.user_record`.
 *
 * @property string $id
 * @property string $name
 * @property string|null $username
 * @property string $email
 * @property string $password
 * @property string|null $remember_token
 * @property mixed $last_login_at
 * @property mixed $email_verified_at
 * @property mixed $blocked_at
 * @property string|null $signup_ip
 * @property mixed $created_at
 * @property mixed $updated_at
 */
class UserRecord extends Record
{
    protected array $casts = [
        'last_login_at' => 'date',
        'email_verified_at' => 'date',
        'blocked_at' => 'date',
        'created_at' => 'date',
        'updated_at' => 'date',
    ];

    /** Columns that never leave the server, whatever an app's toArray() adds. */
    protected const SECRET = ['password', 'remember_token'];

    public function toArray(): array
    {
        return array_diff_key(parent::toArray(), array_flip(static::SECRET));
    }

    public function isBlocked(): bool
    {
        return $this->blocked_at !== null;
    }

    public function isVerified(): bool
    {
        return $this->email_verified_at !== null;
    }
}
