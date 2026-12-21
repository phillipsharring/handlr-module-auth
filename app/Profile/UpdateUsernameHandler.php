<?php

declare(strict_types=1);

namespace Handlr\Module\Auth\Profile;

use Handlr\Handlers\Handler;
use Handlr\Handlers\HandlerInput;
use Handlr\Handlers\HandlerResult;
use Handlr\Module\Auth\Rules\Usernames;
use Handlr\Module\Auth\Users\UsersTable;

class UpdateUsernameHandler implements Handler
{
    public function __construct(
        private readonly UsersTable $users,
        private readonly Usernames $usernames,
        private readonly HandlerResult $result,
    ) {}

    public function handle(ProfileInput|HandlerInput $input): HandlerResult
    {
        $user = $this->users->findById($input->user_id);
        if ($user === null) {
            return $this->result->fail(['User not found.']);
        }

        $refusal = $this->usernames->refusal($input->username, $user->id);
        if ($refusal !== null) {
            return $this->result->fail(['username' => $refusal]);
        }

        $user->username = $input->username;
        $this->users->update($user);

        return $this->result->ok($user);
    }
}
