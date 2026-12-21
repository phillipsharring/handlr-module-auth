<?php

declare(strict_types=1);

namespace Handlr\Module\Auth\Permissions\Data;

use Handlr\Database\Table;

class RolesTable extends Table
{
    protected string $tableName = 'roles';
    protected string $recordClass = RoleRecord::class;
}
