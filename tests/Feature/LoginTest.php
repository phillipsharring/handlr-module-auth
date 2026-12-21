<?php

declare(strict_types=1);

use Handlr\Core\Response;
use Handlr\Module\Auth\Login\PostLoginAttempt;
use Handlr\Module\Auth\RememberMe\AuthCookies;
use Handlr\Module\Auth\Tokens;

function login(object $test, string $email = 'ada@example.test', string $password = 'correct horse', array $extra = [], array $server = []): Response
{
    return $test->runPipe(PostLoginAttempt::class, $test->request('POST', '/api/auth/login', body: [
        'email' => $email,
        'password' => $password,
        ...$extra,
    ], server: $server));
}

it('signs in, rotating the session and stamping last_login_at', function () {
    $user = $this->makeUser();

    $response = login($this, 'ADA@example.test');

    expect($this->statusOf($response))->toBe(200);
    expect($this->json($response)['meta']['redirect'])->toBe('/');
    expect($this->session()->get('user_id'))->toBe($user->id);
    expect($this->session()->regenerations())->toBe(1);
    expect($this->freshUser($user)->last_login_at)->not->toBeNull();
    expect($response->getCookie(AuthCookies::REMEMBER))->toBeNull();
});

it('says the same thing for a wrong password and an unknown address', function () {
    $this->makeUser();

    $wrong = login($this, password: 'wrong horse');
    $unknown = login($this, 'nobody@example.test');

    expect($this->statusOf($wrong))->toBe(422);
    expect($this->json($wrong)['message'])->toBe('Invalid email or password.');
    expect($this->json($unknown)['message'])->toBe('Invalid email or password.');
    expect($this->session()->has('user_id'))->toBeFalse();
});

it('refuses a blocked account', function () {
    $this->makeUser(['blocked_at' => '2026-01-01 00:00:00']);

    $response = login($this);

    expect($this->json($response)['message'])->toBe('This account has been blocked.');
    expect($this->session()->has('user_id'))->toBeFalse();
});

it('sets a remember-me cookie when asked, storing only the token hash', function () {
    $user = $this->makeUser();

    $response = login($this, extra: ['remember_me' => true]);
    $cookie = $response->getCookie(AuthCookies::REMEMBER);

    expect($cookie->httpOnly)->toBeTrue();
    expect($cookie->secure)->toBeFalse(); // testing; Secure everywhere else
    expect($cookie->expires)->toBeGreaterThan(time() + 29 * 86400);
    expect($this->freshUser($user)->remember_token)->toBe($this->container()->get(Tokens::class)->hash($cookie->value));
});

it('stops a password being guessed: after 10 failures, even the right one waits', function () {
    $this->makeUser();
    foreach (range(1, 10) as $_) {
        login($this, password: 'guess');
    }

    $response = login($this);

    expect($this->statusOf($response))->toBe(429);
    expect($this->json($response)['message'])->toContain('Too many sign-in attempts');
    expect($this->session()->has('user_id'))->toBeFalse();
});

it('throttles an address with no account the same way, so the limit reveals nothing', function () {
    foreach (range(1, 10) as $_) {
        login($this, 'nobody@example.test', 'guess');
    }

    expect($this->statusOf(login($this, 'nobody@example.test', 'guess')))->toBe(429);
});

it('limits one IP across many addresses, more loosely', function () {
    $this->withConfig(['auth.login_throttle.per_ip' => 3]);
    $this->makeUser();
    foreach (['a', 'b', 'c'] as $who) {
        login($this, "{$who}@example.test", 'guess', server: ['REMOTE_ADDR' => '198.51.100.7']);
    }

    expect($this->statusOf(login($this, server: ['REMOTE_ADDR' => '198.51.100.7'])))->toBe(429);
    expect($this->statusOf(login($this, server: ['REMOTE_ADDR' => '198.51.100.8'])))->toBe(200);
});

it('goes to a safe `next` after login', function () {
    $this->makeUser();

    expect($this->json(login($this, extra: ['next' => '/lists/42/']))['meta']['redirect'])->toBe('/lists/42/');
    expect($this->json(login($this, extra: ['next' => '//evil.test']))['meta']['redirect'])->toBe('/');
});
