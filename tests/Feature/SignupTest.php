<?php

declare(strict_types=1);

use Handlr\Module\Auth\Events\UserSignedUpEvent;
use Handlr\Module\Auth\Validation\Rules\NotDisposableRule;
use Handlr\Module\Auth\Validation\Rules\NotDotPaddedGmailRule;
use Handlr\Module\Auth\Validation\Rules\NotReservedRule;
use Handlr\Module\Auth\Validation\Rules\UsernameRule;
use Handlr\Module\Auth\Signup\PostSignup;
use Handlr\Module\Auth\Signup\SignupAttributes;
use Handlr\Module\Auth\Signup\SignupInput;
use Handlr\Core\EventManager;
use Handlr\Handlers\Handler;
use Handlr\Handlers\HandlerInput;
use Handlr\Handlers\HandlerResult;

function signupBody(array $overrides = []): array
{
    return [
        'username' => 'ada',
        'email' => 'Ada@Example.test',
        'password' => 'correct horse',
        'password_confirmation' => 'correct horse',
        ...$overrides,
    ];
}

function signup(object $test, array $overrides = [], array $cookies = [], array $server = []): Handlr\Core\Response
{
    return $test->runPipe(PostSignup::class, $test->request('POST', '/api/auth/signup', body: signupBody($overrides), cookies: $cookies, server: $server));
}

it('makes the account and signs it in, rotating the session', function () {
    $response = signup($this, server: ['REMOTE_ADDR' => '203.0.113.9']);

    expect($this->statusOf($response))->toBe(200);
    expect($this->json($response)['meta']['redirect'])->toBe('/');

    $user = $this->users()->findByEmail('ada@example.test');
    expect($user->email)->toBe('ada@example.test');
    expect($user->username)->toBe('ada');
    expect($user->name)->toBe('ada');
    expect($user->signup_ip)->toBe('203.0.113.9');
    expect(password_verify('correct horse', $user->password))->toBeTrue();
    expect($this->session()->get('user_id'))->toBe($user->id);
    expect($this->session()->regenerations())->toBe(1);
});

it('mails a verification link straight away, unless the app turns that off', function () {
    signup($this);
    expect($this->mailedToken('/verify-email/'))->not->toBeNull();

    $this->withConfig(['auth.signup.send_verification' => false]);
    signup($this, ['username' => 'grace', 'email' => 'grace@example.test']);
    expect($this->mailedToken('/verify-email/'))->toBeNull();
});

it('goes to a safe `next` after signup, and to the default for anything else', function () {
    expect($this->json(signup($this, ['next' => '/invitation/abc/']))['meta']['redirect'])->toBe('/invitation/abc/');

    $this->withConfig(['auth.redirect_after_signup' => '/start/']);
    foreach (['https://evil.test/', '//evil.test/', "/a\r\nb", 'relative'] as $i => $next) {
        $body = ['username' => "user{$i}", 'email' => "u{$i}@example.test", 'next' => $next];
        expect($this->json(signup($this, $body))['meta']['redirect'])->toBe('/start/');
    }
});

it('refuses a taken email or username, as field errors', function () {
    signup($this);
    $this->session()->destroy();

    $taken = signup($this, ['username' => 'other']);
    expect($this->statusOf($taken))->toBe(422);
    expect($this->json($taken)['errors'])->toHaveKey('email');

    $username = signup($this, ['email' => 'other@example.test']);
    expect($this->json($username)['errors'])->toBe(['username' => 'This username is already taken.']);
});

it('refuses reserved and malformed usernames', function () {
    expect($this->json(signup($this, ['username' => 'Admin']))['errors'])->toBe(['username' => 'This username is not available.']);
    expect($this->json(signup($this, ['username' => 'ada lovelace']))['errors']['username'])->toContain('letters, numbers');

    $this->withConfig(['auth.reserved_usernames' => ['ada']]);
    expect($this->json(signup($this))['errors'])->toBe(['username' => 'This username is not available.']);
});

