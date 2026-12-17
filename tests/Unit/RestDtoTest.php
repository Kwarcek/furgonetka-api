<?php

declare(strict_types=1);

namespace Kwarcek\FurgonetkaApi\Tests\Unit;

use InvalidArgumentException;
use Kwarcek\FurgonetkaApi\Config\Environment;
use Kwarcek\FurgonetkaApi\Config\FurgonetkaConfig;
use Kwarcek\FurgonetkaApi\Dto\Account\AddressBookEntryRequest;
use Kwarcek\FurgonetkaApi\Dto\Package\CalculatePriceRequest;
use Kwarcek\FurgonetkaApi\Dto\Package\CreatePackageRequest;
use Kwarcek\FurgonetkaApi\Dto\Package\LabelOptions;
use Kwarcek\FurgonetkaApi\Dto\Package\OrderCommandRequest;
use Kwarcek\FurgonetkaApi\Dto\Package\PackageAddress;
use Kwarcek\FurgonetkaApi\Dto\Package\PackageReference;
use Kwarcek\FurgonetkaApi\Dto\Package\Parcel;
use Kwarcek\FurgonetkaApi\Dto\Package\UpdatePackageRequest;
use Kwarcek\FurgonetkaApi\Dto\Points\Coordinates;
use Kwarcek\FurgonetkaApi\Dto\Points\PointsFilter;
use Kwarcek\FurgonetkaApi\Dto\Points\PointsLocation;
use Kwarcek\FurgonetkaApi\Dto\Points\PointsMapRequest;
use Kwarcek\FurgonetkaApi\Enum\LabelFileFormat;
use Kwarcek\FurgonetkaApi\Enum\LabelPageFormat;
use Kwarcek\FurgonetkaApi\Enum\PackageType;
use Kwarcek\FurgonetkaApi\FurgonetkaClient;
use Kwarcek\FurgonetkaApi\Tests\Support\MockHttpClient;
use Nyholm\Psr7\Factory\Psr17Factory;
use PHPUnit\Framework\TestCase;

final class RestDtoTest extends TestCase
{
    public function testPackageAddressRoundTripFiltersNullOptionals(): void
    {
        $address = new PackageAddress(
            street: 'Marszałkowska 1',
            postcode: '00-001',
            city: 'Warszawa',
            name: 'Jan Nadawca',
            countryCode: 'PL',
            phone: '500100200',
        );

        $expected = [
            'name' => 'Jan Nadawca',
            'street' => 'Marszałkowska 1',
            'postcode' => '00-001',
            'city' => 'Warszawa',
            'country_code' => 'PL',
            'phone' => '500100200',
        ];
        self::assertSame($expected, $address->toArray());
        self::assertSame($expected, $address->jsonSerialize());

        $parsed = PackageAddress::fromArray($expected + ['company' => 123, 'point' => 'P1']);
        self::assertSame('Jan Nadawca', $parsed->name);
        self::assertNull($parsed->company);
        self::assertSame('P1', $parsed->point);
        self::assertSame($expected + ['point' => 'P1'], $parsed->toArray());
    }

    public function testPackageAddressFromArrayThrowsOnMissingRequiredFields(): void
    {
        foreach (['street', 'postcode', 'city'] as $missing) {
            $data = ['street' => 'Polna 1', 'postcode' => '00-001', 'city' => 'Warszawa'];
            unset($data[$missing]);

            try {
                PackageAddress::fromArray($data);
                self::fail("Expected InvalidArgumentException for missing '{$missing}'.");
            } catch (InvalidArgumentException $e) {
                self::assertStringContainsString($missing, $e->getMessage());
            }
        }

        $this->expectException(InvalidArgumentException::class);
        PackageAddress::fromArray(['street' => 42, 'postcode' => '00-001', 'city' => 'Warszawa']);
    }

