<?php

declare(strict_types=1);

namespace Handlr\Module\Auth\Turnstile;

use Handlr\Config\Config;
use Handlr\Config\Environment;
use Handlr\Core\Request;
use Psr\Log\LoggerInterface;

/**
 * Cloudflare Turnstile, for the forms a stranger can use to make the app send
 * mail (signup, forgot password). On for a form by `auth.signup.turnstile` /
 * `auth.forgot_password.turnstile`; keys from `turnstile.site_key` and
 * `turnstile.secret_key`.
 *
 * With no secret key, local and testing skip the check. Any other environment
 * refuses: a deploy that lost the key would otherwise switch Turnstile off
 * without a sound and leave the form open to bots.
 */
class TurnstileVerifier
{
    private const VERIFY_URL = 'https://challenges.cloudflare.com/turnstile/v0/siteverify';
    private const UNPROTECTED_ENVIRONMENTS = ['local', 'testing'];

    public function __construct(
        private readonly Config $config,
        private readonly Environment $environment,
        private readonly LoggerInterface $logger,
    ) {}

    /**
     * Check the token a form posted, as `cf-turnstile-response` (the widget's
     * own hidden input) or `turnstile_token`.
     */
    public function verifyRequest(Request $request): bool
    {
        $body = $request->getParsedBody();
        $token = $body['cf-turnstile-response'] ?? $body['turnstile_token'] ?? null;

        return $this->verify(is_string($token) ? $token : null, $request->clientIp());
    }

    public function verify(?string $token, ?string $remoteIp = null): bool
    {
        $secret = (string) $this->config->get('turnstile.secret_key', '');
        if ($secret === '') {
            if (in_array($this->environment->name(), self::UNPROTECTED_ENVIRONMENTS, true)) {
                return true;
            }
            $this->logger->error('Turnstile secret key is not set; refusing the form.', ['env' => $this->environment->name()]);

            return false;
        }

        if ($token === null || trim($token) === '') {
            return false;
        }

        $fields = ['secret' => $secret, 'response' => $token];
        if ($remoteIp !== null && $remoteIp !== '') {
            $fields['remoteip'] = $remoteIp;
        }

        return $this->siteverify($fields);
    }

    /** The call to Cloudflare. Protected so a test can stand in for the network. */
    protected function siteverify(array $fields): bool
    {
        $ch = curl_init(self::VERIFY_URL);
        curl_setopt_array($ch, [
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => http_build_query($fields),
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT => 3,
            CURLOPT_TIMEOUT => 5,
            CURLOPT_HTTPHEADER => ['Content-Type: application/x-www-form-urlencoded'],
        ]);
        $response = curl_exec($ch);
        $status = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $error = curl_error($ch);

        if ($response === false || $status !== 200) {
            $this->logger->error('Turnstile verification request failed.', ['http_code' => $status, 'curl_error' => $error]);

            return false;
        }

        $data = json_decode((string) $response, true);
        $success = is_array($data) && ($data['success'] ?? false) === true;
        if (!$success) {
            $this->logger->info('Turnstile verification rejected.', ['error_codes' => $data['error-codes'] ?? null]);
        }

        return $success;
    }
}
