<?php

declare(strict_types=1);

namespace Handlr\Module\Auth\Permissions;

use Handlr\Database\Query;
use Handlr\Permissions\PermissionsProviderInterface;

/**
 * Roles and permissions for one user, from `roles`, `role_user`,
 * `permissions` and `permission_role`. Bound as the framework's
 * PermissionsProviderInterface by AuthServiceProvider.
 */
class UserPermissionsQuery extends Query implements PermissionsProviderInterface
{
    /** @return list<string> */
    public function getRolesForUser(string $userId): array
    {
        $sql = <<<'SQL'
            SELECT `r`.`name`
            FROM `roles` AS `r`
            INNER JOIN `role_user` AS `ru`
            ON `ru`.`role_id` = `r`.`id`
            WHERE `ru`.`user_id` = ?
        SQL;

        return $this->column($sql, [$this->uuidToBin($userId)]) ?: [];
    }

    /** @return list<string> */
    public function getPermissionsForUser(string $userId): array
    {
        $sql = <<<'SQL'
            SELECT DISTINCT `p`.`name`
            FROM `permissions` AS `p`
            INNER JOIN `permission_role` AS `pr`
            ON `pr`.`permission_id` = `p`.`id`
            INNER JOIN `role_user` AS `ru`
            ON `ru`.`role_id` = `pr`.`role_id`
            WHERE `ru`.`user_id` = ?
        SQL;

        return $this->column($sql, [$this->uuidToBin($userId)]) ?: [];
    }
}
