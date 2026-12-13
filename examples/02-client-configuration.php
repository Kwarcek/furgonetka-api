<?php

declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';

use Kwarcek\FurgonetkaApi\Auth\CallbackTokenProvider;
use Kwarcek\FurgonetkaApi\Auth\StaticTokenProvider;
use Kwarcek\FurgonetkaApi\Config\Environment;
use Kwarcek\FurgonetkaApi\Config\FurgonetkaConfig;
use Kwarcek\FurgonetkaApi\Enum\Language;
use Kwarcek\FurgonetkaApi\FurgonetkaClient;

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
    $storedRefreshToken = exampleEnv('FURGONETKA_SANDBOX_REFRESH_TOKEN');
    $refreshingClient = new FurgonetkaClient(
        httpClient: $httpClient,
        requestFactory: $psr17,
        streamFactory: $psr17,
        config: new FurgonetkaConfig(
            environment: $environment,
            tokenProvider: new CallbackTokenProvider(
                static function () use ($oauth, $storedRefreshToken): ?string {
                    if ($oauth === null || $storedRefreshToken === null) {
                        return exampleEnv('FURGONETKA_SANDBOX_ACCESS_TOKEN');
                    }
                    return $oauth->refreshToken($storedRefreshToken)->accessToken;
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

    foreach ([
        'account', 'partner', 'carriers', 'packages', 'configuration', 'auctions',
        'pudo', 'parcelLockers', 'queue', 'ecommerceMap', 'ecommerceReturns',
        'files', 'points', 'printing', 'regulations', 'payments',
    ] as $accessor) {
        $resource = $refreshingClient->{$accessor}();
        exampleSay("Accessor {$accessor}(): " . $resource::class);
    }

    exampleSay('02-client-configuration.php finished');
} catch (Throwable $e) {
    exampleFailed($e);
}
