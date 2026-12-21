<?php

declare(strict_types=1);

namespace Handlr\Module\Auth\Signup;

final class NoSignupAttributes implements SignupAttributes
{
    public function attributes(SignupInput $input): array
    {
        return [];
    }
}
