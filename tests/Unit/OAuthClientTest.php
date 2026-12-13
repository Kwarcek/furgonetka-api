<?php

declare(strict_types=1);

namespace Kwarcek\FurgonetkaApi\Tests\Unit;

use DateTimeImmutable;
use Kwarcek\FurgonetkaApi\Config\Environment;
use Kwarcek\FurgonetkaApi\Enum\OAuthGrantType;
use Kwarcek\FurgonetkaApi\Exception\OAuthException;
use Kwarcek\FurgonetkaApi\Exception\TransportException;
use Kwarcek\FurgonetkaApi\Exception\TwoFactorRequiredException;
use Kwarcek\FurgonetkaApi\OAuth\OAuthClient;
use Kwarcek\FurgonetkaApi\Tests\Support\MockHttpClient;
use Kwarcek\FurgonetkaApi\Tests\Support\MockNetworkException;
use Nyholm\Psr7\Factory\Psr17Factory;
use PHPUnit\Framework\TestCase;

final class OAuthClientTest extends TestCase
{
    public function testBuildAuthorizationUrlMatchesOfficialOAuthDocs(): void
    {
        $psr17 = new Psr17Factory();
        $oauth = new OAuthClient('client-123', 'secret-456', new MockHttpClient(), $psr17, $psr17);

        $url = $oauth->buildAuthorizationUrl(
            redirectUri: 'https://example.redirect.uri/callback',
            state: 'b066559b9b516ccb8c1d12fbfaa4145a',
            scope: 'api',
        );

        self::assertSame(
            'https://api.furgonetka.pl/oauth/authorize'
            . '?response_type=code'
            . '&client_id=client-123'
            . '&redirect_uri=https%3A%2F%2Fexample.redirect.uri%2Fcallback'
            . '&state=b066559b9b516ccb8c1d12fbfaa4145a'
            . '&scope=api',
            $url,
        );

        $minimalUrl = $oauth->buildAuthorizationUrl('https://example.redirect.uri');
        self::assertSame(
            'https://api.furgonetka.pl/oauth/authorize'
            . '?response_type=code'
            . '&client_id=client-123'
            . '&redirect_uri=https%3A%2F%2Fexample.redirect.uri',
            $minimalUrl,
        );
    }

    public function testExchangeAuthorizationCodeSendsBasicAuthAndFormUrlEncoded(): void
    {
        $mock = new MockHttpClient()->pushJson([
            'token_type' => 'Bearer',
            'expires_in' => 2678400,
            'access_token' => 'eyJ.access',
            'refresh_token' => 'def.refresh',
        ], 200, ['Content-Type' => 'application/json']);

        $psr17 = new Psr17Factory();
        $oauth = new OAuthClient('my-id', 'my-secret', $mock, $psr17, $psr17);

        $issuedAt = new DateTimeImmutable('2026-12-06T00:00:00+00:00');
        $token = $oauth->exchangeAuthorizationCode(
            code: '3ad%2B5c1',
            redirectUri: 'https://example.redirect.uri',
            decodeUrlEncodedCode: true,
            now: $issuedAt,
        );

        $req = $mock->lastRequest();
        self::assertSame('POST', $req->getMethod());
        self::assertSame('https://api.furgonetka.pl/oauth/token', (string) $req->getUri());
        self::assertSame('Basic ' . base64_encode('my-id:my-secret'), $req->getHeaderLine('Authorization'));
        self::assertSame('application/x-www-form-urlencoded', $req->getHeaderLine('Content-Type'));

        parse_str((string) $req->getBody(), $parsed);
        self::assertSame([
            'grant_type' => OAuthGrantType::AuthorizationCode->value,
            'code' => '3ad+5c1',
            'redirect_uri' => 'https://example.redirect.uri',
        ], $parsed);

        self::assertSame('Bearer', $token->tokenType);
        self::assertSame(2678400, $token->expiresIn);
        self::assertSame('eyJ.access', $token->accessToken);
        self::assertSame('def.refresh', $token->refreshToken);
        self::assertFalse($token->isExpired(leewaySeconds: 60, now: $issuedAt));
        self::assertTrue($token->isExpired(leewaySeconds: 0, now: $issuedAt->modify('+2678401 seconds')));
        self::assertSame('2027-01-06T00:00:00+00:00', $token->expiresAt()->format('c'));
    }

    public function testRefreshTokenGrant(): void
    {
        $mock = new MockHttpClient()->pushJson([
            'token_type' => 'Bearer',
            'expires_in' => 2678400,
            'access_token' => 'eyJ.new',
            'refresh_token' => 'def.new',
        ], 200, ['Content-Type' => 'application/json']);

        $psr17 = new Psr17Factory();
        $oauth = new OAuthClient('id', 'secret', $mock, $psr17, $psr17, Environment::Sandbox);

        $token = $oauth->refreshToken('def.old');
        $req = $mock->lastRequest();

        self::assertSame('https://api.sandbox.furgonetka.pl/oauth/token', (string) $req->getUri());
        parse_str((string) $req->getBody(), $parsed);
        self::assertSame([
            'grant_type' => 'refresh_token',
            'refresh_token' => 'def.old',
        ], $parsed);
        self::assertSame('eyJ.new', $token->accessToken);
        self::assertSame('def.new', $token->refreshToken);
    }

