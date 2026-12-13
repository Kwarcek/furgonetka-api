<?php

declare(strict_types=1);

namespace Kwarcek\FurgonetkaApi\Tests\Sandbox;

use Kwarcek\FurgonetkaApi\Enum\ApiVersion;
use Kwarcek\FurgonetkaApi\Enum\Language;
use Kwarcek\FurgonetkaApi\Enum\RegulationsType;
use Kwarcek\FurgonetkaApi\Enum\StatementPlace;
use Kwarcek\FurgonetkaApi\Exception\ApiException;
use Kwarcek\FurgonetkaApi\Exception\AuthenticationException;

final class SandboxPublicAndConfigurationTest extends SandboxTestCase
{
    public function testConfigurationEndpointsInPolishAndEnglishAndRateLimitHeaders(): void
    {
        $client = $this->requireUserClient();

        $countriesPl = $client->configuration()->getAllowedCountries();
        self::assertSame(200, $countriesPl->statusCode);
        self::assertNotEmpty($countriesPl->toArray());

        $englishClient = $client->withConfig($client->config()->withLanguage(Language::EnGb));
        $countriesEn = $englishClient->configuration()->getAllowedCountries();
        self::assertSame(200, $countriesEn->statusCode);
        self::assertNotEmpty($countriesEn->toArray());

        $dictionary = $client->configuration()->getDictionary();
        self::assertSame(200, $dictionary->statusCode);
        self::assertNotEmpty($dictionary->toArray());
        if ($dictionary->rateLimit->limit !== null) {
            self::assertGreaterThan(0, $dictionary->rateLimit->limit);
            self::assertNotNull($dictionary->rateLimit->remaining);
        }

        $svcStatementsV1 = $client->configuration()->getServicesStatements(['country_relation' => 'national']);
        self::assertSame(200, $svcStatementsV1->statusCode);

        $svcStatementsV2 = $client->configuration()->getServicesStatements(['country_relation' => 'national'], ApiVersion::V2);
        self::assertSame(200, $svcStatementsV2->statusCode);

        foreach ([StatementPlace::Contact, StatementPlace::ContactGielda, StatementPlace::Messages, StatementPlace::OrderSummary] as $place) {
            $statements = $client->configuration()->getStatements($place);
            self::assertSame(200, $statements->statusCode, 'place=' . $place->value);
        }
    }

    public function testPointsMapSearchesParcelMachinesAndServicePoints(): void
    {
        $client = $this->unauthenticatedClient();

        $warsawMachines = $client->points()->getPointsMap([
            'location' => [
                'coordinates' => [
                    'latitude' => 52.2297,
                    'longitude' => 21.0122,
                ],
            ],
            'filters' => [
                'services' => ['inpost'],
                'type' => 'parcel_machine',
            ],
        ]);
        self::assertSame(200, $warsawMachines->statusCode);
        self::assertIsArray($warsawMachines->data);

        $gdanskPoints = $client->points()->getPointsMap([
            'location' => [
                'coordinates' => [
                    'latitude' => 54.3520,
                    'longitude' => 18.6466,
                ],
            ],
            'filters' => [
                'services' => ['dpd', 'orlen'],
                'type' => 'service_point',
            ],
        ]);
        self::assertSame(200, $gdanskPoints->statusCode);
        self::assertIsArray($gdanskPoints->data);
    }

    public function testEcommerceReturnsWebServerRouteOnSandbox(): void
    {
        $client = $this->unauthenticatedClient();
        $shopDomain = $this->credentials()->shopDomain;

        $builtUrl = $client->ecommerceReturns()->buildReturnFormUrl(
            shopDomain: $shopDomain,
            userEmail: 'klient@example.com',
            orderNumber: 'SANDBOX-100',
        );
        self::assertStringStartsWith('https://sandbox.furgonetka.pl/zwrot-zakupow/', $builtUrl);

        try {
            $response = $client->ecommerceReturns()->getReturnRoute(
                shopDomain: $shopDomain,
                userEmail: 'klient@example.com',
                orderNumber: 'SANDBOX-100',
            );
            self::assertContains($response->statusCode, [200, 301, 302, 303, 307, 308]);
        } catch (ApiException $e) {
            self::assertContains($e->statusCode, [400, 404]);
        }
    }

    public function testPaymentsChannelsAndRegulationsReadActions(): void
    {
        $client = $this->requireUserClient();

        $channels = $client->payments()->getChannels();
        self::assertSame(200, $channels->statusCode);

        $channelsWithAmount = $client->payments()->getChannels(100.0);
        self::assertSame(200, $channelsWithAmount->statusCode);

        $channelsData = $channels->toArray();
        $channelsList = $channelsData['channels'] ?? null;
        self::assertIsArray($channelsList);
        $firstChannel = $channelsList[0] ?? null;
        self::assertIsArray($firstChannel);
        $channelId = isset($firstChannel['id']) && is_int($firstChannel['id']) ? $firstChannel['id'] : 1;

        $paymentRegs = $client->payments()->getUnacceptedPaymentRegulations($channelId);
        self::assertSame(200, $paymentRegs->statusCode);

        $carrierRegs = $client->regulations()->getRegulations(RegulationsType::Settings, false);
        self::assertSame(200, $carrierRegs->statusCode);
    }

    public function testUnauthenticatedCallToProtectedEndpointThrowsAuthenticationException(): void
    {
        $unauth = $this->unauthenticatedClient();

        $this->expectException(AuthenticationException::class);
        $unauth->account()->getNotifications();
    }
}