    public function testParcelRoundTripV1AndV2AndUnknownTypePassthrough(): void
    {
        $v1 = Parcel::fromArray([
            'width' => 20,
            'depth' => 30,
            'height' => 15,
            'weight' => 2,
            'description' => 'Książki',
            'quantity' => 'ignored',
        ]);
        self::assertSame(2.0, $v1->weight);
        self::assertNull($v1->type);
        self::assertNull($v1->quantity);
        self::assertSame(
            ['width' => 20, 'depth' => 30, 'height' => 15, 'weight' => 2.0, 'description' => 'Książki'],
            $v1->toArray(),
        );

        $v2 = Parcel::fromArray(['type' => 'donkey', 'value' => 100]);
        self::assertSame(PackageType::Dox, PackageType::tryFrom('dox'));
        self::assertSame('donkey', $v2->type);
        self::assertSame(['value' => 100.0, 'type' => 'donkey'], $v2->toArray());

        $typed = new Parcel(weight: 10.5, type: PackageType::Pallet);
        self::assertSame(['weight' => 10.5, 'type' => 'pallet'], $typed->toArray());
        self::assertSame($typed->toArray(), $typed->jsonSerialize());
    }

    public function testCreatePackageRequestFromArrayRoundTrip(): void
    {
        $sample = $this->sampleCreatePackagePayload();
        $request = CreatePackageRequest::fromArray($sample);

        self::assertSame(1, $request->serviceId);
        self::assertSame(PackageType::Package, $request->type);
        self::assertCount(1, $request->parcels);
        self::assertSame('Jan Nadawca', $request->pickup->name);
        self::assertSame('Jan Nadawca', $request->sender?->name);

        $expected = $sample;
        /** @var list<array<string, mixed>> $expectedParcels */
        $expectedParcels = $expected['parcels'];
        $expectedParcels[0]['weight'] = 2.5;
        $expected['parcels'] = $expectedParcels;
        self::assertEquals($expected, $request->toArray());
        self::assertEquals($expected, $request->jsonSerialize());
    }

    public function testCreatePackageRequestConstructorSerializationOmitsNulls(): void
    {
        $request = new CreatePackageRequest(
            serviceId: 7,
            pickup: new PackageAddress(street: 'Polna 1', postcode: '00-001', city: 'Warszawa'),
            receiver: new PackageAddress(street: 'Długa 2', postcode: '80-300', city: 'Gdańsk'),
            parcels: [new Parcel(width: 10, weight: 1.0)],
        );

        self::assertSame(['pickup', 'receiver', 'service_id', 'parcels'], array_keys($request->toArray()));
        self::assertSame(
            ['pickup', 'receiver', 'service_id', 'parcels'],
            array_keys($request->jsonSerialize()),
        );
    }

    public function testCreatePackageRequestValidation(): void
    {
        $valid = $this->sampleCreatePackagePayload();

        $cases = [
            'missing service_id' => array_diff_key($valid, ['service_id' => true]),
            'missing pickup' => array_diff_key($valid, ['pickup' => true]),
            'missing parcels' => array_diff_key($valid, ['parcels' => true]),
            'empty parcels' => [...$valid, 'parcels' => []],
            'non-array parcels' => [...$valid, 'parcels' => [123]],
        ];
        foreach ($cases as $data) {
            try {
                CreatePackageRequest::fromArray($data);
                self::fail('Expected InvalidArgumentException.');
            } catch (InvalidArgumentException) {
                $this->addToAssertionCount(1);
            }
        }

        $this->expectException(InvalidArgumentException::class);
        new CreatePackageRequest(
            serviceId: 1,
            pickup: new PackageAddress(street: 'A 1', postcode: '00-001', city: 'Warszawa'),
            receiver: new PackageAddress(street: 'B 1', postcode: '00-002', city: 'Warszawa'),
            parcels: [],
        );
    }

