<?php

declare(strict_types=1);

namespace Kwarcek\FurgonetkaApi\OAuth;

use DateTimeImmutable;
use Kwarcek\FurgonetkaApi\Config\Environment;
use Kwarcek\FurgonetkaApi\Enum\OAuthGrantType;
use Kwarcek\FurgonetkaApi\Exception\OAuthException;
use Kwarcek\FurgonetkaApi\Exception\TransportException;
use Kwarcek\FurgonetkaApi\Exception\TwoFactorRequiredException;
use Kwarcek\FurgonetkaApi\OAuth\Dto\OAuthToken;
use Psr\Http\Client\ClientExceptionInterface;
use Psr\Http\Client\ClientInterface;
use Psr\Http\Message\RequestFactoryInterface;
use Psr\Http\Message\StreamFactoryInterface;
use SensitiveParameter;

final readonly class OAuthClient
{
    private string $baseUri;

    public function __construct(
        private string $clientId,
        #[SensitiveParameter]
        private string $clientSecret,
        private ClientInterface $httpClient,
        private RequestFactoryInterface $requestFactory,
        private StreamFactoryInterface $streamFactory,
        Environment|string $baseUri = Environment::Production,
    ) {
        $resolved = $baseUri instanceof Environment ? $baseUri->value : $baseUri;
        $this->baseUri = rtrim($resolved, '/');
    }

    public function buildAuthorizationUrl(
        string $redirectUri,
        ?string $state = null,
        ?string $scope = null,
    ): string {
        $params = [
            'response_type' => 'code',
            'client_id' => $this->clientId,
            'redirect_uri' => $redirectUri,
        ];

        if ($state !== null) {
            $params['state'] = $state;
        }

        if ($scope !== null) {
            $params['scope'] = $scope;
        }

        return $this->baseUri . '/oauth/authorize?' . http_build_query($params, '', '&', PHP_QUERY_RFC3986);
    }

    public function exchangeAuthorizationCode(
        #[SensitiveParameter]
        string $code,
        string $redirectUri,
        bool $decodeUrlEncodedCode = false,
        ?DateTimeImmutable $now = null,
    ): OAuthToken {
        $normalizedCode = $decodeUrlEncodedCode ? urldecode($code) : $code;

        return $this->postForm('/oauth/token', [
            'grant_type' => OAuthGrantType::AuthorizationCode->value,
            'code' => $normalizedCode,
            'redirect_uri' => $redirectUri,
        ], $now);
    }

    public function refreshToken(
        #[SensitiveParameter]
        string $refreshToken,
        ?DateTimeImmutable $now = null,
    ): OAuthToken {
        return $this->postForm('/oauth/token', [
            'grant_type' => OAuthGrantType::RefreshToken->value,
            'refresh_token' => $refreshToken,
        ], $now);
    }

    public function passwordGrant(
        string $username,
        #[SensitiveParameter]
        string $password,
        string $scope = 'api',
        ?DateTimeImmutable $now = null,
    ): OAuthToken {
        return $this->postForm('/oauth/token', [
            'grant_type' => OAuthGrantType::Password->value,
            'scope' => $scope,
            'username' => $username,
            'password' => $password,
        ], $now);
    }

    public function verifyTwoFactor(
        string $uuid,
        string $identifier,
        #[SensitiveParameter]
        string $twoFactorCode,
        ?DateTimeImmutable $now = null,
    ): OAuthToken {
        return $this->postForm('/oauth/2fa', [
            'uuid' => $uuid,
            'identifier' => $identifier,
            'twoFactorCode' => $twoFactorCode,
        ], $now);
    }

    public function clientCredentials(
        string $scope = 'api',
        ?DateTimeImmutable $now = null,
    ): OAuthToken {
        return $this->postForm('/oauth/token', [
            'grant_type' => OAuthGrantType::ClientCredentials->value,
            'scope' => $scope,
        ], $now);
    }

    /**
     * @param array<string, string> $formFields
     */
    private function postForm(string $path, array $formFields, ?DateTimeImmutable $now = null): OAuthToken
    {
        $basicAuth = base64_encode($this->clientId . ':' . $this->clientSecret);
        $encodedBody = http_build_query($formFields, '', '&', PHP_QUERY_RFC3986);

        $request = $this->requestFactory
            ->createRequest('POST', $this->baseUri . $path)
            ->withHeader('Authorization', 'Basic ' . $basicAuth)
            ->withHeader('Content-Type', 'application/x-www-form-urlencoded')
            ->withHeader('Accept', 'application/json')
            ->withBody($this->streamFactory->createStream($encodedBody));

        try {
            $response = $this->httpClient->sendRequest($request);
        } catch (ClientExceptionInterface $e) {
            throw new TransportException($e->getMessage(), $e);
        }

        $statusCode = $response->getStatusCode();
        $rawBody = (string) $response->getBody();
        $decoded = json_decode($rawBody, true);

        if (!is_array($decoded)) {
            throw new OAuthException(
                message: "Invalid JSON response from Furgonetka OAuth endpoint (HTTP {$statusCode})",
                statusCode: $statusCode,
                rawBody: $rawBody,
            );
        }

        if ($statusCode >= 400 || isset($decoded['error'])) {
            $oauthError = isset($decoded['error']) && is_string($decoded['error']) ? $decoded['error'] : null;
            $errorDescription = isset($decoded['error_description']) && is_string($decoded['error_description'])
                ? $decoded['error_description']
                : null;
            $hint = isset($decoded['hint']) && is_string($decoded['hint']) ? $decoded['hint'] : null;
            $message = isset($decoded['message']) && is_string($decoded['message'])
                ? $decoded['message']
                : ($errorDescription ?? $oauthError ?? "OAuth error (HTTP {$statusCode})");

            if ($oauthError === '2fa_required' && $hint !== null && $hint !== '') {
                throw new TwoFactorRequiredException(
                    message: $message,
                    statusCode: $statusCode,
                    uuid: $hint,
                    errorDescription: $errorDescription,
                    rawBody: $rawBody,
                );
            }

            throw new OAuthException(
                message: $message,
                statusCode: $statusCode,
                oauthError: $oauthError,
                errorDescription: $errorDescription,
                hint: $hint,
                rawBody: $rawBody,
            );
        }

        if (
            !isset($decoded['access_token'], $decoded['token_type'], $decoded['expires_in'])
            || !is_string($decoded['access_token'])
            || !is_string($decoded['token_type'])
            || !is_int($decoded['expires_in'])
        ) {
            throw new OAuthException(
                message: 'Missing required token fields in Furgonetka OAuth response.',
                statusCode: $statusCode,
                oauthError: 'invalid_response',
                rawBody: $rawBody,
            );
        }

        $refreshToken = isset($decoded['refresh_token']) && is_string($decoded['refresh_token'])
            ? $decoded['refresh_token']
            : null;

        return new OAuthToken(
            tokenType: $decoded['token_type'],
            expiresIn: $decoded['expires_in'],
            accessToken: $decoded['access_token'],
            refreshToken: $refreshToken,
            issuedAt: $now ?? new DateTimeImmutable(),
        );
    }
}
