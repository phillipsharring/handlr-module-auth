<?php

declare(strict_types=1);

use Handlr\Authentication\CurrentUser;
use Handlr\Module\Auth\CheckBlockedPipe;
use Handlr\Module\Auth\Login\PostLoginAttempt;
use Handlr\Module\Auth\Logout\GetLogout;
use Handlr\Module\Auth\RememberMe\AuthCookies;
use Handlr\Module\Auth\RememberMe\RememberMePipe;

function rememberedToken(object $test): string
{
    $response = $test->runPipe(PostLoginAttempt::class, $test->request('POST', '/api/auth/login', body: [
        'email' => 'ada@example.test',
        'password' => 'correct horse',
        'remember_me' => true,
    ]));
    $test->session()->destroy();

    return $response->getCookie(AuthCookies::REMEMBER)->value;
}

it('signs a returning browser in from its remember-me cookie', function () {
    $user = $this->makeUser();
    $token = rememberedToken($this);

    $response = $this->runPipe(RememberMePipe::class, $this->request(cookies: [AuthCookies::REMEMBER => $token]));

    expect($this->session()->get('user_id'))->toBe($user->id);
    expect($response->getCookie(AuthCookies::REMEMBER))->toBeNull();
});

it('leaves an existing session alone', function () {
    $this->makeUser();
    $token = rememberedToken($this);
    $this->session()->set('user_id', 'someone-else');

    $this->runPipe(RememberMePipe::class, $this->request(cookies: [AuthCookies::REMEMBER => $token]));

    expect($this->session()->get('user_id'))->toBe('someone-else');
});

it('drops a cookie it does not recognise', function () {
    $response = $this->runPipe(RememberMePipe::class, $this->request(cookies: [AuthCookies::REMEMBER => 'stale']));

    expect($this->session()->has('user_id'))->toBeFalse();
    expect($response->getCookie(AuthCookies::REMEMBER)?->expires)->toBe(1);
});

it('drops the cookie of an account blocked since', function () {
    $user = $this->makeUser();
    $token = rememberedToken($this);
    $user->blocked_at = '2026-01-01 00:00:00';
    $this->users()->update($user);

    $response = $this->runPipe(RememberMePipe::class, $this->request(cookies: [AuthCookies::REMEMBER => $token]));

    expect($this->session()->has('user_id'))->toBeFalse();
    expect($response->getCookie(AuthCookies::REMEMBER)?->value)->toBe('');
});

it('logs out: ends the session, forgets the token, clears the cookie', function () {
    $user = $this->makeUser();
    rememberedToken($this);
    $this->session()->set('user_id', $user->id);

    $response = $this->runPipe(GetLogout::class, $this->request('GET', '/api/auth/logout'));

    expect($this->statusOf($response))->toBe(200);
    expect($this->session()->wasDestroyed())->toBeTrue();
    expect($response->getCookie(AuthCookies::REMEMBER)?->value)->toBe('');
    expect($this->freshUser($user)->remember_token)->toBeNull();
});

it('logs out cleanly when nobody was signed in', function () {
    expect($this->statusOf($this->runPipe(GetLogout::class, $this->request('GET', '/api/auth/logout'))))->toBe(200);
});

it('ends the session of an account blocked while signed in', function () {
    $user = $this->makeUser();
    $this->actingAs($user->id);
    $reached = false;
    $next = function ($req, $res) use (&$reached) {
        $reached = true;

        return $res;
    };

    $this->runPipe(CheckBlockedPipe::class, $this->request(), next: $next);
    expect($reached)->toBeTrue();

    $user->blocked_at = '2026-01-01 00:00:00';
    $this->users()->update($user);
    $reached = false;
    $response = $this->runPipe(CheckBlockedPipe::class, $this->request(), next: $next);

    expect($reached)->toBeFalse();
    expect($this->statusOf($response))->toBe(401);
    expect($this->session()->wasDestroyed())->toBeTrue();
    expect($this->container()->get(CurrentUser::class)->isAuthenticated())->toBeFalse();
});