    public function testCreatePackageRequestIgnoresInvalidPassthroughTypes(): void
    {
        $sample = $this->sampleCreatePackagePayload();
        $sample['files_uuids'] = 'not-a-list';
        $sample['photos'] = [123, null];
        $sample['tires'] = ['not-an-array'];
        $sample['duty'] = 'not-an-array';
        $sample['type'] = 'hovercraft';

        $request = CreatePackageRequest::fromArray($sample);

        self::assertNull($request->filesUuids);
        self::assertNull($request->photos);
        self::assertNull($request->tires);
        self::assertNull($request->duty);
        self::assertSame('hovercraft', $request->type);
    }

    public function testCalculatePriceRequestWithDtoAndArrayPackage(): void
    {
        $package = CreatePackageRequest::fromArray($this->sampleCreatePackagePayload());

        $dtoRequest = new CalculatePriceRequest(
            package: $package,
            services: ['dpd', 'inpost'],
            serviceIds: [3, 4],
        );
        $wire = $dtoRequest->toArray();
        $services = $wire['services'] ?? null;
        self::assertIsArray($services);
        self::assertSame(['dpd', 'inpost'], $services['service'] ?? null);
        self::assertSame([3, 4], $services['service_id'] ?? null);
        $packageWire = $wire['package'] ?? null;
        self::assertIsArray($packageWire);
        self::assertSame(1, $packageWire['service_id'] ?? null);

        $arrayRequest = new CalculatePriceRequest(package: ['service_id' => 9]);
        self::assertSame(['package' => ['service_id' => 9]], $arrayRequest->toArray());

        $parsed = CalculatePriceRequest::fromArray([
            'package' => $this->sampleCreatePackagePayload(),
            'services' => ['service' => ['dpd', 5], 'service_id' => [3, 'x']],
        ]);
        self::assertInstanceOf(CreatePackageRequest::class, $parsed->package);
        self::assertSame(['dpd'], $parsed->services);
        self::assertSame([3], $parsed->serviceIds);

        $this->expectException(InvalidArgumentException::class);
        CalculatePriceRequest::fromArray(['services' => []]);
    }

    public function testUpdatePackageRequestPartialPayload(): void
    {
        $partial = UpdatePackageRequest::fromArray(['user_reference_number' => 'REF-1']);
        self::assertSame(['user_reference_number' => 'REF-1'], $partial->toArray());
        self::assertSame(['user_reference_number' => 'REF-1'], $partial->jsonSerialize());

        $full = UpdatePackageRequest::fromArray($this->sampleCreatePackagePayload());
        self::assertSame(1, $full->serviceId);
        self::assertCount(1, $full->parcels ?? []);

        $invalid = UpdatePackageRequest::fromArray([
            'pickup' => 'not-an-array',
            'parcels' => [123],
            'files_uuids' => [42],
            'tires' => 'nope',
            'duty' => 42,
            'payer' => ['cost_center' => 'CC1'],
        ]);
        self::assertNull($invalid->pickup);
        self::assertNull($invalid->parcels);
        self::assertNull($invalid->filesUuids);
        self::assertNull($invalid->tires);
        self::assertNull($invalid->duty);
        self::assertSame(['cost_center' => 'CC1'], $invalid->payer);

        try {
            UpdatePackageRequest::fromArray(['pickup' => ['street' => 'only-street']]);
            self::fail('Expected InvalidArgumentException for incomplete pickup address.');
        } catch (InvalidArgumentException) {
            $this->addToAssertionCount(1);
        }

        $this->expectException(InvalidArgumentException::class);
        new UpdatePackageRequest(parcels: []);
    }

