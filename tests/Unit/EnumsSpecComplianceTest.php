<?php

declare(strict_types=1);

namespace Kwarcek\FurgonetkaApi\Tests\Unit;

use BackedEnum;
use Kwarcek\FurgonetkaApi\Enum\AuctionCompanyRate;
use Kwarcek\FurgonetkaApi\Enum\AuctionOfferDecision;
use Kwarcek\FurgonetkaApi\Enum\AuctionOpinionType;
use Kwarcek\FurgonetkaApi\Enum\BalanceEffect;
use Kwarcek\FurgonetkaApi\Enum\BalanceProduct;
use Kwarcek\FurgonetkaApi\Enum\CommandStatus;
use Kwarcek\FurgonetkaApi\Enum\Currency;
use Kwarcek\FurgonetkaApi\Enum\LabelFileFormat;
use Kwarcek\FurgonetkaApi\Enum\LabelPageFormat;
use Kwarcek\FurgonetkaApi\Enum\OAuthGrantType;
use Kwarcek\FurgonetkaApi\Enum\PackageDetailsType;
use Kwarcek\FurgonetkaApi\Enum\PackageListType;
use Kwarcek\FurgonetkaApi\Enum\PackageType;
use Kwarcek\FurgonetkaApi\Enum\RegulationsType;
use Kwarcek\FurgonetkaApi\Enum\StatementPlace;
use Kwarcek\FurgonetkaApi\Enum\TrackingState;
use Kwarcek\FurgonetkaApi\Enum\UniversalCourierService;
use Kwarcek\FurgonetkaApi\Enum\WebhookFormat;
use PHPUnit\Framework\TestCase;

final class EnumsSpecComplianceTest extends TestCase
{
    public function testAllEnumsMatchOfficialOpenApiSchemasExactValues(): void
    {
        self::assertSame(
            ['queueing', 'running', 'successful', 'partial_success', 'error'],
            $this->enumValues(CommandStatus::cases()),
        );
        self::assertSame(
            ['sent', 'ordered', 'waiting', 'all', 'storage', 'tracking', 'auction'],
            $this->enumValues(PackageListType::cases()),
        );
        self::assertSame(
            ['sent', 'waiting', 'tracking', 'storage'],
            $this->enumValues(PackageDetailsType::cases()),
        );
        self::assertSame(
            ['waiting', 'ordered', 'collect-problem', 'collected', 'transit', 'delivery', 'delivery-problem', 'delivered', 'unexpected-situation', 'canceled', 'returned', 'ready-for-transport', 'waiting-for-receiver'],
            $this->enumValues(TrackingState::cases()),
        );
        self::assertSame(
            ['pdf', 'zpl', 'epl'],
            $this->enumValues(LabelFileFormat::cases()),
        );
        self::assertSame(
            ['a4', 'a6'],
            $this->enumValues(LabelPageFormat::cases()),
        );
        self::assertSame(
            ['json', 'xml'],
            $this->enumValues(WebhookFormat::cases()),
        );
        self::assertSame(
            ['PLN', 'EUR', 'GBP'],
            $this->enumValues(Currency::cases()),
        );
        self::assertSame(
            ['accept', 'reject'],
            $this->enumValues(AuctionOfferDecision::cases()),
        );
        self::assertSame(
            ['neutral', 'positive', 'negative'],
            $this->enumValues(AuctionCompanyRate::cases()),
        );
        self::assertSame(
            ['order', 'transport'],
            $this->enumValues(AuctionOpinionType::cases()),
        );
        self::assertSame(
            ['plus', 'minus'],
            $this->enumValues(BalanceEffect::cases()),
        );
        self::assertSame(
            ['courier_services', 'hauler_commission', 'point_starter_pack', 'courier_services_non_eu'],
            $this->enumValues(BalanceProduct::cases()),
        );
        self::assertSame(
            ['contact', 'contact_gielda', 'dashboard', 'messages', 'order_summary'],
            $this->enumValues(StatementPlace::cases()),
        );
        self::assertSame(
            ['settings', 'mobileRegister'],
            $this->enumValues(RegulationsType::cases()),
        );
        self::assertSame(
            ['package', 'dox', 'pallet', 'letterprint', 'furniture', 'vehicles', 'machines', 'other'],
            $this->enumValues(PackageType::cases()),
        );
        self::assertSame(
            ['authorization_code', 'refresh_token', 'password', 'client_credentials'],
            $this->enumValues(OAuthGrantType::cases()),
        );
        self::assertSame(
            ['dpd', 'ups', 'gls', 'fedex', 'inpost', 'inpostkurier', 'orlen', 'poczta', 'dhl', 'dhlinternational'],
            $this->enumValues(UniversalCourierService::cases()),
        );
    }

    /**
     * @param list<BackedEnum> $cases
     * @return list<int|string>
     */
    private function enumValues(array $cases): array
    {
        return array_map(static fn (BackedEnum $case): int|string => $case->value, $cases);
    }
}
