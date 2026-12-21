<?php

declare(strict_types=1);

namespace Handlr\Module\Auth\Signup;

use Handlr\Core\EventManager;
use Handlr\Handlers\Handler;
use Handlr\Handlers\HandlerInput;
use Handlr\Handlers\HandlerResult;
use Handlr\Module\Auth\AuthConfig;
use Handlr\Module\Auth\Events\UserSignedUpEvent;
use Handlr\Module\Auth\Passwords;
use Handlr\Module\Auth\Rules\EmailRules;
use Handlr\Module\Auth\Rules\Usernames;
use Handlr\Module\Auth\Users\UsersTable;
use LogicException;

/**
 * Creates the account. Signing the new user in is HTTP (the session), so
 * PostSignup does that.
 *
 * Failures are keyed by field where there is one (`email`, `username`), so
 * the form shows them on the input.
 */
class SignupHandler implements Handler
{
    /** Columns this module writes; SignupAttributes can't set them. */
    private const OWN_COLUMNS = ['id', 'name', 'username', 'email', 'password', 'signup_ip', 'remember_token', 'email_verified_at', 'blocked_at'];

    public function __construct(
        private readonly UsersTable $users,
        private readonly EmailRules $emailRules,
        private readonly Usernames $usernames,
        private readonly Passwords $passwords,
        private readonly SignupAttributes $attributes,
        private readonly AuthConfig $config,
        private readonly EventManager $events,
        private readonly HandlerResult $result,
    ) {}

    public function handle(SignupInput|HandlerInput $input): ?HandlerResult
    {
        $violation = $this->emailRules->check($input->email);
        if ($violation !== null) {
            return $this->result->fail(['email' => $violation->message]);
        }

        if ($input->username !== '') {
            $refusal = $this->usernames->refusal($input->username);
            if ($refusal !== null) {
                return $this->result->fail(['username' => $refusal]);
            }
        }

        if ($this->users->findByEmail($input->email) !== null) {
            return $this->result->fail(['email' => 'A user with this email already exists.']);
        }

        $extra = $this->attributes->attributes($input);
        $clash = array_intersect(array_keys($extra), self::OWN_COLUMNS);
        if ($clash !== []) {
            throw new LogicException(
                $this->attributes::class . ' set columns the auth module owns: ' . implode(', ', $clash) . '.'
            );
        }

        $recordClass = $this->config->userRecord();
        $user = new $recordClass([
            ...$extra,
            'name' => $input->name !== '' ? $input->name : $input->username,
            'username' => $input->username !== '' ? $input->username : null,
            'email' => $input->email,
            'password' => $this->passwords->hash($input->password),
            'signup_ip' => $input->signup_ip,
        ]);
        $this->users->insert($user);

        $this->events->dispatch(UserSignedUpEvent::NAME, new UserSignedUpEvent([
            'user_id' => $user->id,
            'context' => $input->context,
        ]));

        return $this->result->ok($user);
    }
}
