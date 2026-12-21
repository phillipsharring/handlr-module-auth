<?php

declare(strict_types=1);

namespace Handlr\Module\Auth\Status;

use Handlr\Module\Auth\Users\UserRecord;

final class NoAuthStatusExtras implements AuthStatusExtras
{
    public function meta(UserRecord $user): array
    {
        return [];
    }
}
