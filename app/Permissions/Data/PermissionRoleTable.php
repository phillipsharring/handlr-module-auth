<?php

declare(strict_types=1);

namespace Handlr\Module\Auth\Permissions\Data;

use Handlr\Database\Table;

class PermissionRoleTable extends Table
{
    protected string $tableName = 'permission_role';
    protected string $recordClass = PermissionRoleRecord::class;
}
