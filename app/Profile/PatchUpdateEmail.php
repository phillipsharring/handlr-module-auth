<?php

declare(strict_types=1);

namespace Handlr\Module\Auth\Profile;

use Handlr\Api\Presenter;
use Handlr\Authentication\CurrentUser;
use Handlr\Core\Request;
use Handlr\Core\Response;
use Handlr\Handlers\ValidatedInputFactory;
use Handlr\Module\Auth\Mail\MailThrottle;
use Handlr\Pipes\Pipe;

/** PATCH /api/profile/email. */
class PatchUpdateEmail implements Pipe
{
    public function __construct(
        private readonly UpdateEmailHandler $handler,
        private readonly ValidatedInputFactory $factory,
        private readonly CurrentUser $currentUser,
        private readonly Presenter $presenter,
    ) {}

    public function handle(Request $request, Response $response, array $args, callable $next): Response
    {
        /**
         * @var ProfileInput $input
         * @see ProfileInput::validateEmail()
         */
        [$input, $errors] = $this->factory->makeValidatedInput(
            $request,
            ProfileInput::class,
            'validateEmail',
            ['user_id' => $this->currentUser->getUserId()],
        );
        if ($errors) {
            return $response->withStatus(Response::HTTP_UNPROCESSABLE_ENTITY)
                ->withJson($this->presenter->validationError('Could not update email.', $errors));
        }

        $result = $this->handler->handle($input);
        if (!$result->success) {
            // A change would send another verification email, and there have
            // been enough lately. 429 with the reason.
            if ($result->meta['throttled'] ?? false) {
                return $response->withStatus(MailThrottle::STATUS)
                    ->withJson($this->presenter->error($result->errors[0]));
            }

            $errors = $result->errors;
            if ($errors !== [] && !array_is_list($errors)) {
                return $response->withStatus(Response::HTTP_UNPROCESSABLE_ENTITY)
                    ->withJson($this->presenter->validationError('Could not update email.', $errors));
            }

            return $response->withStatus(Response::HTTP_UNPROCESSABLE_ENTITY)
                ->withJson($this->presenter->error($errors[0] ?? 'Could not update email.'));
        }

        // The new address isn't verified yet: still a success, but a warning
        // says why the unverified notice is back.
        if ($result->meta['email_changed'] ?? false) {
            return $response->withStatus(Response::HTTP_OK)
                ->withJson($this->presenter->warning('Email updated. Check your new address for a verification link.'));
        }

        return $response->withStatus(Response::HTTP_OK)
            ->withJson($this->presenter->success('Email updated.'));
    }
}
