<?php

declare(strict_types=1);

namespace Kwarcek\FurgonetkaApi\Tests\Sandbox;

use Kwarcek\FurgonetkaApi\Config\Environment;
use Kwarcek\FurgonetkaApi\Config\FurgonetkaConfig;
use Kwarcek\FurgonetkaApi\Enum\CommandStatus;
use Kwarcek\FurgonetkaApi\Exception\ApiException;
use Kwarcek\FurgonetkaApi\FurgonetkaClient;
use Kwarcek\FurgonetkaApi\Http\ApiResponse;
use Kwarcek\FurgonetkaApi\OAuth\OAuthClient;
use Kwarcek\FurgonetkaApi\Tests\Sandbox\Support\SandboxCredentials;
use Kwarcek\FurgonetkaApi\Tests\Support\CurlHttpClient;
use Nyholm\Psr7\Factory\Psr17Factory;
use PHPUnit\Framework\TestCase;

abstract class SandboxTestCase extends TestCase
{
    private static ?SandboxCredentials $cachedCredentials = null;
    private static ?string $cachedUserAccessToken = null;
    private static ?string $cachedApplicationAccessToken = null;

    protected function credentials(): SandboxCredentials
    {
        self::$cachedCredentials ??= SandboxCredentials::fromEnvironment();

        return self::$cachedCredentials;
    }

    protected function httpClient(): CurlHttpClient
    {
        return new CurlHttpClient($this->psr17Factory());
    }

    protected function psr17Factory(): Psr17Factory
    {
        return new Psr17Factory();
    }

    protected function requireOAuthClient(): OAuthClient
    {
        $creds = $this->credentials();
        if (!$creds->hasOAuthClientCredentials()) {
            self::markTestSkipped(
                'Pominięto test Sandbox OAuth: uzupełnij FURGONETKA_SANDBOX_CLIENT_ID oraz '
                . 'FURGONETKA_SANDBOX_CLIENT_SECRET w pliku .env.sandbox.',
            );
        }

        /** @var string $clientId */
        $clientId = $creds->clientId;
        /** @var string $clientSecret */
        $clientSecret = $creds->clientSecret;
        $psr17 = $this->psr17Factory();

        return new OAuthClient(
            clientId: $clientId,
            clientSecret: $clientSecret,
            httpClient: $this->httpClient(),
            requestFactory: $psr17,
            streamFactory: $psr17,
            baseUri: $creds->oauthBaseUrl,
        );
    }

    protected function unauthenticatedClient(): FurgonetkaClient
    {
        $creds = $this->credentials();
        $psr17 = $this->psr17Factory();

        return new FurgonetkaClient(
            httpClient: $this->httpClient(),
            requestFactory: $psr17,
            streamFactory: $psr17,
            config: new FurgonetkaConfig(
                environment: Environment::Sandbox,
                baseUriOverride: $creds->baseUrl,
            ),
        );
    }

    protected function requireUserClient(): FurgonetkaClient
    {
        $creds = $this->credentials();
        if (!$creds->canAuthenticateUser()) {
            self::markTestSkipped(
                'Pominięto test Sandbox użytkownika: ustaw FURGONETKA_SANDBOX_ACCESS_TOKEN (lub dane OAuth2 '
                . 'password/refresh_token) w pliku .env.sandbox.',
            );
        }

        $token = $this->resolveUserAccessToken();
        $psr17 = $this->psr17Factory();

        return new FurgonetkaClient(
            httpClient: $this->httpClient(),
            requestFactory: $psr17,
            streamFactory: $psr17,
            config: new FurgonetkaConfig(
                environment: Environment::Sandbox,
                accessToken: $token,
                applicationToken: $creds->applicationToken,
                companyId: $creds->companyId,
                baseUriOverride: $creds->baseUrl,
            ),
        );
    }

