<?php

declare(strict_types=1);

namespace Handlr\Module\Auth\Profile;

use Handlr\Api\Presenter;
use Handlr\Authentication\CurrentUser;
use Handlr\Core\Request;
use Handlr\Core\Response;
use Handlr\Handlers\ValidatedInputFactory;
use Handlr\Pipes\Pipe;

/** PATCH /api/profile/username. */
class PatchUpdateUsername implements Pipe
{
    public function __construct(
        private readonly UpdateUsernameHandler $handler,
        private readonly ValidatedInputFactory $factory,
        private readonly CurrentUser $currentUser,
        private readonly Presenter $presenter,
    ) {}

    public function handle(Request $request, Response $response, array $args, callable $next): Response
    {
        /**
         * @var ProfileInput $input
         * @see ProfileInput::validateUsername()
         */
        [$input, $errors] = $this->factory->makeValidatedInput(
            $request,
            ProfileInput::class,
            'validateUsername',
            ['user_id' => $this->currentUser->getUserId()],
        );
        if ($errors) {
            return $response->withStatus(Response::HTTP_UNPROCESSABLE_ENTITY)
                ->withJson($this->presenter->validationError('Could not update username.', $errors));
        }

        $result = $this->handler->handle($input);
        if (!$result->success) {
            $errors = $result->errors;
            if ($errors !== [] && !array_is_list($errors)) {
                return $response->withStatus(Response::HTTP_UNPROCESSABLE_ENTITY)
                    ->withJson($this->presenter->validationError('Could not update username.', $errors));
            }

            return $response->withStatus(Response::HTTP_UNPROCESSABLE_ENTITY)
                ->withJson($this->presenter->error($errors[0] ?? 'Could not update username.'));
        }

        return $response->withStatus(Response::HTTP_OK)
            ->withJson($this->presenter->success('Username updated.'));
    }
}
