<?php

declare(strict_types=1);

namespace Kwarcek\FurgonetkaApi\Tests\Unit;

use Kwarcek\FurgonetkaApi\Auth\CallbackTokenProvider;
use Kwarcek\FurgonetkaApi\Auth\ReturnsSummarySignature;
use Kwarcek\FurgonetkaApi\Auth\StaticTokenProvider;
use Kwarcek\FurgonetkaApi\Config\Environment;
use Kwarcek\FurgonetkaApi\Config\FurgonetkaConfig;
use Kwarcek\FurgonetkaApi\Enum\ApiVersion;
use Kwarcek\FurgonetkaApi\Enum\Language;
use PHPUnit\Framework\TestCase;

final class ConfigAndAuthTest extends TestCase
{
    public function testEnvironmentsMatchOfficialServersAndWebOverrides(): void
    {
        self::assertSame('https://api.furgonetka.pl', Environment::Production->value);
        self::assertSame('https://api.sandbox.furgonetka.pl', Environment::Sandbox->value);
        self::assertSame('https://furgonetka.pl', Environment::Production->webBaseUrl());
        self::assertSame('https://sandbox.furgonetka.pl', Environment::Sandbox->webBaseUrl());
    }

    public function testLanguagesAndApiVersionsMatchOfficialSpec(): void
    {
        self::assertSame('pl_PL', Language::PlPl->value);
        self::assertSame('en_GB', Language::EnGb->value);
        self::assertSame('application/vnd.furgonetka.v1+json', ApiVersion::V1->value);
        self::assertSame('application/vnd.furgonetka.v2+json', ApiVersion::V2->value);
    }

    public function testConfigResolvesBaseUrlsAndImmutableModifiers(): void
    {
        $config = new FurgonetkaConfig(
            environment: Environment::Sandbox,
            accessToken: 'jwt-token',
            applicationToken: 'app-token',
            companyId: 42,
            language: Language::EnGb,
        );

        self::assertSame('https://api.sandbox.furgonetka.pl', $config->apiBaseUrl());
        self::assertSame('https://sandbox.furgonetka.pl', $config->webBaseUrl());
        self::assertSame('jwt-token', $config->resolveAccessToken());
        self::assertSame('app-token', $config->applicationToken);
        self::assertSame('42', $config->companyIdHeader());
        self::assertSame(Language::EnGb, $config->language);

        $updated = $config
            ->withAccessToken('new-jwt')
            ->withCompanyId(99)
            ->withLanguage(Language::PlPl)
            ->withApplicationToken('new-app-token');

        self::assertSame('new-jwt', $updated->resolveAccessToken());
        self::assertSame('99', $updated->companyIdHeader());
        self::assertSame(Language::PlPl, $updated->language);
        self::assertSame('new-app-token', $updated->applicationToken);

        $customBase = new FurgonetkaConfig(
            environment: Environment::Production,
            baseUriOverride: 'https://proxy.example.com/',
            webBaseUriOverride: 'https://web-proxy.example.com/',
        );
        self::assertSame('https://proxy.example.com', $customBase->apiBaseUrl());
        self::assertSame('https://web-proxy.example.com', $customBase->webBaseUrl());
        self::assertNull($customBase->resolveAccessToken());
        self::assertNull($customBase->companyIdHeader());
    }

    public function testTokenProvidersResolveTokens(): void
    {
        $static = new StaticTokenProvider('static-token');
        self::assertSame('static-token', $static->getAccessToken());

        $counter = 0;
        $callback = new CallbackTokenProvider(static function () use (&$counter): string {
            ++$counter;
            return 'dynamic-' . $counter;
        });

        $config = new FurgonetkaConfig(tokenProvider: $callback);
        self::assertSame('dynamic-1', $config->resolveAccessToken());
        self::assertSame('dynamic-2', $config->resolveAccessToken());

        $withStaticToken = $config->withAccessToken('override-token');
        self::assertSame('override-token', $withStaticToken->resolveAccessToken());
        self::assertNull($withStaticToken->tokenProvider);

        $withNewEnv = $config->withEnvironment(Environment::Sandbox);
        self::assertSame(Environment::Sandbox, $withNewEnv->environment);
        self::assertSame($callback, $withNewEnv->tokenProvider);

        $withNewProvider = $withStaticToken
            ->withAccessToken(null)
            ->withTokenProvider(new StaticTokenProvider('switched'));
        self::assertSame('switched', $withNewProvider->resolveAccessToken());
    }

    public function testReturnsSummaryHmacSignatureMatchesOfficialConcatenationOrder(): void
    {
        $companyId = '12345';
        $returnUuid = '0d29d8ab-54da-49b6-b05f-d92b2a15ed0e';
        $configurationUuid = '48077643-b087-43eb-8013-1c188eb0453a';
        $secret = 'super-secret-env-key';

        $expected = hash_hmac('sha256', $companyId . $returnUuid . $configurationUuid, $secret);

        self::assertSame(
            $expected,
            ReturnsSummarySignature::generate($companyId, $returnUuid, $configurationUuid, $secret),
        );
        self::assertSame(
            'Bearer ' . $expected,
            ReturnsSummarySignature::authorizationHeader($companyId, $returnUuid, $configurationUuid, $secret),
        );
        self::assertTrue(
            ReturnsSummarySignature::verify($expected, $companyId, $returnUuid, $configurationUuid, $secret),
        );
        self::assertFalse(
            ReturnsSummarySignature::verify('invalid', $companyId, $returnUuid, $configurationUuid, $secret),
        );
    }
}
