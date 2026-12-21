<?php

declare(strict_types=1);

use Handlr\Config\Config;
use Handlr\Config\Environment;
use Handlr\Module\Auth\Turnstile\TurnstileVerifier;
use Tests\MemoryLogger;

function turnstile(string $env, string $secret, ?bool $cloudflareSays = null): TurnstileVerifier
{
    $config = new Config(new Adbar\Dot());
    $config->load(['app' => ['env' => $env], 'turnstile' => ['secret_key' => $secret]]);

    return new class ($config, new Environment($config), new MemoryLogger(), $cloudflareSays) extends TurnstileVerifier {
        public ?array $sent = null;

        public function __construct(Config $c, Environment $e, MemoryLogger $l, private readonly ?bool $answer)
        {
            parent::__construct($c, $e, $l);
        }

        protected function siteverify(array $fields): bool
        {
            $this->sent = $fields;

            return $this->answer ?? throw new LogicException('No call to Cloudflare expected.');
        }
    };
}

it('lets local and testing run without a secret', function () {
    expect(turnstile('local', '')->verify(null))->toBeTrue();
    expect(turnstile('testing', '')->verify(null))->toBeTrue();
});

it('refuses everywhere else when the secret is missing, rather than switching off', function () {
    expect(turnstile('production', '')->verify('token'))->toBeFalse();
    expect(turnstile('staging', '')->verify('token'))->toBeFalse();
});

it('refuses a missing token without asking Cloudflare', function () {
    expect(turnstile('production', 'secret')->verify('  '))->toBeFalse();
});

it('asks Cloudflare, with the client IP, and goes by its answer', function () {
    $yes = turnstile('production', 'secret', true);
    expect($yes->verify('token', '203.0.113.9'))->toBeTrue();
    expect($yes->sent)->toBe(['secret' => 'secret', 'response' => 'token', 'remoteip' => '203.0.113.9']);

    expect(turnstile('production', 'secret', false)->verify('token'))->toBeFalse();
});
