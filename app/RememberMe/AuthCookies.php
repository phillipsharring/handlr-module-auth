<?php

declare(strict_types=1);

namespace Handlr\Module\Auth\RememberMe;

use Handlr\Core\Cookies;
use Handlr\Core\Request;
use Handlr\Core\Response;
use Handlr\Module\Auth\AuthConfig;

/**
 * The remember-me cookie: its name, its lifetime, reading it and putting it on
 * a response. HTTP only, so pipes use this and handlers never do.
 *
 * The flags (HttpOnly, SameSite=Lax, Secure outside local and testing) come
 * from the framework's Cookies.
 */
final class AuthCookies
{
    public const REMEMBER = 'remember_token';

    public function __construct(
        private readonly Cookies $cookies,
        private readonly AuthConfig $config,
    ) {}

    /** The remember-me token the browser sent, if any. */
    public function rememberToken(Request $request): ?string
    {
        return $request->cookie(self::REMEMBER);
    }

    public function withRememberToken(Response $response, string $token): Response
    {
        $expires = time() + $this->config->rememberDays() * 86400;

        return $response->withCookie($this->cookies->make(self::REMEMBER, $token, expires: $expires));
    }

    public function withoutRememberToken(Response $response): Response
    {
        return $response->withCookie($this->cookies->forget(self::REMEMBER));
    }

    /**
     * The cookies named in `auth.event_cookies` that this request carries, for
     * an event's context.
     *
     * @return array<string, string>
     */
    public function eventCookies(Request $request): array
    {
        $found = [];
        foreach ($this->config->eventCookies() as $name) {
            $value = $request->cookie($name);
            if ($value !== null) {
                $found[$name] = $value;
            }
        }

        return $found;
    }

    /** Clear the event cookies that were handed over. @param array<string, string> $handedOver */
    public function withoutEventCookies(Response $response, array $handedOver): Response
    {
        foreach (array_keys($handedOver) as $name) {
            $response = $response->withCookie($this->cookies->forget($name));
        }

        return $response;
    }
}
