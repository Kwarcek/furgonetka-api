<?php

declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';

use Kwarcek\FurgonetkaApi\Exception\OAuthException;
use Kwarcek\FurgonetkaApi\Exception\TwoFactorRequiredException;

try {
    $oauth = exampleOAuthClient();
    $redirectUri = exampleEnv('FURGONETKA_SANDBOX_REDIRECT_URI') ?? 'https://localhost/oauth/callback';

    $state = bin2hex(random_bytes(16));
    $authorizationUrl = $oauth->buildAuthorizationUrl(
        redirectUri: $redirectUri,
        state: $state,
        scope: 'api',
    );
    exampleSay('Authorization URL (open in a browser): ' . $authorizationUrl);

    $code = exampleEnv('EXAMPLE_AUTH_CODE');
    if ($code !== null) {
        $token = $oauth->exchangeAuthorizationCode(code: $code, redirectUri: $redirectUri);
        exampleSay('Access token acquired, expires in ' . $token->expiresIn . 's');

        if ($token->refreshToken !== null && $token->isExpired(leewaySeconds: 60)) {
            $token = $oauth->refreshToken($token->refreshToken);
            exampleSay('Token refreshed; persist the new refresh token now.');
        }
    } else {
        exampleSay('EXAMPLE_AUTH_CODE not set — skipping code exchange/refresh demo.');
    }

    $username = exampleEnv('FURGONETKA_SANDBOX_USERNAME');
    $password = exampleEnv('FURGONETKA_SANDBOX_PASSWORD');
    if ($username !== null && $password !== null) {
        try {
            $token = $oauth->passwordGrant($username, $password);
            exampleSay('Password grant OK, expires in ' . $token->expiresIn . 's');
        } catch (TwoFactorRequiredException $challenge) {
            $twoFactorCode = exampleEnv('EXAMPLE_2FA_CODE')
                ?? throw new RuntimeException(
                    'Account requires 2FA: set EXAMPLE_2FA_CODE.',
                    $challenge->getCode(),
                    $challenge,
                );
            $token = $oauth->verifyTwoFactor(
                uuid: $challenge->uuid,
                identifier: $username,
                twoFactorCode: $twoFactorCode,
            );
            exampleSay('2FA verification OK');
        }
    } else {
        exampleSay('FURGONETKA_SANDBOX_USERNAME/PASSWORD not set — skipping password grant demo.');
    }

    $applicationToken = $oauth->clientCredentials();
    exampleSay(sprintf(
        'client_credentials OK: %s, expires in %ds, refresh token: %s',
        $applicationToken->tokenType,
        $applicationToken->expiresIn,
        $applicationToken->refreshToken === null ? 'none' : 'present',
    ));

    exampleSay('01-oauth.php finished');
} catch (OAuthException $e) {
    fwrite(
        STDERR,
        sprintf("OAuth error (%s): %s\n", $e->oauthError ?? 'unknown', $e->getMessage()),
    );
    exit(1);
} catch (Throwable $e) {
    exampleFailed($e);
}
