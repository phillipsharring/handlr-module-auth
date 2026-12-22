# handlr-module-auth

![Handlr](handlr.png)

Accounts and sign-in for [handlr](https://github.com/phillipsharring/handlr-mono) apps: signup, login, remember-me,
logout, forgot and reset password, email verification, profile changes (name, username,
email, password) and blocking. It also owns the tables for roles and permissions, which
the framework's `PermissionService` reads.

One repo, two packages:

- `phillipsharring/handlr-module-auth` (Composer): the backend, namespace
  `Handlr\Module\Auth`.
- `@phillipsharring/handlr-module-auth` (npm): the pages and components.

📖 **Design:** [ADR 0006](https://github.com/phillipsharring/handlr-mono/blob/main/docs/adr/0006-auth-module.md)

## Install

```bash
composer require phillipsharring/handlr-module-auth
npm install @phillipsharring/handlr-module-auth
```

One module, two manifests, lockstep version.

## Setup

**1. Register the service provider**, and name the module's two pipes in your pipe stack:

```php
// backend/app/config.php
'providers' => [
    Handlr\Module\Auth\AuthServiceProvider::class,
],
```

```php
// backend/app/routes.php
use Handlr\Module\Auth\CheckBlockedPipe;
use Handlr\Module\Auth\RememberMe\RememberMePipe;

->through([
    StartSessionPipe::class,
    RememberMePipe::class,      // after the session, before the current user
    LoadCurrentUserPipe::class,
    CheckBlockedPipe::class,    // right after the current user
    EnsureCsrfTokenPipe::class,
    VerifyCsrfTokenPipe::class,
])
    ->junction('api.session')
    ->through([RequireLoginPipe::class])
        ->junction('api.authed')
```

**2. Migrate:** `composer run migrate`. See [Tables](#tables) for what an existing app gets.

**3. Add the frontend module**, and let Tailwind see its pages:

```js
// frontend/site.config.js
import { auth } from '@phillipsharring/handlr-module-auth';
export default { modules: [auth] };
```

```css
/* frontend/src/styles/app.css */
@source "../../node_modules/@phillipsharring/handlr-module-auth/{pages,components}/**/*.html";
```

The pages use your app's `base` layout and its global toast template. If your app has
its own `login`, `signup`, `forgot-password`, `reset-password`, `verify-email` or
`profile` page, handlr-build stops with a route collision: delete yours (or don't use
the module's frontend).

**4. Email templates** stay in your app, so they carry its look:
`resources/views/emails/verify-email.php` (gets `$name`, `$verifyUrl`, `$appName`,
`$subject`, `$expiresHours`) and `resources/views/emails/password-reset.php` (`$name`,
`$resetUrl`, `$appName`, `$subject`, `$expiresMinutes`). Links are built from `app.url`.

## Routes

| Junction | Route | Pipe |
|---|---|---|
| `api.session` | `GET /api/config/public` | `GetPublicConfig` |
| | `GET /api/auth/me` | `GetAuthStatus` |
| | `POST /api/auth/signup` | `PostSignup` |
| | `POST /api/auth/login` | `PostLoginAttempt` |
| | `GET /api/auth/logout` | `GetLogout` |
| | `POST /api/auth/forgot-password` | `PostForgotPassword` |
| | `POST /api/auth/reset-password` | `PostResetPassword` |
| | `GET /api/auth/verify-email?token=` | `GetVerifyEmail` |
| `api.authed` | `POST /api/auth/resend-verification` | `PostResendVerification` |
| | `GET /api/profile` | `GetProfile` |
| | `PATCH /api/profile/{name,username,email,password}` | `PatchUpdate*` |

## Configuration

Everything is under `auth` in your config; set only what you change. The full list, with
defaults, is `AuthConfig::DEFAULTS`.

```php
'auth' => [
    'redirect_after_login' => '/lists/',
    'redirect_after_signup' => '/lists/',
    'signup' => [
        'username_required' => false,
        'send_verification' => false,   // mail the link when the person asks, not at signup
        'turnstile' => true,
    ],
    'forgot_password' => ['turnstile' => true],
    'checks' => ['dot_padded_gmail' => false],
    'reserved_usernames' => ['lists'],
    'event_cookies' => ['anon_token'],
],
'turnstile' => [
    'site_key' => $_ENV['TURNSTILE_SITE_KEY'] ?? '',
    'secret_key' => $_ENV['TURNSTILE_SECRET_KEY'] ?? '',
],
```

Switches are maps of name to true/false, not lists: config defaults merge key by key,
so a list in your config couldn't remove an entry from a list default.

## Customizing

From lightest to heaviest:

1. **Config**, above.
2. **Events.** `user.signed_up`, `user.logged_in`, `user.logged_out`,
   `user.email_verified`, `user.email_changed`, `user.name_changed`,
   `user.password_changed`. Each carries `user_id`; listeners read the row. Signup and
   login also carry `context`: the cookies named in `auth.event_cookies` that the request
   had (the pipe clears them once handed over). Register listeners in your own provider's
   `events()`.
3. **Extra columns at signup.** Bind your own `Signup\SignupAttributes`; it gets the
   validated input (`submitted` is everything the form posted) and returns columns for
   the new row.
4. **Extra `meta` on `/api/auth/me`.** Bind your own `Status\AuthStatusExtras`.
5. **Signup checks.** They're validation rules the module adds (`not_disposable`,
   `not_dot_padded_gmail`, `username`, `not_reserved`), so the form errors come back
   like any other field's. Switch them off in `auth.checks`. Adding your own checks to
   the module's forms isn't possible yet.
6. **Your own user class.** Extend `Users\UserRecord` for typed access to your columns
   and set `auth.user_record`.
7. **Rebinding** any module service. The escape hatch: if you need it, the module is
   probably missing a hook.

## Tables

The migrations create each table only if it's missing and add each column only if it's
missing, so an app that already has `users` and the rest gets nothing, or just what it
never had: `users`, `sessions`, `roles`, `permissions`, `role_user`, `permission_role`,
`password_reset_tokens`, `email_verification_tokens`, `login_failures`, `mail_sends`.

A column that exists is left alone even if its definition differs from the module's.

## Security notes

- Remember-me, reset and verification tokens are stored as SHA-256 hashes, never raw.
- Failed sign-ins are throttled per address and per IP (`auth.login_throttle`); the
  refusal is the same whether or not the address has an account.
- Verification and reset mail is throttled per account (`auth.mail_throttle`). "Forgot
  password" always answers the same, so it can't be used to find accounts.
- A password change or reset ends remember-me on every device.
- `next` redirects are kept only when they're a relative path on your site.
- Turnstile, when on, refuses outside `local` and `testing` if its secret is missing,
  rather than quietly switching off.

## Removal

1. Remove `AuthServiceProvider::class` from `config.php`, and `RememberMePipe` and
   `CheckBlockedPipe` from your pipe stack.
2. Remove `auth` from `site.config.js` and the `@source` line from your CSS.
3. `composer remove phillipsharring/handlr-module-auth` and
   `npm uninstall @phillipsharring/handlr-module-auth`.
4. The tables stay: other code (and your users) almost certainly still needs them.

## Development

Tests run in Docker against basic-services' MySQL, from the umbrella repo:

```bash
make module-composer MODULE=auth ARGS=install
make test-module MODULE=auth [PHP=8.6]
```

`npm test` checks that `src/` stays browser-safe.

## Requires

- `phillipsharring/handlr-backend` >=0.25 (validation rules from providers, ADR 0007;
  the testing kit, cookies and `Request::clientIp()` from 0.24)
- `@phillipsharring/handlr-frontend` >=0.24 (peer: CSRF, toasts and the auth-gated
  widgets the pages use)
- PHP 8.4+ with `ext-curl` (Turnstile)

## License

MIT
