<?php

declare(strict_types=1);

namespace Handlr\Module\Auth\Rules;

use Handlr\Module\Auth\AuthConfig;
use Handlr\Preconditions\Violation;

/**
 * Every EmailRule that applies, run in order; the first refusal wins.
 *
 * An app with rules of its own extends this and adds them in extraRules(),
 * then binds its class in place of this one.
 */
class EmailRules
{
    public function __construct(
        private readonly AuthConfig $config,
        private readonly DisposableEmailDomains $disposable,
        private readonly DotPaddedGmail $dotPaddedGmail,
    ) {}

    public function check(string $email): ?Violation
    {
        foreach ($this->rules() as $rule) {
            $violation = $rule->check($email);
            if ($violation !== null) {
                return $violation;
            }
        }

        return null;
    }

    /** @return list<EmailRule> */
    protected function extraRules(): array
    {
        return [];
    }

    /** @return list<EmailRule> */
    private function rules(): array
    {
        $rules = [];
        if ($this->config->check('disposable_email')) {
            $rules[] = $this->disposable;
        }
        if ($this->config->check('dot_padded_gmail')) {
            $rules[] = $this->dotPaddedGmail;
        }

        return [...$rules, ...$this->extraRules()];
    }
}
