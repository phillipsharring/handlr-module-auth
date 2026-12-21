<?php

declare(strict_types=1);

use Handlr\Config\Config;
use Handlr\Module\Auth\AuthConfig;
use Handlr\Module\Auth\Users\UserRecord;

function authConfig(array $auth): AuthConfig
{
    $config = new Config(new Adbar\Dot());
    $config->load(['auth' => $auth]);

    return new AuthConfig($config);
}

it('falls back to the defaults for anything the app leaves out', function () {
    $config = authConfig([]);

    expect($config->redirectAfterLogin())->toBe('/');
    expect($config->rememberDays())->toBe(30);
    expect($config->usernameRequired())->toBeTrue();
    expect($config->loginThrottle('per_email'))->toBe(10);
    expect($config->view('verify_email'))->toBe('emails/verify-email');
    expect($config->userRecord())->toBe(UserRecord::class);
});

it('takes numbers written as strings, as .env gives them', function () {
    expect(authConfig(['remember_days' => '14'])->rememberDays())->toBe(14);
});

it('fails loud on a setting of the wrong type, or one that does not exist', function (Closure $read, string $message) {
    expect($read)->toThrow(InvalidArgumentException::class, $message);
})->with([
    'bool as string' => [fn() => authConfig(['signup' => ['turnstile' => 'yes']])->turnstileOnSignup(), 'auth.signup.turnstile must be true or false'],
    'not a number' => [fn() => authConfig(['remember_days' => 'thirty'])->rememberDays(), 'auth.remember_days must be a whole number'],
    'user record' => [fn() => authConfig(['user_record' => stdClass::class])->userRecord(), 'auth.user_record must be UserRecord'],
    'event cookies' => [fn() => authConfig(['event_cookies' => 'anon'])->eventCookies(), 'auth.event_cookies must be a list'],
    'unknown check' => [fn() => authConfig([])->check('nope'), "Unknown auth setting 'auth.checks.nope'"],
]);
