<?php

declare(strict_types=1);

namespace Handlr\Module\Auth\Profile;

use Handlr\Core\EventManager;
use Handlr\Handlers\Handler;
use Handlr\Handlers\HandlerInput;
use Handlr\Handlers\HandlerResult;
use Handlr\Module\Auth\Events\NameChangedEvent;
use Handlr\Module\Auth\Users\UsersTable;

/** The display name. No uniqueness or character rules: two people may share a name. */
class UpdateNameHandler implements Handler
{
    public function __construct(
        private readonly UsersTable $users,
        private readonly EventManager $events,
        private readonly HandlerResult $result,
    ) {}

    public function handle(ProfileInput|HandlerInput $input): HandlerResult
    {
        $user = $this->users->findById($input->user_id);
        if ($user === null) {
            return $this->result->fail(['User not found.']);
        }
        if ($user->name === $input->name) {
            return $this->result->ok($user);
        }

        $user->name = $input->name;
        $this->users->update($user);
        $this->events->dispatch(NameChangedEvent::NAME, new NameChangedEvent(['user_id' => $user->id]));

        return $this->result->ok($user);
    }
}
