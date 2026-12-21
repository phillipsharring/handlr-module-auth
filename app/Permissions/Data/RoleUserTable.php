<?php

declare(strict_types=1);

namespace Handlr\Module\Auth\Permissions\Data;

use Handlr\Database\Table;

class RoleUserTable extends Table
{
    protected string $tableName = 'role_user';
    protected string $recordClass = RoleUserRecord::class;
}
