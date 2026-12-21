<?php

declare(strict_types=1);

namespace Handlr\Module\Auth\Logout;

use Handlr\Api\Presenter;
use Handlr\Authentication\CurrentUser;
use Handlr\Core\Request;
use Handlr\Core\Response;
use Handlr\Module\Auth\RememberMe\AuthCookies;
use Handlr\Pipes\Pipe;
use Handlr\Session\SessionInterface;

/** GET /api/auth/logout. */
class GetLogout implements Pipe
{
    public function __construct(
        private readonly LogoutHandler $handler,
        private readonly Presenter $presenter,
        private readonly SessionInterface $session,
        private readonly AuthCookies $authCookies,
        private readonly CurrentUser $currentUser,
    ) {}

    public function handle(Request $request, Response $response, array $args, callable $next): Response
    {
        $this->handler->handle(new LogoutInput(['user_id' => $this->session->get('user_id')]));
        $this->session->regenerate();
        $this->session->destroy();
        $this->currentUser->clear();

        return $this->authCookies->withoutRememberToken($response)
            ->withStatus(Response::HTTP_OK)
            ->withJson($this->presenter->success('Logged out.'));
    }
}
