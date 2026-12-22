<?php

declare(strict_types=1);

namespace Handlr\Module\Auth;

use Handlr\Authentication\CurrentUser;
use Handlr\Core\Routes\Router;
use Handlr\Core\ServiceProvider;
use Handlr\Module\Auth\EmailVerification\GetVerifyEmail;
use Handlr\Module\Auth\EmailVerification\PostResendVerification;
use Handlr\Module\Auth\EmailVerification\SendVerificationEmailListener;
use Handlr\Module\Auth\Events\EmailChangedEvent;
use Handlr\Module\Auth\Events\UserLoggedInEvent;
use Handlr\Module\Auth\Events\UserSignedUpEvent;
use Handlr\Module\Auth\Login\PostLoginAttempt;
use Handlr\Module\Auth\Login\UpdateLastLoginListener;
use Handlr\Module\Auth\Logout\GetLogout;
use Handlr\Module\Auth\PasswordReset\PostForgotPassword;
use Handlr\Module\Auth\PasswordReset\PostResetPassword;
use Handlr\Module\Auth\Permissions\UserPermissionsQuery;
use Handlr\Module\Auth\Profile\GetProfile;
use Handlr\Module\Auth\Profile\PatchUpdateEmail;
use Handlr\Module\Auth\Profile\PatchUpdateName;
use Handlr\Module\Auth\Profile\PatchUpdatePassword;
use Handlr\Module\Auth\Profile\PatchUpdateUsername;
use Handlr\Module\Auth\Signup\NoSignupAttributes;
use Handlr\Module\Auth\Signup\PostSignup;
use Handlr\Module\Auth\Signup\SignupAttributes;
use Handlr\Module\Auth\Status\AuthStatusExtras;
use Handlr\Module\Auth\Status\GetAuthStatus;
use Handlr\Module\Auth\Status\GetPublicConfig;
use Handlr\Module\Auth\Status\NoAuthStatusExtras;
use Handlr\Permissions\PermissionsProviderInterface;

/**
 * Accounts and sign-in. List it in `app.providers`; the routes go into the
 * junctions the app declares (`api.session`, `api.authed`), and the app's own
 * pipe stack names RememberMePipe and CheckBlockedPipe.
 */
class AuthServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->container->singleton(CurrentUser::class);

        // Defaults an app replaces by binding its own, before or after this
        // provider runs.
        $this->bindUnlessBound(PermissionsProviderInterface::class, UserPermissionsQuery::class);
        $this->bindUnlessBound(SignupAttributes::class, NoSignupAttributes::class);
        $this->bindUnlessBound(AuthStatusExtras::class, NoAuthStatusExtras::class);
    }

    public function configDefaults(): array
    {
        return ['auth' => AuthConfig::DEFAULTS];
    }

    public function events(): array
    {
        return [
            UserSignedUpEvent::NAME => [SendVerificationEmailListener::class],
            EmailChangedEvent::NAME => [SendVerificationEmailListener::class],
            UserLoggedInEvent::NAME => [UpdateLastLoginListener::class],
        ];
    }

    public function routes(Router $router): void
    {
        $router->intoJunction('api.session')
            ->get('/config/public', [GetPublicConfig::class])
            ->group('/auth')
                ->get('/me', [GetAuthStatus::class])
                ->post('/signup', [PostSignup::class])
                ->post('/login', [PostLoginAttempt::class])
                ->get('/logout', [GetLogout::class])
                ->post('/forgot-password', [PostForgotPassword::class])
                ->post('/reset-password', [PostResetPassword::class])
                ->get('/verify-email', [GetVerifyEmail::class])
            ->end();

        $router->intoJunction('api.authed')
            ->post('/auth/resend-verification', [PostResendVerification::class])
            ->group('/profile')
                ->get('', [GetProfile::class])
                ->patch('/name', [PatchUpdateName::class])
                ->patch('/username', [PatchUpdateUsername::class])
                ->patch('/email', [PatchUpdateEmail::class])
                ->patch('/password', [PatchUpdatePassword::class])
            ->end();
    }

    /** The module's validation rules: `not_disposable`, `not_dot_padded_gmail`, `username`, `not_reserved`. */
    public function namespaces(): array
    {
        return ['rules' => ['Handlr\\Module\\Auth\\Validation\\Rules\\']];
    }

    public function migrationPaths(): array
    {
        return [dirname(__DIR__) . '/migrations'];
    }

    private function bindUnlessBound(string $abstract, string $concrete): void
    {
        if (!$this->container->has($abstract)) {
            $this->container->bind($abstract, $concrete);
        }
    }
}
