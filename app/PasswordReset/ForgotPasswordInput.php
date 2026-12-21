<?php

declare(strict_types=1);

namespace Handlr\Module\Auth\PasswordReset;

use Handlr\Validation\ValidatedInput;

class ForgotPasswordInput extends ValidatedInput
{
    public string $email = '';

    public function validate(): array
    {
        $errors = $this->runValidation(['email' => ['required', 'email']]);
        if ($errors === []) {
            $this->email = strtolower(trim((string) $this->body['email']));
        }

        return $errors;
    }
}
