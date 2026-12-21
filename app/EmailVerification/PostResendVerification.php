<?php

declare(strict_types=1);

namespace Handlr\Module\Auth\EmailVerification;

use Handlr\Api\Presenter;
use Handlr\Authentication\CurrentUser;
use Handlr\Core\Request;
use Handlr\Core\Response;
use Handlr\Module\Auth\Mail\MailThrottle;
use Handlr\Pipes\Pipe;

/** POST /api/auth/resend-verification: the signed-in person asks for a link. */
class PostResendVerification implements Pipe
{
    public function __construct(
        private readonly SendVerificationHandler $handler,
        private readonly CurrentUser $currentUser,
        private readonly Presenter $presenter,
    ) {}

    public function handle(Request $request, Response $response, array $args, callable $next): Response
    {
        $result = $this->handler->handle(new SendVerificationInput(['user_id' => $this->currentUser->getUserId()]));

        if ($result->meta['already_verified'] ?? false) {
            return $response->withStatus(Response::HTTP_OK)
                ->withJson($this->presenter->withMeta(['already_verified' => true])->success('Your email address is already verified.'));
        }
        if ($result->meta['throttled'] ?? false) {
            // 429 with the reason, never 403/404, which a CDN may rewrite.
            return $response->withStatus(MailThrottle::STATUS)
                ->withJson($this->presenter->error($result->errors[0]));
        }
        if (!$result->success) {
            return $response->withStatus(Response::HTTP_UNPROCESSABLE_ENTITY)
                ->withJson($this->presenter->error($result->errors[0] ?? 'Could not send the email. Try again shortly.'));
        }

        return $response->withStatus(Response::HTTP_OK)
            ->withJson($this->presenter->success('Verification email sent. Check your inbox.'));
    }
}
