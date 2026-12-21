<?php

declare(strict_types=1);

namespace Handlr\Module\Auth\Login;

use Handlr\Handlers\Handler;
use Handlr\Handlers\HandlerInput;
use Handlr\Handlers\HandlerResult;
use Handlr\Module\Auth\Events\UserLoggedInEvent;
use Handlr\Module\Auth\Users\UsersTable;

/** On `user.logged_in`: stamp `users.last_login_at`. */
class UpdateLastLoginListener implements Handler
{
    public function __construct(private readonly UsersTable $users) {}

    public function handle(UserLoggedInEvent|HandlerInput $input): ?HandlerResult
    {
        $user = $this->users->findById($input->user_id);
        if ($user !== null) {
            $user->last_login_at = date('Y-m-d H:i:s');
            $this->users->update($user);
        }

        return null;
    }
}
