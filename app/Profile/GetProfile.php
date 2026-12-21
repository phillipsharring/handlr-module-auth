<?php

declare(strict_types=1);

namespace Handlr\Module\Auth\Profile;

use DateTimeInterface;
use Handlr\Api\Presenter;
use Handlr\Authentication\CurrentUser;
use Handlr\Core\Request;
use Handlr\Core\Response;
use Handlr\Module\Auth\Users\UsersTable;
use Handlr\Pipes\Pipe;

/** GET /api/profile. */
class GetProfile implements Pipe
{
    public function __construct(
        private readonly CurrentUser $currentUser,
        private readonly UsersTable $users,
        private readonly Presenter $presenter,
    ) {}

    public function handle(Request $request, Response $response, array $args, callable $next): Response
    {
        $user = $this->users->findById($this->currentUser->getUserId());
        if ($user === null) {
            return $response->withStatus(Response::HTTP_NOT_FOUND)
                ->withJson($this->presenter->error('User not found.'));
        }

        $created = $user->created_at instanceof DateTimeInterface ? $user->created_at->format('M j, Y') : null;

        return $response->withStatus(Response::HTTP_OK)
            ->withJson(
                $this->presenter
                    ->withSingleData([
                        'name' => $user->name,
                        'username' => $user->username,
                        'email' => $user->email,
                        'email_verified' => $user->isVerified(),
                        'created_at' => $created,
                    ])
                    ->success()
            );
    }
}
