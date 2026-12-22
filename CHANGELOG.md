# Changelog

## 0.1.0 (unreleased)

First release (ADR 0006, step 2): the sign-in code that each app carried in `app/Auth`,
`app/Users` and `app/Profile`, as a module. Built from reuselists' version (the most
complete and the only tested one) merged with the skeleton's, on handlr-backend 0.25.

Differences from the app copies it replaces:

- **Verification links are stored hashed**, like reset links and remember-me tokens. A
  verification link mailed before an app adopts the module stops working; the person
  asks for another.
- **Cookies go through the response** (the framework's `Cookies`), and the client IP comes
  from `Request::clientIp()`. No `setcookie()`, `$_COOKIE` or `ClientIp::get()`.
- **The optional checks are config switches** (`auth.checks`), and Turnstile is off
  unless `auth.signup.turnstile` / `auth.forgot_password.turnstile` turn it on.
- **Every password is hashed the same way** (bcrypt, cost 12); the profile's password
  change used PHP's default cost.
- **Login takes as long for an unknown address as for a wrong password.**
- **New events:** `user.logged_out`, `user.password_changed`. Events carry a `context`
  for the cookies named in `auth.event_cookies`.
- **The signup checks are validation rules** (`not_disposable`, `not_dot_padded_gmail`,
  `username`, `not_reserved`; ADR 0007), so their errors arrive with the rest of the
  form's, and each is switched by `auth.checks`.
- **Extension points:** `SignupAttributes`, `AuthStatusExtras`,
  `auth.user_record`.
