<?php

declare(strict_types=1);

namespace Handlr\Module\Auth\Profile;

use Handlr\Handlers\Handler;
use Handlr\Handlers\HandlerInput;
use Handlr\Handlers\HandlerResult;
use Handlr\Module\Auth\Passwords;
use Handlr\Module\Auth\Users\UsersTable;

/** The owner changing their own address: checks their password, then ChangeEmailHandler. */
class UpdateEmailHandler implements Handler
{
    public function __construct(
        private readonly UsersTable $users,
        private readonly Passwords $passwords,
        private readonly ChangeEmailHandler $changeEmail,
        private readonly HandlerResult $result,
    ) {}

    public function handle(ProfileInput|HandlerInput $input): HandlerResult
    {
        $user = $this->users->findById($input->user_id);
        if ($user === null) {
            return $this->result->fail(['User not found.']);
        }
        if (!$this->passwords->verify($input->current_password, $user->password)) {
            return $this->result->fail(['current_password' => 'Current password is incorrect.']);
        }

        return $this->changeEmail->handle(new ChangeEmailInput(['user_id' => $user->id, 'email' => $input->email]));
    }
}
