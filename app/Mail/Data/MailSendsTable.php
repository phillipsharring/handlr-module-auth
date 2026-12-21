<?php

declare(strict_types=1);

namespace Handlr\Module\Auth\Mail\Data;

use Handlr\Database\Table;

class MailSendsTable extends Table
{
    protected string $tableName = 'mail_sends';
    protected string $recordClass = MailSendRecord::class;
}
