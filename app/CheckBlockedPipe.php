<?php

declare(strict_types=1);

namespace Handlr\Module\Auth;

use Handlr\Api\Presenter;
use Handlr\Authentication\CurrentUser;
use Handlr\Core\Request;
use Handlr\Core\Response;
use Handlr\Module\Auth\RememberMe\AuthCookies;
use Handlr\Module\Auth\Users\UsersTable;
use Handlr\Pipes\Pipe;
use Handlr\Session\SessionInterface;

/**
 * Ends the session of an account that was blocked while signed in. Goes in the
 * app's pipe stack right after LoadCurrentUserPipe. Login and remember-me
 * refuse a blocked account on their own; this catches the sessions that
 * already existed.
 */
class CheckBlockedPipe implements Pipe
{
    public function __construct(
        private readonly CurrentUser $currentUser,
        private readonly UsersTable $users,
        private readonly SessionInterface $session,
        private readonly AuthCookies $authCookies,
        private readonly Presenter $presenter,
    ) {}

    public function handle(Request $request, Response $response, array $args, callable $next): Response
    {
        if (!$this->currentUser->isAuthenticated()) {
            return $next($request, $response, $args);
        }

        $user = $this->users->findById($this->currentUser->getUserId());
        if ($user === null || !$user->isBlocked()) {
            return $next($request, $response, $args);
        }

        $this->session->destroy();
        $this->currentUser->clear();

        return $this->authCookies->withoutRememberToken($response)
            ->withStatus(Response::HTTP_UNAUTHORIZED)
            ->withJson($this->presenter->error('This account has been blocked.'));
    }
}
