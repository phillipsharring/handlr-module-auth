<?php

declare(strict_types=1);

use Handlr\Module\Auth\PasswordReset\PostForgotPassword;
use Handlr\Module\Auth\PasswordReset\PostResetPassword;
use Handlr\Module\Auth\Tokens;

function forgot(object $test, string $email = 'ada@example.test'): Handlr\Core\Response
{
    return $test->runPipe(PostForgotPassword::class, $test->request('POST', '/api/auth/forgot-password', body: ['email' => $email]));
}

function resetPassword(object $test, string $token, string $password = 'new horse battery'): Handlr\Core\Response
{
    return $test->runPipe(PostResetPassword::class, $test->request('POST', '/api/auth/reset-password', body: [
        'token' => $token,
        'password' => $password,
        'password_confirmation' => $password,
    ]));
}

it('mails a reset link, storing only its hash', function () {
    $user = $this->makeUser();

    $response = forgot($this);
    $token = $this->mailedToken('/reset-password/');

    expect($this->statusOf($response))->toBe(200);
    expect($token)->not->toBeNull();
    expect($this->mailLog->text())->toContain('http://app.test/reset-password/?token=');
    $stored = $this->db()->execute('SELECT `token` FROM `password_reset_tokens`')->fetchColumn();
    expect($stored)->toBe($this->container()->get(Tokens::class)->hash($token));
});

it('answers the same for an address with no account, and mails nothing', function () {
    $response = forgot($this, 'nobody@example.test');

    expect($this->json($response)['message'])->toBe('If that email is registered, a reset link has been sent.');
    expect($this->mailedToken('/reset-password/'))->toBeNull();
});

it('sends at most one link per two minutes, still saying ok', function () {
    $this->makeUser();
    forgot($this);
    $first = $this->mailedToken('/reset-password/');

    $again = forgot($this);

    expect($this->statusOf($again))->toBe(200);
    expect($this->mailedToken('/reset-password/'))->toBe($first);
});

it('resets the password once, ending remember-me everywhere', function () {
    $user = $this->makeUser(['remember_token' => 'somehash']);
    forgot($this);
    $token = $this->mailedToken('/reset-password/');

    expect($this->statusOf(resetPassword($this, $token)))->toBe(200);
    $fresh = $this->freshUser($user);
    expect(password_verify('new horse battery', $fresh->password))->toBeTrue();
    expect($fresh->remember_token)->toBeNull();

    $again = resetPassword($this, $token, 'another password');
    expect($this->json($again)['message'])->toBe('This reset link has already been used.');
});

it('refuses an unknown or expired link', function () {
    $user = $this->makeUser();
    expect($this->json(resetPassword($this, str_repeat('a', 64)))['message'])->toBe('This reset link is invalid.');

    forgot($this);
    $token = $this->mailedToken('/reset-password/');
    $this->db()->execute('UPDATE `password_reset_tokens` SET `expires_at` = NOW() - INTERVAL 1 MINUTE');

    expect($this->json(resetPassword($this, $token))['message'])->toContain('expired');
    expect(password_verify('correct horse', $this->freshUser($user)->password))->toBeTrue();
});
