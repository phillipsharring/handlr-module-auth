<?php

declare(strict_types=1);

namespace Handlr\Module\Auth\Status;

use Handlr\Module\Auth\Users\UserRecord;

/**
 * Extra `meta` for GET /api/auth/me about the signed-in user (their plan's
 * limits, say). Bind your own in place of NoAuthStatusExtras.
 */
interface AuthStatusExtras
{
    /** @return array<string, mixed> */
    public function meta(UserRecord $user): array;
}
