<?php

declare(strict_types=1);

namespace Handlr\Module\Auth\Signup;

use Handlr\Api\Presenter;
use Handlr\Core\Request;
use Handlr\Core\Response;
use Handlr\Handlers\ValidatedInputFactory;
use Handlr\Module\Auth\AuthConfig;
use Handlr\Module\Auth\RememberMe\AuthCookies;
use Handlr\Module\Auth\Turnstile\TurnstileVerifier;
use Handlr\Pipes\Pipe;
use Handlr\Session\SessionInterface;

/** POST /api/auth/signup. Signed up means signed in. */
class PostSignup implements Pipe
{
    public function __construct(
        private readonly SignupHandler $handler,
        private readonly ValidatedInputFactory $factory,
        private readonly Presenter $presenter,
        private readonly SessionInterface $session,
        private readonly TurnstileVerifier $turnstile,
        private readonly AuthCookies $authCookies,
        private readonly AuthConfig $config,
    ) {}

    public function handle(Request $request, Response $response, array $args, callable $next): Response
    {
        if ($this->config->turnstileOnSignup() && !$this->turnstile->verifyRequest($request)) {
            return $response->withStatus(Response::HTTP_UNPROCESSABLE_ENTITY)
                ->withJson($this->presenter->error('Captcha verification failed. Please try again.'));
        }

        $context = $this->authCookies->eventCookies($request);

        /**
         * @var SignupInput $input
         * @see SignupInput::validate()
         */
        [$input, $errors] = $this->factory->makeValidatedInput(
            $request,
            SignupInput::class,
            $this->config->usernameRequired() ? 'validate' : 'validateWithoutUsername',
            ['signup_ip' => $request->clientIp(), 'context' => $context],
        );
        if ($errors) {
            return $response->withStatus(Response::HTTP_UNPROCESSABLE_ENTITY)
                ->withJson($this->presenter->validationError('Please check your input.', $errors));
        }

        $result = $this->handler->handle($input);
        if (!$result?->success) {
            $errors = $result?->errors ?? [];
            if ($errors !== [] && !array_is_list($errors)) {
                return $response->withStatus(Response::HTTP_UNPROCESSABLE_ENTITY)
                    ->withJson($this->presenter->validationError('Please check your input.', $errors));
            }

            return $response->withStatus(Response::HTTP_UNPROCESSABLE_ENTITY)
                ->withJson($this->presenter->error($errors[0] ?? 'Could not create account.'));
        }

        $this->session->regenerate();
        $this->session->set('user_id', $result->data->id);

        return $this->authCookies->withoutEventCookies($response, $context)
            ->withStatus(Response::HTTP_OK)
            ->withJson(
                $this->presenter
                    ->withMeta(['redirect' => $input->next ?? $this->config->redirectAfterSignup()])
                    ->success('Account created successfully.')
            );
    }
}
