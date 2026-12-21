<?php

declare(strict_types=1);

namespace Handlr\Module\Auth\Login;

use Handlr\Module\Auth\NextUrl;
use Handlr\Validation\ValidatedInput;

/** A login form. `context` is set by PostLoginAttempt, never by the form. */
class LoginInput extends ValidatedInput
{
    use NextUrl;

    public string $email = '';
    public string $password = '';
    public bool $remember_me = false;
    public ?string $next = null;
    /** @var array<string, string> */
    public array $context = [];

    public function validate(): array
    {
        $errors = $this->runValidation([
            'email' => ['required', 'email'],
            'password' => ['required'],
        ]);
        if ($errors !== []) {
            return $errors;
        }

        $this->email = strtolower(trim((string) $this->body['email']));
        $this->password = (string) $this->body['password'];
        $this->remember_me = filter_var($this->body['remember_me'] ?? false, FILTER_VALIDATE_BOOL);
        $this->next = $this->sanitizeNextUrl($this->body['next'] ?? null);
        $this->context = is_array($this->body['context'] ?? null) ? $this->body['context'] : [];

        return [];
    }
}
