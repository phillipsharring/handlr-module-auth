<?php

declare(strict_types=1);

namespace Handlr\Module\Auth\Profile;

use Handlr\Handlers\Handler;
use Handlr\Handlers\HandlerInput;
use Handlr\Handlers\HandlerResult;
use Handlr\Module\Auth\Users\Usernames;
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

        if ($this->usernames->isTaken($input->username, $user->id)) {
            return $this->result->fail(['username' => Usernames::TAKEN]);
        }

        $user->username = $input->username;
        $this->users->update($user);

        return $this->result->ok($user);
    }
}
