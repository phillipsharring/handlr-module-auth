<?php

declare(strict_types=1);

use Handlr\Database\Migrations\BaseMigration;

/** An app's own column on `users`, after the module's migrations made the table. */
class Migration_20261220100000_AppAddUtmSourceToUsers extends BaseMigration
{
    public function up(): void
    {
        $this->ensureColumn('users', 'utm_source', 'VARCHAR(128) DEFAULT NULL');
    }
}