it('validates the form', function () {
    $errors = $this->json(signup($this, ['email' => 'nope', 'password' => 'short', 'password_confirmation' => 'short']))['errors'];

    expect($errors)->toHaveKeys(['email', 'password']);
    expect($this->users()->findByEmail('nope'))->toBeNull();
});

it('applies the email rules, each switchable', function () {
    expect($this->json(signup($this, ['email' => 'x@mailinator.com']))['errors'])->toBe(['email' => NotDisposableRule::MESSAGE]);
    expect($this->json(signup($this, ['email' => 'a.d.a.l@gmail.com']))['errors'])->toBe(['email' => NotDotPaddedGmailRule::MESSAGE]);

    $this->withConfig(['auth.checks.disposable_email' => false, 'auth.checks.dot_padded_gmail' => false]);
    expect($this->statusOf(signup($this, ['email' => 'x@mailinator.com'])))->toBe(200);
    $this->session()->destroy();
    expect($this->statusOf(signup($this, ['username' => 'grace', 'email' => 'a.d.a.l@gmail.com'])))->toBe(200);
});

it('checks the username\'s shape and the reserved names, app extras included', function () {
    expect($this->json(signup($this, ['username' => 'ada lovelace']))['errors'])->toBe(['username' => UsernameRule::MESSAGE]);
    expect($this->json(signup($this, ['username' => 'Admin']))['errors'])->toBe(['username' => NotReservedRule::MESSAGE]);

    $this->withConfig(['auth.reserved_usernames' => ['Lists']]);
    expect($this->json(signup($this, ['username' => 'lists']))['errors'])->toBe(['username' => NotReservedRule::MESSAGE]);

    $this->withConfig(['auth.checks.reserved_usernames' => false]);
    expect($this->statusOf(signup($this, ['username' => 'admin'])))->toBe(200);
});

it('lets an app make the username optional', function () {
    $this->withConfig(['auth.signup.username_required' => false]);

    $response = signup($this, ['username' => '', 'name' => 'Ada Lovelace']);

    expect($this->statusOf($response))->toBe(200);
    $user = $this->users()->findByEmail('ada@example.test');
    expect($user->username)->toBeNull();
    expect($user->name)->toBe('Ada Lovelace');
});

it('stores the extra columns an app returns from SignupAttributes', function () {
    $this->container()->bind(SignupAttributes::class, new class implements SignupAttributes {
        public function attributes(SignupInput $input): array
        {
            return ['utm_source' => $input->submitted['utm_source'] ?? null];
        }
    });

    signup($this, ['utm_source' => 'newsletter']);

    expect($this->users()->findByEmail('ada@example.test')->utm_source)->toBe('newsletter');
});

it('refuses SignupAttributes that try to set a column the module owns', function () {
    $this->container()->bind(SignupAttributes::class, new class implements SignupAttributes {
        public function attributes(SignupInput $input): array
        {
            return ['email_verified_at' => '2026-01-01 00:00:00'];
        }
    });

    signup($this);
})->throws(LogicException::class, 'columns the auth module owns: email_verified_at');

it('hands the cookies named in auth.event_cookies to listeners, then clears them', function () {
    $this->withConfig(['auth.event_cookies' => ['anon_token']]);
    $seen = new ArrayObject();
    $this->container()->get(EventManager::class)->register(UserSignedUpEvent::NAME, new class ($seen) implements Handler {
        public function __construct(private ArrayObject $seen) {}

        public function handle(HandlerInput $input): ?HandlerResult
        {
            $this->seen['context'] = $input->context;

            return null;
        }
    });

    $response = signup($this, cookies: ['anon_token' => 'abc123', 'other' => 'x']);

    expect($seen['context'])->toBe(['anon_token' => 'abc123']);
    expect($response->getCookie('anon_token')?->expires)->toBe(1);
    expect($response->getCookie('other'))->toBeNull();
});
