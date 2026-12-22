<?php

declare(strict_types=1);

namespace Handlr\Module\Auth\Signup;

use Handlr\Module\Auth\NextUrl;
use Handlr\Validation\ValidatedInput;

/**
 * A signup form. `signup_ip` and `context` are set by PostSignup, never by
 * the form; `submitted` is everything the form posted, for an app's
 * SignupAttributes.
 */
class SignupInput extends ValidatedInput
{
    use NextUrl;

    public string $name = '';
    public string $username = '';
    public string $email = '';
    public string $password = '';
    public ?string $next = null;
    public ?string $signup_ip = null;
    /** @var array<string, string> */
    public array $context = [];
    /** @var array<string, mixed> */
    public array $submitted = [];

    public function validate(): array
    {
        return $this->validateWith(['username' => ['required', 'string|trim,min:3,max:30', 'username', 'not_reserved']]);
    }

    /** For apps that set `auth.signup.username_required` to false. */
    public function validateWithoutUsername(): array
    {
        $username = trim((string) ($this->body['username'] ?? ''));

        return $this->validateWith($username === '' ? [] : ['username' => ['nullable', 'string|trim,min:3,max:30', 'username', 'not_reserved']]);
    }

    private function validateWith(array $usernameRule): array
    {
        $errors = $this->runValidation([
            'name' => ['nullable', 'string|trim,max:255'],
            ...$usernameRule,
            'email' => ['required', 'email', 'string|trim,max:255', 'not_disposable', 'not_dot_padded_gmail'],
            'password' => ['required', 'string|min:8,max:255', 'confirmed'],
        ]);
        if ($errors !== []) {
            return $errors;
        }

        $this->name = (string) ($this->sanitized('name') ?? '');
        $this->username = (string) ($this->sanitized('username') ?? '');
        $this->email = strtolower((string) $this->sanitized('email'));
        $this->password = (string) $this->body['password'];
        $this->next = $this->sanitizeNextUrl($this->body['next'] ?? null);
        $ip = $this->body['signup_ip'] ?? null;
        $this->signup_ip = is_string($ip) && $ip !== '' ? $ip : null;
        $this->context = is_array($this->body['context'] ?? null) ? $this->body['context'] : [];
        $this->submitted = array_diff_key($this->body, array_flip(['password', 'password_confirmation', 'signup_ip', 'context']));

        return [];
    }
}
