<?php

declare(strict_types=1);

use Handlr\Module\Auth\NextUrl;

$sanitizer = new class {
    use NextUrl;

    public function __invoke(mixed $value): ?string
    {
        return $this->sanitizeNextUrl($value);
    }
};

it('keeps a relative path on this site', function () use ($sanitizer) {
    expect($sanitizer('/invitation/abc/?x=1'))->toBe('/invitation/abc/?x=1');
});

it('drops anything that could leave the site', function (mixed $next) use ($sanitizer) {
    expect($sanitizer($next))->toBeNull();
})->with([
    'full url' => 'https://evil.test/',
    'protocol-relative' => '//evil.test/',
    'backslash' => '/\\evil.test',
    'scheme inside' => '/redirect?to=https://evil.test',
    'no leading slash' => 'evil.test',
    'header injection' => "/a\r\nSet-Cookie: x=1",
    'empty' => '',
    'not a string' => [['/a']],
    'too long' => '/' . str_repeat('a', 600),
]);
