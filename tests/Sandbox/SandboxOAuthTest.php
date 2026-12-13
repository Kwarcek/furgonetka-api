<?php

declare(strict_types=1);

namespace Kwarcek\FurgonetkaApi\Tests\Sandbox;

use Kwarcek\FurgonetkaApi\Exception\OAuthException;
use Kwarcek\FurgonetkaApi\Exception\TwoFactorRequiredException;
use Kwarcek\FurgonetkaApi\OAuth\OAuthClient;

final class SandboxOAuthTest extends SandboxTestCase
{
    public function testAuthorizationUrlPointsToSandboxHostWithExpectedQueryParams(): void
    {
        $oauth = $this->requireOAuthClient();
        $creds = $this->credentials();

        $url = $oauth->buildAuthorizationUrl(
            redirectUri: $creds->redirectUri,
            state: 'sandbox-csrf-state',
            scope: 'api',
        );

        self::assertStringStartsWith(rtrim($creds->oauthBaseUrl, '/') . '/oauth/authorize?', $url);
        self::assertStringContainsString('response_type=code', $url);
        self::assertStringContainsString('state=sandbox-csrf-state', $url);
        self::assertStringContainsString('scope=api', $url);
    }

    public function testClientCredentialsGrantObtainsRealApplicationJwtFromSandbox(): void
    {
        $oauth = $this->requireOAuthClient();

        $token = $oauth->clientCredentials();

        self::assertSame('Bearer', $token->tokenType);
        self::assertNotEmpty($token->accessToken);
        self::assertGreaterThan(0, $token->expiresIn);
        self::assertNull($token->refreshToken);
        self::assertFalse($token->isExpired(leewaySeconds: 30));
    }

    public function testPasswordGrantAndRefreshTokenRotationOnSandbox(): void
    {
        $creds = $this->credentials();
        if (!$creds->hasPasswordCredentials()) {
            self::markTestSkipped(
                'Pominięto test grantu password + refresh_token: ustaw FURGONETKA_SANDBOX_USERNAME oraz '
                . 'FURGONETKA_SANDBOX_PASSWORD w pliku .env.sandbox.',
            );
        }

        $oauth = $this->requireOAuthClient();
        /** @var string $username */
        $username = $creds->username;
        /** @var string $password */
        $password = $creds->password;

        try {
            $initialToken = $oauth->passwordGrant($username, $password);
        } catch (TwoFactorRequiredException $e) {
            self::assertNotEmpty($e->uuid);
            self::markTestSkipped('Konto Sandbox ma włączone 2FA (otrzymano poprawne wyzwanie uuid=' . $e->uuid . ').');
        }

        self::assertSame('Bearer', $initialToken->tokenType);
        self::assertNotEmpty($initialToken->accessToken);
        self::assertNotNull($initialToken->refreshToken);

        $refreshedToken = $oauth->refreshToken($initialToken->refreshToken);
        self::assertSame('Bearer', $refreshedToken->tokenType);
        self::assertNotEmpty($refreshedToken->accessToken);
        self::assertNotNull($refreshedToken->refreshToken);
    }

    public function testInvalidAuthorizationCodeThrowsTypedOAuthExceptionFromSandbox(): void
    {
        $oauth = $this->requireOAuthClient();
        $creds = $this->credentials();

        try {
            $oauth->exchangeAuthorizationCode('invalid-sandbox-code-000', $creds->redirectUri);
            self::fail('Oczekiwano wyjątku OAuthException dla nieprawidłowego kodu autoryzacyjnego.');
        } catch (OAuthException $e) {
            self::assertGreaterThanOrEqual(400, $e->statusCode);
            self::assertNotEmpty($e->rawBody);
        }
    }

    public function testVerifyTwoFactorWithUnknownUuidThrowsTypedOAuthExceptionFromSandbox(): void
    {
        $oauth = $this->requireOAuthClient();
        $identifier = $this->credentials()->username ?? 'sandbox@example.com';

        try {
            $oauth->verifyTwoFactor(
                uuid: $this->generateUuidV4(),
                identifier: $identifier,
                twoFactorCode: '000000',
            );
            self::fail('Oczekiwano wyjątku OAuthException dla nieznanego UUID 2FA.');
        } catch (OAuthException $e) {
            self::assertGreaterThanOrEqual(400, $e->statusCode);
        }
    }

    public function testRefreshTokenWithInvalidTokenThrowsTypedOAuthExceptionFromSandbox(): void
    {
        $oauth = $this->requireOAuthClient();

        try {
            $oauth->refreshToken('invalid-sandbox-refresh-token-000');
            self::fail('Oczekiwano wyjątku OAuthException dla nieprawidłowego refresh tokena.');
        } catch (OAuthException $e) {
            self::assertGreaterThanOrEqual(400, $e->statusCode);
        }
    }

    public function testPasswordGrantWithUnknownUserThrowsTypedOAuthExceptionFromSandbox(): void
    {
        $oauth = $this->requireOAuthClient();

        try {
            $oauth->passwordGrant('nonexistent-sandbox-user@example.com', 'invalid-password-000');
            self::fail('Oczekiwano wyjątku OAuthException dla nieistniejącego użytkownika.');
        } catch (OAuthException $e) {
            self::assertGreaterThanOrEqual(400, $e->statusCode);
        }
    }

    public function testClientCredentialsWithInvalidSecretThrowsTypedOAuthExceptionFromSandbox(): void
    {
        $creds = $this->credentials();
        $this->requireOAuthClient();

        /** @var string $clientId */
        $clientId = $creds->clientId;
        $psr17 = $this->psr17Factory();
        $invalidClient = new OAuthClient(
            clientId: $clientId,
            clientSecret: 'invalid-sandbox-secret-000',
            httpClient: $this->httpClient(),
            requestFactory: $psr17,
            streamFactory: $psr17,
            baseUri: $creds->oauthBaseUrl,
        );

        try {
            $invalidClient->clientCredentials();
            self::fail('Oczekiwano wyjątku OAuthException dla nieprawidłowego client secret.');
        } catch (OAuthException $e) {
            self::assertGreaterThanOrEqual(400, $e->statusCode);
        }
    }
}
