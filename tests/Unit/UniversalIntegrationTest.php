<?php

declare(strict_types=1);

namespace Kwarcek\FurgonetkaApi\Tests\Unit;

use InvalidArgumentException;
use Kwarcek\FurgonetkaApi\Enum\UniversalCourierService;
use Kwarcek\FurgonetkaApi\UniversalIntegration\Dto\AddOrderIn;
use Kwarcek\FurgonetkaApi\UniversalIntegration\Dto\AddPaymentIn;
use Kwarcek\FurgonetkaApi\UniversalIntegration\Dto\CheckoutProduct;
use Kwarcek\FurgonetkaApi\UniversalIntegration\Dto\CheckoutProductAttribute;
use Kwarcek\FurgonetkaApi\UniversalIntegration\Dto\InvoiceAddress;
use Kwarcek\FurgonetkaApi\UniversalIntegration\Dto\OrderOut;
use Kwarcek\FurgonetkaApi\UniversalIntegration\Dto\Payment;
use Kwarcek\FurgonetkaApi\UniversalIntegration\Dto\Product;
use Kwarcek\FurgonetkaApi\UniversalIntegration\Dto\Shipping;
use Kwarcek\FurgonetkaApi\UniversalIntegration\Dto\ShippingAddress;
use Kwarcek\FurgonetkaApi\UniversalIntegration\Dto\TrackingDetails;
use Kwarcek\FurgonetkaApi\UniversalIntegration\Dto\TrackingNumberIn;
use PHPUnit\Framework\TestCase;
use ReflectionClass;

final class UniversalIntegrationTest extends TestCase
{
    public function testAllElevenOfficialSchemasMatchPropertyNamesExactly(): void
    {
        /** @var array<string, list<string>> $expectedProperties */
        $expectedProperties = [
            'AddOrderIn' => ['cartId', 'datetimeOrder', 'service', 'point', 'codAmount', 'comment', 'payment', 'shipping', 'shippingAddress', 'invoiceAddress', 'products'],
            'AddPaymentIn' => ['paymentStatus', 'paidAmount'],
            'CheckoutProduct' => ['sourceProductId', 'stockId', 'quantity', 'attributes'],
            'CheckoutProductAttribute' => ['name', 'value', 'id', 'valueId'],
            'InvoiceAddress' => ['company', 'name', 'surname', 'street', 'city', 'postcode', 'countryCode', 'phone', 'email', 'nip'],
            'OrderOut' => ['sourceOrderId', 'sourceClientId', 'datetimeOrder', 'sourceDatetimeChange', 'service', 'serviceDescription', 'status', 'totalPrice', 'shippingCost', 'shippingMethodId', 'shippingTaxRate', 'totalPaid', 'codAmount', 'totalWeight', 'point', 'comment', 'shippingAddress', 'invoiceAddress', 'products', 'paymentDatetime'],
            'Payment' => ['id'],
            'Product' => ['sourceProductId', 'name', 'priceGross', 'priceNet', 'vat', 'taxRate', 'weight', 'quantity', 'width', 'height', 'depth', 'sku', 'gtin', 'imageUrl', 'unit'],
            'Shipping' => ['id'],
            'ShippingAddress' => ['company', 'name', 'surname', 'street', 'city', 'postcode', 'countryCode', 'phone', 'email'],
            'TrackingNumberIn' => ['tracking'],
        ];

        $map = [
            'AddOrderIn' => AddOrderIn::class,
            'AddPaymentIn' => AddPaymentIn::class,
            'CheckoutProduct' => CheckoutProduct::class,
            'CheckoutProductAttribute' => CheckoutProductAttribute::class,
            'InvoiceAddress' => InvoiceAddress::class,
            'OrderOut' => OrderOut::class,
            'Payment' => Payment::class,
            'Product' => Product::class,
            'Shipping' => Shipping::class,
            'ShippingAddress' => ShippingAddress::class,
            'TrackingNumberIn' => TrackingNumberIn::class,
        ];

        self::assertSame(array_keys($expectedProperties), array_keys($map));

        foreach ($map as $schemaName => $className) {
            $expectedProps = $expectedProperties[$schemaName];
            sort($expectedProps);

            $reflection = new ReflectionClass($className);
            $actualProps = [];
            foreach ($reflection->getProperties() as $prop) {
                if ($prop->isPublic()) {
                    $actualProps[] = $prop->getName();
                }
            }
            sort($actualProps);

            self::assertSame($expectedProps, $actualProps, "Schema {$schemaName} properties mismatch");
        }
    }

