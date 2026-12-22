<?php

declare(strict_types=1);

use Handlr\Module\Auth\Profile\GetProfile;
use Handlr\Module\Auth\Profile\PatchUpdateEmail;
use Handlr\Module\Auth\Profile\PatchUpdateName;
use Handlr\Module\Auth\Profile\PatchUpdatePassword;
use Handlr\Module\Auth\Profile\PatchUpdateUsername;

function patchProfile(object $test, string $pipe, array $body): Handlr\Core\Response
{
    return $test->runPipe($pipe, $test->request('PATCH', '/api/profile', body: $body));
}

beforeEach(function () {
    $this->user = $this->makeUser(['username' => 'ada']);
    $this->actingAs($this->user->id);
});

it('shows the profile', function () {
    $data = $this->json($this->runPipe(GetProfile::class, $this->request()))['data'];

    expect($data)->toMatchArray(['name' => 'Ada', 'username' => 'ada', 'email' => 'ada@example.test', 'email_verified' => false]);
    expect($data)->not->toHaveKey('password');
});

it('changes the name', function () {
    expect($this->statusOf(patchProfile($this, PatchUpdateName::class, ['name' => 'Ada Lovelace'])))->toBe(200);
    expect($this->freshUser($this->user)->name)->toBe('Ada Lovelace');
});

it('changes the username, under the same rules as signup', function () {
    $this->makeUser(['email' => 'grace@example.test', 'username' => 'grace']);

    expect($this->json(patchProfile($this, PatchUpdateUsername::class, ['username' => 'grace']))['errors'])->toBe(['username' => 'This username is already taken.']);
    expect($this->json(patchProfile($this, PatchUpdateUsername::class, ['username' => 'root']))['errors'])->toBe(['username' => 'This username is not available.']);
    expect($this->statusOf(patchProfile($this, PatchUpdateUsername::class, ['username' => 'ada'])))->toBe(200);
    expect($this->statusOf(patchProfile($this, PatchUpdateUsername::class, ['username' => 'countess'])))->toBe(200);
    expect($this->freshUser($this->user)->username)->toBe('countess');
});

it('changes the password with the current one, ending remember-me', function () {
    $this->db()->execute("UPDATE `users` SET `remember_token` = 'somehash'");

    $wrong = patchProfile($this, PatchUpdatePassword::class, ['current_password' => 'nope', 'new_password' => 'new horse battery', 'new_password_confirmation' => 'new horse battery']);
    expect($this->json($wrong)['errors'])->toBe(['current_password' => 'Current password is incorrect.']);

    $ok = patchProfile($this, PatchUpdatePassword::class, ['current_password' => 'correct horse', 'new_password' => 'new horse battery', 'new_password_confirmation' => 'new horse battery']);
    expect($this->statusOf($ok))->toBe(200);
    $fresh = $this->freshUser($this->user);
    expect(password_verify('new horse battery', $fresh->password))->toBeTrue();
    expect($fresh->remember_token)->toBeNull();
});

it('changes the email: needs the password, un-verifies, refuses a taken address', function () {
    $this->db()->execute("UPDATE `users` SET `email_verified_at` = NOW()");
    $this->makeUser(['email' => 'grace@example.test']);

    expect($this->json(patchProfile($this, PatchUpdateEmail::class, ['email' => 'new@example.test', 'current_password' => 'nope']))['errors'])->toHaveKey('current_password');
    expect($this->json(patchProfile($this, PatchUpdateEmail::class, ['email' => 'grace@example.test', 'current_password' => 'correct horse']))['errors'])->toHaveKey('email');
    expect($this->json(patchProfile($this, PatchUpdateEmail::class, ['email' => 'x@mailinator.com', 'current_password' => 'correct horse']))['errors'])
        ->toBe(['email' => 'Please use a non-disposable email address.']);

    $same = patchProfile($this, PatchUpdateEmail::class, ['email' => 'ADA@example.test', 'current_password' => 'correct horse']);
    expect($this->json($same)['status'])->toBe('success');
    expect($this->freshUser($this->user)->isVerified())->toBeTrue();

    $changed = patchProfile($this, PatchUpdateEmail::class, ['email' => 'ada@new.example.test', 'current_password' => 'correct horse']);
    expect($this->json($changed)['status'])->toBe('warning');
    $fresh = $this->freshUser($this->user);
    expect($fresh->email)->toBe('ada@new.example.test');
    expect($fresh->isVerified())->toBeFalse();
});