    public function testPasswordGrantSuccessAndTwoFactorChallengeFlow(): void
    {
        $mock = new MockHttpClient()
            ->pushJson([
                'error' => '2fa_required',
                'error_description' => 'Konto ma włączone logowanie dwuetapowe.',
                'hint' => '0d29d8ab-54da-49b6-b05f-d92b2a15ed0e',
                'message' => 'Konto ma włączone logowanie dwuetapowe.',
            ], 400, ['Content-Type' => 'application/json'])
            ->pushJson([
                'token_type' => 'Bearer',
                'expires_in' => 2588400,
                'access_token' => 'eyJ.2fa',
                'refresh_token' => 'def.2fa',
            ], 200, ['Content-Type' => 'application/json']);

        $psr17 = new Psr17Factory();
        $oauth = new OAuthClient('id', 'secret', $mock, $psr17, $psr17);

        try {
            $oauth->passwordGrant('user@example.uri', 'secret-pass');
            self::fail('Expected TwoFactorRequiredException to be thrown.');
        } catch (TwoFactorRequiredException $e) {
            self::assertSame('2fa_required', $e->oauthError);
            self::assertSame('0d29d8ab-54da-49b6-b05f-d92b2a15ed0e', $e->uuid);
            self::assertSame('Konto ma włączone logowanie dwuetapowe.', $e->errorDescription);
            self::assertSame(400, $e->statusCode);

            $token = $oauth->verifyTwoFactor($e->uuid, 'user@example.uri', '123456');
            self::assertSame('eyJ.2fa', $token->accessToken);
            self::assertSame(2588400, $token->expiresIn);
        }

        $requests = $mock->requests();
        self::assertCount(2, $requests);
        self::assertSame('https://api.furgonetka.pl/oauth/token', (string) $requests[0]->getUri());
        parse_str((string) $requests[0]->getBody(), $firstBody);
        self::assertSame([
            'grant_type' => 'password',
            'scope' => 'api',
            'username' => 'user@example.uri',
            'password' => 'secret-pass',
        ], $firstBody);

        self::assertSame('https://api.furgonetka.pl/oauth/2fa', (string) $requests[1]->getUri());
        self::assertSame('Basic ' . base64_encode('id:secret'), $requests[1]->getHeaderLine('Authorization'));
        parse_str((string) $requests[1]->getBody(), $secondBody);
        self::assertSame([
            'uuid' => '0d29d8ab-54da-49b6-b05f-d92b2a15ed0e',
            'identifier' => 'user@example.uri',
            'twoFactorCode' => '123456',
        ], $secondBody);
    }

    public function testClientCredentialsGrantHasNoRefreshToken(): void
    {
        $mock = new MockHttpClient()->pushJson([
            'token_type' => 'Bearer',
            'expires_in' => 3600,
            'access_token' => 'eyJ.app',
        ], 200, ['Content-Type' => 'application/json']);

        $psr17 = new Psr17Factory();
        $oauth = new OAuthClient('id', 'secret', $mock, $psr17, $psr17, 'https://api.furgonetka.pl/');

        $token = $oauth->clientCredentials();
        parse_str((string) $mock->lastRequest()->getBody(), $parsed);

        self::assertSame([
            'grant_type' => 'client_credentials',
            'scope' => 'api',
        ], $parsed);
        self::assertSame(3600, $token->expiresIn);
        self::assertSame('eyJ.app', $token->accessToken);
        self::assertNull($token->refreshToken);
    }

    public function testOAuthErrorAndMalformedPayloadAndTransportErrors(): void
    {
        $networkError = new MockNetworkException('Connection reset');

        $mock = new MockHttpClient()
            ->pushJson([
                'error' => 'invalid_grant',
                'error_description' => 'The authorization code has expired.',
            ], 400, ['Content-Type' => 'application/json'])
            ->pushRaw('not-json', 500)
            ->pushJson(['unexpected' => true], 200, ['Content-Type' => 'application/json'])
            ->pushException($networkError);

        $psr17 = new Psr17Factory();
        $oauth = new OAuthClient('id', 'secret', $mock, $psr17, $psr17);

        try {
            $oauth->refreshToken('expired');
            self::fail('Expected OAuthException');
        } catch (OAuthException $e) {
            self::assertSame('invalid_grant', $e->oauthError);
            self::assertSame('The authorization code has expired.', $e->errorDescription);
            self::assertSame(400, $e->statusCode);
        }

        try {
            $oauth->clientCredentials();
            self::fail('Expected OAuthException on non-JSON error');
        } catch (OAuthException $e) {
            self::assertSame(500, $e->statusCode);
        }

        try {
            $oauth->clientCredentials();
            self::fail('Expected OAuthException on missing access_token');
        } catch (OAuthException $e) {
            self::assertSame('invalid_response', $e->oauthError);
        }

        $this->expectException(TransportException::class);
        $oauth->clientCredentials();
    }
}