    public function testDtoRoundTripSerializationAndValidation(): void
    {
        $addOrderPayload = [
            'cartId' => '1',
            'datetimeOrder' => '2021-05-26T08:47:06',
            'service' => 'dpd',
            'point' => 'PL11033',
            'codAmount' => 4920.99,
            'comment' => 'Proszę o szybką wysyłkę',
            'payment' => ['id' => '11'],
            'shipping' => ['id' => '11'],
            'shippingAddress' => [
                'company' => 'Furgonetka.pl',
                'name' => 'Jan',
                'surname' => 'Kowalski',
                'street' => 'Polna 1/2',
                'city' => 'Gdańsk',
                'postcode' => '80-300',
                'countryCode' => 'PL',
                'phone' => '500123456',
                'email' => 'example-integration@furgonetka.pl',
            ],
            'invoiceAddress' => [
                'company' => 'Furgonetka.pl',
                'name' => 'Jan',
                'surname' => 'Kowalski',
                'street' => 'Polna 1/2',
                'city' => 'Gdańsk',
                'postcode' => '80-300',
                'countryCode' => 'PL',
                'phone' => '500123456',
                'email' => 'example-integration@furgonetka.pl',
                'nip' => '5093068848',
            ],
            'products' => [
                [
                    'sourceProductId' => '11',
                    'stockId' => '1',
                    'quantity' => 4.0,
                    'attributes' => [
                        ['name' => 'Rozmiar', 'value' => 'XL', 'id' => '1', 'valueId' => '2'],
                    ],
                ],
            ],
        ];

        $addOrder = AddOrderIn::fromArray($addOrderPayload);
        self::assertSame(UniversalCourierService::Dpd, $addOrder->service);
        self::assertSame($addOrderPayload, $addOrder->jsonSerialize());

        $orderOutPayload = [
            'sourceOrderId' => '10000',
            'sourceClientId' => 100,
            'datetimeOrder' => '2021-05-26T08:47:06',
            'sourceDatetimeChange' => '2021-05-26T08:47:06',
            'service' => 'inpost',
            'serviceDescription' => 'Paczkomaty InPost',
            'status' => 'paid',
            'totalPrice' => 4920.99,
            'shippingCost' => 15.99,
            'shippingMethodId' => '12',
            'shippingTaxRate' => 23.0,
            'totalPaid' => 4920.99,
            'codAmount' => 0.0,
            'totalWeight' => 10.0,
            'point' => 'ADA01N',
            'comment' => 'Brak',
            'shippingAddress' => $addOrderPayload['shippingAddress'],
            'invoiceAddress' => $addOrderPayload['invoiceAddress'],
            'products' => [
                [
                    'sourceProductId' => '11',
                    'name' => 'Opona Zimowa',
                    'priceGross' => 9.99,
                    'priceNet' => 8.12,
                    'taxRate' => 23.0,
                    'weight' => 2.5,
                    'quantity' => 4.0,
                    'width' => 30,
                    'height' => 30,
                    'depth' => 50,
                    'sku' => '12345',
                    'gtin' => '8145705474786',
                    'imageUrl' => 'https://furgonetka.pl/parcel.png',
                    'unit' => 'szt.',
                    'vat' => 23,
                ],
            ],
            'paymentDatetime' => '2020-08-25T13:15:01',
        ];

        $orderOut = OrderOut::fromArray($orderOutPayload);
        self::assertSame(UniversalCourierService::Inpost, $orderOut->service);
        self::assertSame($orderOutPayload, $orderOut->jsonSerialize());

        $payment = AddPaymentIn::fromArray(['paymentStatus' => 'completed', 'paidAmount' => 200.99]);
        self::assertSame(['paymentStatus' => 'completed', 'paidAmount' => 200.99], $payment->jsonSerialize());

        $tracking = TrackingNumberIn::fromArray([
            'tracking' => [
                'number' => 'TRACK-123',
                'courierService' => 'dpd',
            ],
        ]);
        self::assertSame(UniversalCourierService::Dpd, $tracking->tracking->courierService);
        self::assertSame([
            'tracking' => [
                'number' => 'TRACK-123',
                'courierService' => 'dpd',
            ],
        ], $tracking->jsonSerialize());

        self::assertSame(['id' => 'p1'], new Payment('p1')->jsonSerialize());
        self::assertSame(['id' => 's1'], new Shipping('s1')->jsonSerialize());
        self::assertSame(['name' => 'Color'], new CheckoutProductAttribute(name: 'Color')->jsonSerialize());
        self::assertSame(['sourceProductId' => '1'], new CheckoutProduct(sourceProductId: '1')->jsonSerialize());
        self::assertSame('custom', new TrackingDetails('1', 'custom')->jsonSerialize()['courierService']);
        self::assertSame($addOrderPayload['shippingAddress'], $orderOut->shippingAddress->jsonSerialize());
        self::assertSame($addOrderPayload['invoiceAddress'], $orderOut->invoiceAddress?->jsonSerialize());
        self::assertSame('11', $orderOut->products[0]->jsonSerialize()['sourceProductId']);
    }

