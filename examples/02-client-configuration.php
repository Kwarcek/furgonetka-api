<?php

declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';

use Kwarcek\FurgonetkaApi\Auth\CallbackTokenProvider;
use Kwarcek\FurgonetkaApi\Auth\StaticTokenProvider;
use Kwarcek\FurgonetkaApi\Config\FurgonetkaConfig;
use Kwarcek\FurgonetkaApi\Enum\Language;
use Kwarcek\FurgonetkaApi\FurgonetkaClient;
use Kwarcek\FurgonetkaApi\OAuth\Dto\OAuthToken;
use Kwarcek\FurgonetkaApi\OAuth\OAuthClient;

try {
    $psr17 = examplePsr17Factory();
    $httpClient = exampleHttpClient();

    $environment = exampleEnvironment();
    exampleSay('API base URL: ' . $environment->value);
    exampleSay('Web base URL: ' . $environment->webBaseUrl());

    $staticClient = new FurgonetkaClient(
        httpClient: $httpClient,
        requestFactory: $psr17,
        streamFactory: $psr17,
        config: new FurgonetkaConfig(
            environment: $environment,
            tokenProvider: new StaticTokenProvider(
                exampleEnv('FURGONETKA_SANDBOX_ACCESS_TOKEN') ?? '',
            ),
            companyId: exampleEnv('FURGONETKA_SANDBOX_COMPANY_ID'),
            language: Language::PlPl,
        ),
    );

    $oauth = exampleEnv('FURGONETKA_SANDBOX_CLIENT_ID') !== null
        && exampleEnv('FURGONETKA_SANDBOX_CLIENT_SECRET') !== null
        ? exampleOAuthClient()
        : null;
    /** @var OAuthToken|null $cachedToken */
    $cachedToken = null;
    $currentRefreshToken = exampleEnv('FURGONETKA_SANDBOX_REFRESH_TOKEN');
    $refreshingClient = new FurgonetkaClient(
        httpClient: $httpClient,
        requestFactory: $psr17,
        streamFactory: $psr17,
        config: new FurgonetkaConfig(
            environment: $environment,
            tokenProvider: new CallbackTokenProvider(
                static function () use ($oauth, &$cachedToken, &$currentRefreshToken): ?string {
                    if (!$oauth instanceof OAuthClient || $currentRefreshToken === null) {
                        return exampleEnv('FURGONETKA_SANDBOX_ACCESS_TOKEN');
                    }
                    if ($cachedToken instanceof OAuthToken && !$cachedToken->isExpired(leewaySeconds: 60)) {
                        return $cachedToken->accessToken;
                    }
                    $cachedToken = $oauth->refreshToken($currentRefreshToken);
                    $currentRefreshToken = $cachedToken->refreshToken ?? $currentRefreshToken;

                    return $cachedToken->accessToken;
                },
            ),
        ),
    );

    $englishClient = $staticClient->withConfig(
        $staticClient->config()
            ->withLanguage(Language::EnGb)
            ->withCompanyId(exampleEnv('FURGONETKA_SANDBOX_COMPANY_ID')),
    );
    $countries = $englishClient->configuration()->getAllowedCountries()->toArray();
    exampleSay('Allowed countries (EN) received: ' . count($countries) . ' entries');

    exampleSay('Resolved base URL: ' . $englishClient->config()->apiBaseUrl());
    exampleSay('Transport config environment: ' . $englishClient->transport()->config()->environment->value);

    $resources = [
        'account' => $refreshingClient->account(),
        'partner' => $refreshingClient->partner(),
        'carriers' => $refreshingClient->carriers(),
        'packages' => $refreshingClient->packages(),
        'configuration' => $refreshingClient->configuration(),
        'auctions' => $refreshingClient->auctions(),
        'pudo' => $refreshingClient->pudo(),
        'parcelLockers' => $refreshingClient->parcelLockers(),
        'queue' => $refreshingClient->queue(),
        'ecommerceMap' => $refreshingClient->ecommerceMap(),
        'ecommerceReturns' => $refreshingClient->ecommerceReturns(),
        'files' => $refreshingClient->files(),
        'points' => $refreshingClient->points(),
        'printing' => $refreshingClient->printing(),
        'regulations' => $refreshingClient->regulations(),
        'payments' => $refreshingClient->payments(),
    ];
    foreach ($resources as $accessor => $resource) {
        exampleSay("Accessor {$accessor}(): " . $resource::class);
    }

    exampleSay('02-client-configuration.php finished');
} catch (Throwable $e) {
    exampleFailed($e);
}