    protected function requireApplicationClient(): FurgonetkaClient
    {
        $oauth = $this->requireOAuthClient();
        self::$cachedApplicationAccessToken ??= $oauth->clientCredentials()->accessToken;

        $creds = $this->credentials();
        $psr17 = $this->psr17Factory();

        return new FurgonetkaClient(
            httpClient: $this->httpClient(),
            requestFactory: $psr17,
            streamFactory: $psr17,
            config: new FurgonetkaConfig(
                environment: Environment::Sandbox,
                accessToken: self::$cachedApplicationAccessToken,
                applicationToken: $creds->applicationToken,
                baseUriOverride: $creds->baseUrl,
            ),
        );
    }

    protected function generateUuidV4(): string
    {
        $bytes = random_bytes(16);
        $bytes[6] = chr((ord($bytes[6]) & 0x0f) | 0x40);
        $bytes[8] = chr((ord($bytes[8]) & 0x3f) | 0x80);

        return vsprintf('%s%s-%s-%s-%s-%s%s%s', str_split(bin2hex($bytes), 4));
    }

    /**
     * @param callable(): ApiResponse $poller
     */
    protected function pollCommand(callable $poller, int $maxAttempts = 10, int $sleepMilliseconds = 500): ApiResponse
    {
        $lastResponse = $poller();

        for ($attempt = 1; $attempt < $maxAttempts; ++$attempt) {
            $data = $lastResponse->toArray();
            $statusValue = isset($data['status']) && is_string($data['status']) ? $data['status'] : null;
            $status = $statusValue !== null ? CommandStatus::tryFrom($statusValue) : null;

            if ($status !== CommandStatus::Queueing && $status !== CommandStatus::Running) {
                return $lastResponse;
            }

            usleep($sleepMilliseconds * 1000);
            $lastResponse = $poller();
        }

        return $lastResponse;
    }

    /**
     * @param callable(): ApiResponse $call
     */
    protected function probeEndpoint(string $label, callable $call): void
    {
        try {
            $response = $call();
        } catch (ApiException $e) {
            self::assertGreaterThanOrEqual(400, $e->statusCode, $label);
            self::assertLessThan(500, $e->statusCode, $label);

            return;
        }

        self::assertGreaterThanOrEqual(200, $response->statusCode, $label);
        self::assertLessThan(300, $response->statusCode, $label);
    }

    protected function resolveFirstAvailableServiceId(FurgonetkaClient $client, ?string $preferredCarrier = null): int
    {
        $servicesData = $client->account()->getServices()->toArray();
        /** @var list<mixed> $services */
        $services = isset($servicesData['services']) && is_array($servicesData['services'])
            ? array_values($servicesData['services'])
            : (array_is_list($servicesData) ? $servicesData : []);

        if ($preferredCarrier !== null) {
            foreach ($services as $service) {
                if (
                    is_array($service)
                    && isset($service['id'], $service['service'])
                    && is_int($service['id'])
                    && $service['service'] === $preferredCarrier
                ) {
                    return $service['id'];
                }
            }
        }

        foreach ($services as $service) {
            if (is_array($service) && isset($service['id']) && is_int($service['id'])) {
                return $service['id'];
            }
        }

        self::markTestSkipped('Brak aktywnych usług kurierskich na koncie Sandbox (`GET /account/services`).');
    }

    private function resolveUserAccessToken(): string
    {
        if (self::$cachedUserAccessToken !== null) {
            return self::$cachedUserAccessToken;
        }

        $creds = $this->credentials();
        if ($creds->accessToken !== null) {
            self::$cachedUserAccessToken = $creds->accessToken;

            return self::$cachedUserAccessToken;
        }

        $oauth = $this->requireOAuthClient();

        if ($creds->hasPasswordCredentials()) {
            /** @var string $username */
            $username = $creds->username;
            /** @var string $password */
            $password = $creds->password;
            self::$cachedUserAccessToken = $oauth->passwordGrant($username, $password)->accessToken;

            return self::$cachedUserAccessToken;
        }

        /** @var string $refreshToken */
        $refreshToken = $creds->refreshToken;
        self::$cachedUserAccessToken = $oauth->refreshToken($refreshToken)->accessToken;

        return self::$cachedUserAccessToken;
    }
}
