<?php

declare(strict_types=1);

namespace Handlr\Module\Auth\EmailVerification;

use Handlr\Validation\ValidatedInput;

class VerifyEmailInput extends ValidatedInput
{
    public string $token = '';

    public function validate(): array
    {
        $errors = $this->runValidation(['token' => ['required', 'string|trim']]);
        if ($errors === []) {
            $this->token = (string) $this->sanitized('token');
        }

        return $errors;
    }
}
