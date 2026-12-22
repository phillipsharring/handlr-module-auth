<?php

declare(strict_types=1);

namespace Handlr\Module\Auth\Profile;

use Handlr\Validation\ValidatedInput;

/** The profile forms. `user_id` is set by the pipe from the signed-in user. */
class ProfileInput extends ValidatedInput
{
    public string $user_id = '';
    public string $name = '';
    public string $username = '';
    public string $email = '';
    public string $current_password = '';
    public string $new_password = '';

    public function validateName(): array
    {
        return $this->validateWith(['name' => ['required', 'string|trim,min:1,max:255']]);
    }

    public function validateUsername(): array
    {
        return $this->validateWith(['username' => ['required', 'string|trim,min:3,max:30', 'username', 'not_reserved']]);
    }

    public function validateEmail(): array
    {
        return $this->validateWith([
            'email' => ['required', 'email', 'string|trim,max:255', 'not_disposable', 'not_dot_padded_gmail'],
            'current_password' => ['required', 'string|min:1'],
        ]);
    }

    public function validatePassword(): array
    {
        return $this->validateWith([
            'current_password' => ['required', 'string|min:1'],
            'new_password' => ['required', 'string|min:8,max:255', 'confirmed'],
        ]);
    }

    private function validateWith(array $rules): array
    {
        $errors = $this->runValidation(['user_id' => ['required', 'uuid'], ...$rules]);
        if ($errors !== []) {
            return $errors;
        }

        $this->user_id = (string) $this->body['user_id'];
        $this->name = (string) ($this->sanitized('name') ?? '');
        $this->username = (string) ($this->sanitized('username') ?? '');
        $this->email = strtolower((string) ($this->sanitized('email') ?? ''));
        $this->current_password = (string) ($this->body['current_password'] ?? '');
        $this->new_password = (string) ($this->body['new_password'] ?? '');

        return [];
    }
}
