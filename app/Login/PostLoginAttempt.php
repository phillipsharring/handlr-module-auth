<?php

declare(strict_types=1);

namespace Handlr\Module\Auth\Login;

use Handlr\Api\Presenter;
use Handlr\Core\Request;
use Handlr\Core\Response;
use Handlr\Handlers\ValidatedInputFactory;
use Handlr\Module\Auth\AuthConfig;
use Handlr\Module\Auth\RememberMe\AuthCookies;
use Handlr\Pipes\Pipe;
use Handlr\Session\SessionInterface;

/** POST /api/auth/login. */
class PostLoginAttempt implements Pipe
{
    public function __construct(
        private readonly LoginHandler $handler,
        private readonly ValidatedInputFactory $factory,
        private readonly Presenter $presenter,
        private readonly LoginThrottle $throttle,
        private readonly SessionInterface $session,
        private readonly AuthCookies $authCookies,
        private readonly AuthConfig $config,
    ) {}

    public function handle(Request $request, Response $response, array $args, callable $next): Response
    {
        $context = $this->authCookies->eventCookies($request);

        /**
         * @var LoginInput $input
         * @see LoginInput::validate()
         */
        [$input, $errors] = $this->factory->makeValidatedInput($request, LoginInput::class, 'validate', ['context' => $context]);
        if ($errors) {
            return $response->withStatus(Response::HTTP_UNPROCESSABLE_ENTITY)
                ->withJson($this->presenter->validationError('Please check your input.', $errors));
        }

        // Before the password is checked: past the limit, even a right
        // password waits. See LoginThrottle.
        $ip = $request->clientIp();
        if ($this->throttle->refused($input->email, $ip)) {
            return $response->withStatus(LoginThrottle::STATUS)
                ->withJson($this->presenter->error($this->throttle->message()));
        }

        $result = $this->handler->handle($input);
        if (!$result?->success) {
            $this->throttle->recordFailure($input->email, $ip);

            return $response->withStatus(Response::HTTP_UNPROCESSABLE_ENTITY)
                ->withJson($this->presenter->error($result?->errors[0] ?? null));
        }

        $this->session->regenerate();
        $this->session->set('user_id', $result->data->id);

        $response = $this->authCookies->withoutEventCookies($response, $context);
        if (isset($result->meta['remember_token'])) {
            $response = $this->authCookies->withRememberToken($response, $result->meta['remember_token']);
        }

        return $response->withStatus(Response::HTTP_OK)
            ->withJson(
                $this->presenter
                    ->withMeta(['redirect' => $input->next ?? $this->config->redirectAfterLogin()])
                    ->success()
            );
    }
}