    public function testOrderCommandRequestAndNestedDtos(): void
    {
        $request = new OrderCommandRequest(
            packages: [new PackageReference(id: 555), new PackageReference(id: '666')],
            label: new LabelOptions(pageFormat: LabelPageFormat::A6, fileFormat: LabelFileFormat::Pdf),
            skipEmailSend: true,
        );
        $expected = [
            'packages' => [['id' => 555], ['id' => '666']],
            'label' => ['page_format' => 'a6', 'file_format' => 'pdf'],
            'skip_email_send' => true,
        ];
        self::assertSame($expected, $request->toArray());
        self::assertSame($expected, $request->jsonSerialize());

        $parsed = OrderCommandRequest::fromArray([
            'packages' => [777, ['id' => '888']],
            'label' => ['page_format' => 'a4', 'file_format' => 'zpl'],
            'only_order_pickup' => false,
        ]);
        self::assertSame(
            [
                'packages' => [['id' => 777], ['id' => '888']],
                'label' => ['page_format' => 'a4', 'file_format' => 'zpl'],
                'only_order_pickup' => false,
            ],
            $parsed->toArray(),
        );

        $reference = PackageReference::fromArray(['id' => 'abc-123']);
        self::assertSame(['id' => 'abc-123'], $reference->toArray());

        $label = LabelOptions::fromArray(['page_format' => 'a3', 'file_format' => 'raw']);
        self::assertSame(['page_format' => 'a3', 'file_format' => 'raw'], $label->toArray());
    }

    public function testOrderCommandValidation(): void
    {
        $cases = [
            [],
            ['packages' => []],
            ['packages' => [null]],
        ];
        foreach ($cases as $data) {
            try {
                OrderCommandRequest::fromArray($data);
                self::fail('Expected InvalidArgumentException.');
            } catch (InvalidArgumentException) {
                $this->addToAssertionCount(1);
            }
        }

        try {
            PackageReference::fromArray(['uuid' => 'no-id']);
            self::fail('Expected InvalidArgumentException.');
        } catch (InvalidArgumentException) {
            $this->addToAssertionCount(1);
        }

        $this->expectException(InvalidArgumentException::class);
        new OrderCommandRequest(packages: []);
    }

    public function testAddressBookEntryRequestRoundTripPreservesFalseFlags(): void
    {
        $sample = [
            'name' => 'Jan Testowy',
            'company' => 'Sandbox SDK',
            'email' => 'jan@example.com',
            'street' => 'Marszałkowska 10',
            'building_number' => '10',
            'flat_number' => '5',
            'postcode' => '00-001',
            'city' => 'Warszawa',
            'country_code' => 'PL',
            'county' => 'Warszawa m.st.',
            'nip' => '5250000000',
            'iban' => 'PL61109010140000071219812874',
            'iban_name' => 'Jan Testowy',
            'phone' => '500100200',
            'point' => 'WAW01',
            'service' => 'inpost',
            'default_pickup' => false,
            'default_my_address' => true,
            'default_sender' => false,
            'is_public' => true,
            'uuid' => '11111111-2222-3333-4444-555555555555',
        ];

        $request = AddressBookEntryRequest::fromArray($sample);
        self::assertEquals($sample, $request->toArray());
        self::assertSame(false, $request->toArray()['default_pickup']);
        self::assertSame($request->toArray(), $request->jsonSerialize());

        try {
            AddressBookEntryRequest::fromArray(['name' => 'No company']);
            self::fail('Expected InvalidArgumentException.');
        } catch (InvalidArgumentException) {
            $this->addToAssertionCount(1);
        }

        $minimal = new AddressBookEntryRequest(company: 'Only company');
        self::assertSame(['company' => 'Only company'], $minimal->toArray());
    }

