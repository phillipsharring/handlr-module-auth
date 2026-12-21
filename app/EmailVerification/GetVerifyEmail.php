<?php

declare(strict_types=1);

namespace Handlr\Module\Auth\EmailVerification;

use Handlr\Api\Presenter;
use Handlr\Core\Request;
use Handlr\Core\Response;
use Handlr\Handlers\ValidatedInputFactory;
use Handlr\Pipes\Pipe;

/** GET /api/auth/verify-email?token=... */
class GetVerifyEmail implements Pipe
{
    public function __construct(
        private readonly VerifyEmailHandler $handler,
        private readonly ValidatedInputFactory $factory,
        private readonly Presenter $presenter,
    ) {}

    public function handle(Request $request, Response $response, array $args, callable $next): Response
    {
        $token = $request->getQueryParams()['token'] ?? '';

        /**
         * @var VerifyEmailInput $input
         * @see VerifyEmailInput::validate()
         */
        [$input, $errors] = $this->factory->makeValidatedInput($request, VerifyEmailInput::class, 'validate', [
            'token' => is_string($token) ? $token : '',
        ]);
        if ($errors) {
            return $response->withStatus(Response::HTTP_UNPROCESSABLE_ENTITY)
                ->withJson($this->presenter->error('Missing verification token.'));
        }

        $result = $this->handler->handle($input);
        if (!$result->success) {
            return $response->withStatus(Response::HTTP_UNPROCESSABLE_ENTITY)
                ->withJson($this->presenter->error($result->errors[0] ?? 'Unable to verify email.'));
        }

        return $response->withStatus(Response::HTTP_OK)
            ->withJson($this->presenter->success('Your email has been verified.'));
    }
}
