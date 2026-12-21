<?php

declare(strict_types=1);

namespace Handlr\Module\Auth\Users;

use Handlr\Database\ChangeRecorder;
use Handlr\Database\DbInterface;
use Handlr\Module\Auth\AuthConfig;

/**
 * `users`. Builds records of the class named in `auth.user_record`.
 *
 * @method UserRecord|null findById(int|string $id)
 * @method UserRecord|null findFirst(array $columns = [], array $conditions = [], array $orderBy = [])
 */
class UsersTable extends \Handlr\Database\Table
{
    protected string $tableName = 'users';
    protected string $recordClass = UserRecord::class;

    public function __construct(DbInterface $db, ChangeRecorder $recorder, AuthConfig $config)
    {
        $this->recordClass = $config->userRecord();
        parent::__construct($db, $recorder);
    }

    public function findByEmail(string $email): ?UserRecord
    {
        return $this->findFirst([], ['email' => strtolower(trim($email))]);
    }
}
