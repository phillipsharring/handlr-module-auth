<?php

declare(strict_types=1);

namespace Handlr\Module\Auth;

use Handlr\Config\Config;
use Handlr\Module\Auth\Users\UserRecord;
use InvalidArgumentException;

/**
 * The module's settings, read from `auth.*` in the app's config. DEFAULTS is
 * also what AuthServiceProvider::configDefaults() returns, so an app overrides
 * any one key and keeps the rest.
 *
 * Switches are maps of name => bool rather than lists of names, because config
 * defaults merge key by key: a list in the app's config can't remove an entry
 * from a list default.
 */
final class AuthConfig
{
    public const DEFAULTS = [
        // Where the browser goes after signing in or up, when the form didn't
        // carry a `next` of its own.
        'redirect_after_login' => '/',
        'redirect_after_signup' => '/',
        'remember_days' => 30,
        'signup' => [
            'username_required' => true,
            // Mail a verification link as soon as an account is made. An app
            // whose signup form attracts bots can turn this off and let the
            // person ask for the link once signed in (POST /api/auth/send-verification).
            'send_verification' => true,
            'turnstile' => false,
        ],
        'forgot_password' => [
            'turnstile' => false,
        ],
        // Optional checks on an email address (signup and email changes) and
        // on a username.
        'checks' => [
            'disposable_email' => true,
            'dot_padded_gmail' => true,
            'reserved_usernames' => true,
        ],
        // Usernames refused on top of the module's own list.
        'reserved_usernames' => [],
        'login_throttle' => [
            'per_email' => 10,
            'per_ip' => 50,
            'window_minutes' => 15,
        ],
        // Verification and password-reset mail, per account.
        'mail_throttle' => [
            'min_interval_seconds' => 120,
            'daily_limit' => 5,
        ],
        'password_reset_minutes' => 60,
        'verification_hours' => 24,
        // Email templates, in the app's resources/views. See README for the
        // variables each one gets.
        'views' => [
            'verify_email' => 'emails/verify-email',
            'password_reset' => 'emails/password-reset',
        ],
        // Cookies the sign-in pipes hand to listeners: on signup and login each
        // one present is copied into the event's `context` and then cleared,
        // since it has been handed over. For a visitor's anonymous work that
        // should follow them into their account.
        'event_cookies' => [],
        // An app with typed access to its own user columns extends UserRecord
        // and names its class here.
        'user_record' => UserRecord::class,
    ];

    public function __construct(private readonly Config $config) {}

    public function redirectAfterLogin(): string
    {
        return $this->string('redirect_after_login');
    }

    public function redirectAfterSignup(): string
    {
        return $this->string('redirect_after_signup');
    }

    public function rememberDays(): int
    {
        return $this->int('remember_days');
    }

    public function usernameRequired(): bool
    {
        return $this->bool('signup.username_required');
    }

    public function sendVerificationOnSignup(): bool
    {
        return $this->bool('signup.send_verification');
    }

    public function turnstileOnSignup(): bool
    {
        return $this->bool('signup.turnstile');
    }

    public function turnstileOnForgotPassword(): bool
    {
        return $this->bool('forgot_password.turnstile');
    }

    public function check(string $name): bool
    {
        return $this->bool("checks.{$name}");
    }

    /** @return list<string> */
    public function extraReservedUsernames(): array
    {
        $names = $this->config->get('auth.reserved_usernames', []);
        if (!is_array($names)) {
            throw new InvalidArgumentException('auth.reserved_usernames must be a list of names.');
        }

        return array_values(array_map(static fn($name): string => strtolower(trim((string) $name)), $names));
    }

    /** @return list<string> */
    public function eventCookies(): array
    {
        $names = $this->config->get('auth.event_cookies', []);
        if (!is_array($names) || !array_is_list($names)) {
            throw new InvalidArgumentException('auth.event_cookies must be a list of cookie names.');
        }

        return array_map(static fn($name): string => (string) $name, $names);
    }

    public function loginThrottle(string $key): int
    {
        return $this->int("login_throttle.{$key}");
    }

    public function mailThrottle(string $key): int
    {
        return $this->int("mail_throttle.{$key}");
    }

    public function passwordResetMinutes(): int
    {
        return $this->int('password_reset_minutes');
    }

    public function verificationHours(): int
    {
        return $this->int('verification_hours');
    }

    public function view(string $name): string
    {
        return $this->string("views.{$name}");
    }

    /** @return class-string<UserRecord> */
    public function userRecord(): string
    {
        $class = $this->string('user_record');
        if ($class !== UserRecord::class && !is_subclass_of($class, UserRecord::class)) {
            throw new InvalidArgumentException("auth.user_record must be UserRecord or a subclass of it; got '{$class}'.");
        }

        return $class;
    }

    /** The app's public URL, for links in email, without a trailing slash. */
    public function appUrl(): string
    {
        return rtrim((string) $this->config->get('app.url', ''), '/');
    }

    public function appName(): string
    {
        return (string) $this->config->get('app.name', '');
    }

    private function value(string $key): mixed
    {
        $value = $this->config->get("auth.{$key}");
        if ($value !== null) {
            return $value;
        }

        $default = self::DEFAULTS;
        foreach (explode('.', $key) as $part) {
            $default = $default[$part] ?? throw new InvalidArgumentException("Unknown auth setting 'auth.{$key}'.");
        }

        return $default;
    }

    private function string(string $key): string
    {
        $value = $this->value($key);
        if (!is_string($value)) {
            throw new InvalidArgumentException("auth.{$key} must be a string.");
        }

        return $value;
    }

    private function int(string $key): int
    {
        $value = $this->value($key);
        if (is_int($value)) {
            return $value;
        }
        if (is_string($value) && ctype_digit($value)) {
            return (int) $value;
        }

        throw new InvalidArgumentException("auth.{$key} must be a whole number.");
    }

    private function bool(string $key): bool
    {
        $value = $this->value($key);
        if (!is_bool($value)) {
            throw new InvalidArgumentException("auth.{$key} must be true or false.");
        }

        return $value;
    }
}