    public function testPointsMapRequestRoundTripAndValidation(): void
    {
        $sample = [
            'location' => [
                'coordinates' => ['latitude' => 52.2297, 'longitude' => 21],
                'points_max_distance' => 5,
            ],
            'filters' => [
                'services' => ['inpost', 'dpd'],
                'point_types' => ['cod_only'],
                'map_bounds' => ['sw' => ['lat' => 52.0]],
                'type' => 'parcel_machine',
                'country_codes' => ['PL'],
                'point_id' => null,
                'limit' => 50,
            ],
        ];

        $request = PointsMapRequest::fromArray($sample);
        self::assertSame(21.0, $request->location->coordinates?->longitude);
        self::assertSame(5.0, $request->location->pointsMaxDistance);
        self::assertSame(['inpost', 'dpd'], $request->filters->services);
        self::assertNull($request->filters->pointId);

        $wire = $request->toArray();
        $filtersWire = $wire['filters'] ?? null;
        self::assertIsArray($filtersWire);
        self::assertSame(50, $filtersWire['limit'] ?? null);
        self::assertSame('parcel_machine', $filtersWire['type'] ?? null);
        self::assertSame(['sw' => ['lat' => 52.0]], $filtersWire['map_bounds'] ?? null);
        self::assertSame($wire, $request->jsonSerialize());

        $phrase = PointsLocation::fromArray([
            'search_phrase' => 'Warszawa',
            'address' => ['city' => 'Warszawa'],
            'coordinates' => 'not-an-array',
        ]);
        self::assertSame('Warszawa', $phrase->searchPhrase);
        self::assertSame(['city' => 'Warszawa'], $phrase->address);
        self::assertNull($phrase->coordinates);

        $coordinates = new Coordinates(latitude: 1.5, longitude: 2.5);
        self::assertSame(['latitude' => 1.5, 'longitude' => 2.5], $coordinates->toArray());

        try {
            Coordinates::fromArray(['latitude' => 52.2]);
            self::fail('Expected InvalidArgumentException.');
        } catch (InvalidArgumentException) {
            $this->addToAssertionCount(1);
        }

        try {
            PointsMapRequest::fromArray(['location' => []]);
            self::fail('Expected InvalidArgumentException.');
        } catch (InvalidArgumentException) {
            $this->addToAssertionCount(1);
        }

        try {
            PointsFilter::fromArray(['point_types' => ['cod_only']]);
            self::fail('Expected InvalidArgumentException.');
        } catch (InvalidArgumentException) {
            $this->addToAssertionCount(1);
        }

        $this->expectException(InvalidArgumentException::class);
        new PointsFilter(services: []);
    }

    public function testResourcesAcceptDtosWithIdenticalWireFormatAsArrays(): void
    {
        $mock = new MockHttpClient();
        $psr17 = new Psr17Factory();
        $client = new FurgonetkaClient($mock, $psr17, $psr17, new FurgonetkaConfig(
            environment: Environment::Sandbox,
            accessToken: 'dto-token',
        ));

        $create = CreatePackageRequest::fromArray($this->sampleCreatePackagePayload());
        $client->packages()->createPackage($create);
        self::assertSame('POST', $mock->lastRequest()->getMethod());
        self::assertSame('/packages', $mock->lastRequest()->getUri()->getPath());
        self::assertEquals($create->toArray(), $this->decodeLastBody($mock));

        $client->packages()->calculatePrice(new CalculatePriceRequest(
            package: $create,
            services: ['dpd'],
        ));
        self::assertSame('/packages/calculate-price', $mock->lastRequest()->getUri()->getPath());
        self::assertEquals(
            ['package' => $create->toArray(), 'services' => ['service' => ['dpd']]],
            $this->decodeLastBody($mock),
        );

        $client->packages()->updatePackage(555, new UpdatePackageRequest(userReferenceNumber: 'REF-9'));
        self::assertEquals(['user_reference_number' => 'REF-9'], $this->decodeLastBody($mock));

        $client->packages()->putOrderCommand(
            '11111111-2222-3333-4444-555555555555',
            new OrderCommandRequest(packages: [new PackageReference(id: 555)]),
        );
        self::assertEquals(['packages' => [['id' => 555]]], $this->decodeLastBody($mock));

        $client->account()->addAddressBookEntry(new AddressBookEntryRequest(
            company: 'ACME',
            city: 'Warszawa',
        ));
        self::assertEquals(['company' => 'ACME', 'city' => 'Warszawa'], $this->decodeLastBody($mock));

        $points = new PointsMapRequest(
            location: new PointsLocation(coordinates: new Coordinates(latitude: 52.23, longitude: 21.01)),
            filters: new PointsFilter(services: ['inpost'], type: 'parcel_machine'),
        );
        $client->points()->getPointsMap($points);
        self::assertEquals($points->toArray(), $this->decodeLastBody($mock));

        $client->packages()->createPackage(['service_id' => 1]);
        self::assertEquals(['service_id' => 1], $this->decodeLastBody($mock));
    }

