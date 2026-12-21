<?php

declare(strict_types=1);

namespace Handlr\Module\Auth\PasswordReset;

use Handlr\Api\Presenter;
use Handlr\Core\Request;
use Handlr\Core\Response;
use Handlr\Handlers\ValidatedInputFactory;
use Handlr\Module\Auth\AuthConfig;
use Handlr\Module\Auth\Turnstile\TurnstileVerifier;
use Handlr\Pipes\Pipe;

/** POST /api/auth/forgot-password. */
class PostForgotPassword implements Pipe
{
    public function __construct(
        private readonly ForgotPasswordHandler $handler,
        private readonly ValidatedInputFactory $factory,
        private readonly Presenter $presenter,
        private readonly TurnstileVerifier $turnstile,
        private readonly AuthConfig $config,
    ) {}

    public function handle(Request $request, Response $response, array $args, callable $next): Response
    {
        // This form mails whoever owns the address typed in.
        if ($this->config->turnstileOnForgotPassword() && !$this->turnstile->verifyRequest($request)) {
            return $response->withStatus(Response::HTTP_UNPROCESSABLE_ENTITY)
                ->withJson($this->presenter->error('Captcha verification failed. Please try again.'));
        }

        /**
         * @var ForgotPasswordInput $input
         * @see ForgotPasswordInput::validate()
         */
        [$input, $errors] = $this->factory->makeValidatedInput($request, ForgotPasswordInput::class, 'validate');
        if ($errors) {
            return $response->withStatus(Response::HTTP_UNPROCESSABLE_ENTITY)
                ->withJson($this->presenter->validationError('Please check your input.', $errors));
        }

        $this->handler->handle($input);

        return $response->withStatus(Response::HTTP_OK)
            ->withJson($this->presenter->success('If that email is registered, a reset link has been sent.'));
    }
}
