<?php

declare(strict_types=1);

namespace Handlr\Module\Auth\Status;

use Handlr\Api\Presenter;
use Handlr\Config\Config;
use Handlr\Core\Request;
use Handlr\Core\Response;
use Handlr\Module\Auth\AuthConfig;
use Handlr\Pipes\Pipe;

/** GET /api/config/public: what the sign-in forms need before anyone signs in. */
class GetPublicConfig implements Pipe
{
    public function __construct(
        private readonly Config $config,
        private readonly AuthConfig $auth,
        private readonly Presenter $presenter,
    ) {}

    public function handle(Request $request, Response $response, array $args, callable $next): Response
    {
        return $response->withJson(
            $this->presenter
                ->withSingleData([
                    'turnstile_site_key' => (string) $this->config->get('turnstile.site_key', ''),
                    'turnstile' => [
                        'signup' => $this->auth->turnstileOnSignup(),
                        'forgot_password' => $this->auth->turnstileOnForgotPassword(),
                    ],
                    'username_required' => $this->auth->usernameRequired(),
                ])
                ->success()
        );
    }
}
