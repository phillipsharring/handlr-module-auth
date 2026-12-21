<?php

declare(strict_types=1);

namespace Handlr\Module\Auth\Permissions\Data;

use Handlr\Database\Table;

class PermissionsTable extends Table
{
    protected string $tableName = 'permissions';
    protected string $recordClass = PermissionRecord::class;
}
