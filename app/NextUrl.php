<?php

declare(strict_types=1);

namespace Handlr\Module\Auth;

/**
 * The `next` redirect target a login or signup form carries, made safe.
 *
 * Deep links (an invitation page, say) survive a sign-in round trip, but only
 * as a relative path on this site: anything else is null and the caller falls
 * back to its configured default, so the form can't be used to bounce someone
 * to another site.
 */
trait NextUrl
{
    private function sanitizeNextUrl(mixed $value): ?string
    {
        if (!is_string($value)) {
            return null;
        }
        $value = trim($value);
        if ($value === '' || strlen($value) > 512 || $value[0] !== '/') {
            return null;
        }
        // Protocol-relative (`//evil.example`) and full URLs.
        if (str_starts_with($value, '//') || str_contains($value, '://') || str_starts_with($value, '/\\')) {
            return null;
        }
        // Control characters (header injection and the like).
        if (preg_match('/[\x00-\x1F\x7F]/', $value) === 1) {
            return null;
        }

        return $value;
    }
}
