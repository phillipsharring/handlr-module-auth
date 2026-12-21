<?php

declare(strict_types=1);

namespace Handlr\Module\Auth\Signup;

/**
 * Extra columns for a new `users` row, for an app that stores more at signup
 * (attribution, a trial end date). Bind your own in place of
 * NoSignupAttributes.
 *
 * Gets the validated input, which carries everything the form posted
 * (`submitted`) and the client's IP. Return column => value. The module's own
 * columns (name, username, email, password, signup_ip) can't be set here.
 */
interface SignupAttributes
{
    /** @return array<string, scalar|null> */
    public function attributes(SignupInput $input): array;
}
