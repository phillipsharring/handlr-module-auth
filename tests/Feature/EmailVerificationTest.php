<?php

declare(strict_types=1);

use Handlr\Module\Auth\EmailVerification\GetVerifyEmail;
use Handlr\Module\Auth\EmailVerification\PostResendVerification;
use Handlr\Module\Auth\Profile\PatchUpdateEmail;

function verify(object $test, string $token): Handlr\Core\Response
{
    return $test->runPipe(GetVerifyEmail::class, $test->request('GET', '/api/auth/verify-email', query: ['token' => $token]));
}

function resend(object $test): Handlr\Core\Response
{
    return $test->runPipe(PostResendVerification::class, $test->request('POST', '/api/auth/resend-verification'));
}

it('sends a link on request and verifies the address with it, once', function () {
    $user = $this->makeUser();
    $this->actingAs($user->id);

    expect($this->statusOf(resend($this)))->toBe(200);
    $token = $this->mailedToken('/verify-email/');

    expect($this->statusOf(verify($this, $token)))->toBe(200);
    expect($this->freshUser($user)->isVerified())->toBeTrue();
    expect($this->json(verify($this, $token))['message'])->toBe('This verification link has already been used.');
});

it('tells a verified account so, and sends nothing', function () {
    $user = $this->makeUser(['email_verified_at' => '2026-01-01 00:00:00']);
    $this->actingAs($user->id);

    $response = resend($this);

    expect($this->json($response)['meta']['already_verified'])->toBeTrue();
    expect($this->mailedToken('/verify-email/'))->toBeNull();
});

it('answers 429 with the reason when asked again too soon', function () {
    $user = $this->makeUser();
    $this->actingAs($user->id);
    resend($this);

    $again = resend($this);

    expect($this->statusOf($again))->toBe(429);
    expect($this->json($again)['message'])->toContain('We just sent one');
});

it('refuses a missing, unknown or expired link', function () {
    $user = $this->makeUser();
    $this->actingAs($user->id);
    resend($this);
    $token = $this->mailedToken('/verify-email/');
    $this->db()->execute('UPDATE `email_verification_tokens` SET `expires_at` = NOW() - INTERVAL 1 MINUTE');

    expect($this->json(verify($this, ''))['message'])->toBe('Missing verification token.');
    expect($this->json(verify($this, str_repeat('b', 64)))['message'])->toBe('This verification link is invalid.');
    expect($this->json(verify($this, $token))['message'])->toContain('expired');
});

it('revokes links mailed to an old address when the address changes', function () {
    $user = $this->makeUser(['email_verified_at' => '2026-01-01 00:00:00']);
    $this->actingAs($user->id);
    $this->db()->execute('UPDATE `users` SET `email_verified_at` = NULL');
    resend($this);
    $oldLink = $this->mailedToken('/verify-email/');
    $this->db()->execute('DELETE FROM `mail_sends`');

    $response = $this->runPipe(PatchUpdateEmail::class, $this->request('PATCH', '/api/profile/email', body: [
        'email' => 'ada@new.example.test',
        'current_password' => 'correct horse',
    ]));

    expect($this->json($response)['status'])->toBe('warning');
    $newLink = $this->mailedToken('/verify-email/');
    expect($newLink)->not->toBe($oldLink);
    expect($this->json(verify($this, $oldLink))['message'])->toBe('This verification link is invalid.');
    expect($this->statusOf(verify($this, $newLink)))->toBe(200);
});