    public function testValidationErrorsOnMissingRequiredDtoFields(): void
    {
        $validAddr = [
            'street' => 'Polna 1',
            'city' => 'Warszawa',
            'postcode' => '00-001',
            'countryCode' => 'PL',
            'phone' => '500100200',
            'email' => 'a@b.pl',
        ];

        $cases = [
            static fn (): ShippingAddress => ShippingAddress::fromArray([]),
            static fn (): InvoiceAddress => InvoiceAddress::fromArray([]),
            static fn (): Product => Product::fromArray([]),
            static fn (): Product => Product::fromArray(['sourceProductId' => '1']),
            static fn (): Product => Product::fromArray(['sourceProductId' => '1', 'name' => 'A']),
            static fn (): Product => Product::fromArray(['sourceProductId' => '1', 'name' => 'A', 'priceGross' => 1.0]),
            static fn (): OrderOut => OrderOut::fromArray([]),
            static fn (): OrderOut => OrderOut::fromArray(['sourceOrderId' => '1']),
            static fn (): OrderOut => OrderOut::fromArray(['sourceOrderId' => '1', 'datetimeOrder' => '2026-01-01T00:00:00']),
            static fn (): OrderOut => OrderOut::fromArray([
                'sourceOrderId' => '1',
                'datetimeOrder' => '2026-01-01T00:00:00',
                'totalPrice' => 10,
                'totalPaid' => 10,
                'codAmount' => 0,
            ]),
            static fn (): OrderOut => OrderOut::fromArray([
                'sourceOrderId' => '1',
                'datetimeOrder' => '2026-01-01T00:00:00',
                'totalPrice' => 10,
                'totalPaid' => 10,
                'codAmount' => 0,
                'shippingAddress' => $validAddr,
            ]),
            static fn (): AddPaymentIn => AddPaymentIn::fromArray([]),
            static fn (): AddPaymentIn => AddPaymentIn::fromArray(['paymentStatus' => 'ok']),
            static fn (): TrackingDetails => TrackingDetails::fromArray([]),
            static fn (): TrackingDetails => TrackingDetails::fromArray(['number' => '123']),
            static fn (): TrackingNumberIn => TrackingNumberIn::fromArray([]),
        ];

        foreach ($cases as $index => $case) {
            try {
                $case();
                self::fail("Case #{$index} should have thrown InvalidArgumentException.");
            } catch (InvalidArgumentException) {
                $this->addToAssertionCount(1);
            }
        }
    }
}
