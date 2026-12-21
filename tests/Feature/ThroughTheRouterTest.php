<?php

declare(strict_types=1);

use Handlr\Authentication\CurrentUser;
use Handlr\Core\Kernel;
use Handlr\Core\Request;
use Handlr\Core\Response;
use Handlr\Core\Routes\Router;

/**
 * The module's routes, dispatched through the fixture app's real pipe stacks
 * (session, remember-me, current user, blocking, CSRF, login), the way a
 * browser meets them. The other tests call the pipes directly.
 */

beforeEach(function () {
    $this->router = new Router($this->container());
    new Kernel($this->container(), $this->router, HANDLR_APP_ROOT);
    $this->csrf = null;
});

function send(object $test, string $method, string $uri, array $body = [], array $query = []): Response
{
    // A new request: in production a new process, with nobody signed in yet.
    $test->container()->get(CurrentUser::class)->clear();
    $headers = $test->csrf !== null ? ['X-CSRF-Token' => $test->csrf] : [];
    $response = $test->router->dispatch($test->request($method, $uri, body: $body, headers: $headers, query: $query), new Response());
    $test->csrf = $response->getHeader('X-CSRF-Token') ?? $test->csrf;

    return $response;
}

it('serves the whole sign-in round trip', function () {
    expect($this->json(send($this, 'GET', '/api/auth/me'))['data'])->toBe(['authenticated' => false]);
    expect($this->csrf)->not->toBeNull();

    $signup = send($this, 'POST', '/api/auth/signup', [
        'username' => 'ada',
        'email' => 'ada@example.test',
        'password' => 'correct horse',
        'password_confirmation' => 'correct horse',
    ]);
    expect($this->statusOf($signup))->toBe(200);

    expect($this->json(send($this, 'GET', '/api/auth/me'))['data']['user']['username'])->toBe('ada');
    expect($this->json(send($this, 'GET', '/api/profile'))['data']['email'])->toBe('ada@example.test');
    expect($this->statusOf(send($this, 'PATCH', '/api/profile/name', ['name' => 'Ada Lovelace'])))->toBe(200);

    expect($this->statusOf(send($this, 'GET', '/api/auth/logout')))->toBe(200);
    expect($this->json(send($this, 'GET', '/api/auth/me'))['data'])->toBe(['authenticated' => false]);
});

it('keeps the profile behind login', function () {
    expect($this->statusOf(send($this, 'GET', '/api/profile')))->toBe(401);
});

it('refuses a state change without the CSRF token', function () {
    send($this, 'GET', '/api/auth/me');
    $this->csrf = 'wrong';

    expect($this->statusOf(send($this, 'POST', '/api/auth/login', ['email' => 'ada@example.test', 'password' => 'x'])))->toBe(403);
});

it('answers the public config and the verify link without a session token', function () {
    expect($this->statusOf(send($this, 'GET', '/api/config/public')))->toBe(200);
    expect($this->statusOf(send($this, 'GET', '/api/auth/verify-email', query: ['token' => str_repeat('c', 64)])))->toBe(422);
});
