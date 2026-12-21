<?php

declare(strict_types=1);

namespace Handlr\Module\Auth\Status;

use Handlr\Api\Presenter;
use Handlr\Authentication\CurrentUser;
use Handlr\Core\Request;
use Handlr\Core\Response;
use Handlr\Module\Auth\Users\UsersTable;
use Handlr\Permissions\PermissionService;
use Handlr\Pipes\Pipe;

/** GET /api/auth/me: who is signed in, if anyone, and what they may do. */
class GetAuthStatus implements Pipe
{
    public function __construct(
        private readonly CurrentUser $currentUser,
        private readonly UsersTable $users,
        private readonly PermissionService $permissions,
        private readonly AuthStatusExtras $extras,
        private readonly Presenter $presenter,
    ) {}

    public function handle(Request $request, Response $response, array $args, callable $next): Response
    {
        $user = $this->currentUser->isAuthenticated()
            ? $this->users->findById($this->currentUser->getUserId())
            : null;

        if ($user === null) {
            return $response->withStatus(Response::HTTP_OK)
                ->withJson($this->presenter->withSingleData(['authenticated' => false])->success());
        }

        return $response->withStatus(Response::HTTP_OK)
            ->withJson(
                $this->presenter
                    ->withSingleData([
                        'authenticated' => true,
                        'user' => [
                            'id' => $user->id,
                            'name' => $user->name,
                            'username' => $user->username,
                            'email_verified' => $user->isVerified(),
                        ],
                    ])
                    ->withMeta([
                        'permissions' => $this->permissions->forCurrentUser()?->getPermissions() ?? [],
                        ...$this->extras->meta($user),
                    ])
                    ->success()
            );
    }
}