    public function testPointOnlyPackageAddressAndPriceCalculationWithoutServiceId(): void
    {
        $pointAddress = PackageAddress::fromArray([
            'name' => 'Jan Odbiorca',
            'service' => 'inpost',
            'point' => 'WAW01M',
            'country_code' => 'PL',
        ]);
        self::assertNull($pointAddress->street);
        self::assertNull($pointAddress->postcode);
        self::assertNull($pointAddress->city);
        self::assertSame('WAW01M', $pointAddress->point);

        $partialAddress = PackageAddress::fromArray(['name' => 'Jan Nadawca'], requireAddressFields: false);
        self::assertSame('Jan Nadawca', $partialAddress->name);
        self::assertNull($partialAddress->street);

        $priceWithoutServiceId = CalculatePriceRequest::fromArray([
            'package' => [
                'pickup' => ['postcode' => '00-001', 'country_code' => 'PL'],
                'receiver' => ['postcode' => '80-300', 'country_code' => 'PL'],
                'parcels' => [
                    ['width' => 10, 'depth' => 20, 'height' => 15, 'weight' => 1.5],
                ],
            ],
            'services' => ['service_id' => [1, 2]],
        ]);
        self::assertInstanceOf(UpdatePackageRequest::class, $priceWithoutServiceId->package);
        $serialized = $priceWithoutServiceId->jsonSerialize();
        self::assertIsArray($serialized['package']);
        self::assertArrayNotHasKey('service_id', $serialized['package']);
        self::assertSame(['service_id' => [1, 2]], $serialized['services']);

        $directUpdatePrice = new CalculatePriceRequest(
            package: UpdatePackageRequest::fromArray(
                ['pickup' => ['postcode' => '00-001']],
                requireAddressFields: false,
            ),
            services: ['dpd'],
        );
        $directSerialized = $directUpdatePrice->jsonSerialize();
        self::assertIsArray($directSerialized['services']);
        self::assertSame(['dpd'], $directSerialized['services']['service']);
    }

    /**
     * @return array<string, mixed>
     */
    private function decodeLastBody(MockHttpClient $mock): array
    {
        /** @var array<string, mixed> $decoded */
        $decoded = json_decode((string) $mock->lastRequest()->getBody(), true, 512, JSON_THROW_ON_ERROR);

        return $decoded;
    }

    /**
     * @return array<string, mixed>
     */
    private function sampleCreatePackagePayload(): array
    {
        return [
            'service_id' => 1,
            'type' => 'package',
            'user_reference_number' => 'SANDBOX-SDK-1',
            'pickup' => [
                'name' => 'Jan Nadawca',
                'street' => 'Marszałkowska 1',
                'postcode' => '00-001',
                'city' => 'Warszawa',
                'country_code' => 'PL',
                'phone' => '500100200',
                'email' => 'nadawca@example.com',
            ],
            'receiver' => [
                'name' => 'Anna Odbiorca',
                'street' => 'Długa 10',
                'postcode' => '80-300',
                'city' => 'Gdańsk',
                'country_code' => 'PL',
                'phone' => '600200300',
                'email' => 'odbiorca@example.com',
            ],
            'sender' => [
                'name' => 'Jan Nadawca',
                'street' => 'Marszałkowska 1',
                'postcode' => '00-001',
                'city' => 'Warszawa',
            ],
            'files_uuids' => ['11111111-2222-3333-4444-555555555555'],
            'parcels' => [
                [
                    'width' => 20,
                    'depth' => 30,
                    'height' => 15,
                    'weight' => 2.5,
                    'description' => 'Książki',
                ],
            ],
            'additional_services' => ['cod' => ['amount' => 100.0], 'fragile' => true],
        ];
    }
}
