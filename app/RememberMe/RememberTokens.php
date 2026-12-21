<?php

declare(strict_types=1);

namespace Handlr\Module\Auth\RememberMe;

use Handlr\Module\Auth\Tokens;
use Handlr\Module\Auth\Users\UserRecord;
use Handlr\Module\Auth\Users\UsersTable;

/**
 * Remember-me tokens, on the data side. The cookie that carries one is
 * AuthCookies' job; this class never sees HTTP.
 *
 * `users.remember_token` holds the token's hash (see Tokens), and one token per
 * account: signing in with "remember me" on a second device replaces the
 * first device's token.
 */
final class RememberTokens
{
    public function __construct(
        private readonly UsersTable $users,
        private readonly Tokens $tokens,
    ) {}

    /** A new token for this user. Stores its hash and returns the raw token, the only copy. */
    public function issue(UserRecord $user): string
    {
        $token = $this->tokens->make();
        $user->remember_token = $this->tokens->hash($token);
        $this->users->update($user);

        return $token;
    }

    /** The user this token signs in, or null. A blocked account gets no login from a cookie. */
    public function userFor(string $token): ?UserRecord
    {
        $user = $this->users->findFirst([], ['remember_token' => $this->tokens->hash($token)]);

        return $user !== null && !$user->isBlocked() ? $user : null;
    }

    /** Forget this user's token, so no cookie signs them in again. */
    public function forget(string $userId): void
    {
        $user = $this->users->findById($userId);
        if ($user !== null && $user->remember_token !== null) {
            $user->remember_token = null;
            $this->users->update($user);
        }
    }
}
