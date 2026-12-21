<?php

declare(strict_types=1);

namespace Handlr\Module\Auth\PasswordReset;

use Handlr\Validation\ValidatedInput;

class ResetPasswordInput extends ValidatedInput
{
    public string $token = '';
    public string $password = '';

    public function validate(): array
    {
        $errors = $this->runValidation([
            'token' => ['required', 'string|trim'],
            'password' => ['required', 'string|min:8,max:255', 'confirmed'],
        ]);
        if ($errors === []) {
            $this->token = (string) $this->sanitized('token');
            $this->password = (string) $this->body['password'];
        }

        return $errors;
    }
}
