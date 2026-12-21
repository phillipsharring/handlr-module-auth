<?php

declare(strict_types=1);

namespace Handlr\Module\Auth\Profile;

use Handlr\Core\EventManager;
use Handlr\Handlers\Handler;
use Handlr\Handlers\HandlerInput;
use Handlr\Handlers\HandlerResult;
use Handlr\Module\Auth\Events\PasswordChangedEvent;
use Handlr\Module\Auth\Passwords;
use Handlr\Module\Auth\Users\UsersTable;

class UpdatePasswordHandler implements Handler
{
    public function __construct(
        private readonly UsersTable $users,
        private readonly Passwords $passwords,
        private readonly EventManager $events,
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

        // Signs remember-me out on every device. This session carries on.
        $user->password = $this->passwords->hash($input->new_password);
        $user->remember_token = null;
        $this->users->update($user);
        $this->events->dispatch(PasswordChangedEvent::NAME, new PasswordChangedEvent(['user_id' => $user->id]));

        return $this->result->ok($user);
    }
}
