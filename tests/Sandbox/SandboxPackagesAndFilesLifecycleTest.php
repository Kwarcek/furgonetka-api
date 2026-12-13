<?php

declare(strict_types=1);

namespace Kwarcek\FurgonetkaApi\Tests\Sandbox;

use Kwarcek\FurgonetkaApi\Dto\Package\CalculatePriceRequest;
use Kwarcek\FurgonetkaApi\Dto\Package\CreatePackageRequest;
use Kwarcek\FurgonetkaApi\Enum\ApiVersion;
use Kwarcek\FurgonetkaApi\Enum\CommandStatus;
use Kwarcek\FurgonetkaApi\Enum\LabelPageFormat;
use Kwarcek\FurgonetkaApi\Enum\PackageDetailsType;
use Kwarcek\FurgonetkaApi\Enum\PackageListType;
use Kwarcek\FurgonetkaApi\Exception\ApiException;
use Kwarcek\FurgonetkaApi\Exception\ValidationException;
use Kwarcek\FurgonetkaApi\Http\MultipartFile;

final class SandboxPackagesAndFilesLifecycleTest extends SandboxTestCase
{
    public function testValidateAndCalculatePriceInV1AndV2PlusNegativeValidation(): void
    {
        $client = $this->requireUserClient();
        $serviceId = $this->resolveFirstAvailableServiceId($client, 'dpd');

        $v1Payload = $this->buildSamplePackagePayloadV1($serviceId);
        $v2Payload = $this->buildSamplePackagePayloadV2($serviceId);

        $valV1 = $client->packages()->validatePackage(
            CreatePackageRequest::fromArray($v1Payload),
            ApiVersion::V1,
        );
        self::assertContains($valV1->statusCode, [200, 204]);

        $valV2 = $client->packages()->validatePackage(
            CreatePackageRequest::fromArray($v2Payload),
            ApiVersion::V2,
        );
        self::assertContains($valV2->statusCode, [200, 204]);

        $priceV1 = $client->packages()->calculatePrice(
            new CalculatePriceRequest(package: CreatePackageRequest::fromArray($v1Payload)),
            ApiVersion::V1,
        );
        self::assertSame(200, $priceV1->statusCode);
        self::assertNotEmpty($priceV1->toArray());

        $priceV2 = $client->packages()->calculatePrice(
            new CalculatePriceRequest(package: CreatePackageRequest::fromArray($v2Payload)),
            ApiVersion::V2,
        );
        self::assertSame(200, $priceV2->statusCode);
        self::assertNotEmpty($priceV2->toArray());

        $invalidPayload = $v1Payload;
        $pickup = $invalidPayload['pickup'] ?? null;
        self::assertIsArray($pickup);
        unset($pickup['name'], $pickup['company'], $pickup['email'], $pickup['phone']);
        $invalidPayload['pickup'] = $pickup;

        try {
            $client->packages()->validatePackage($invalidPayload, ApiVersion::V1);
            self::fail('Oczekiwano wyjątku ValidationException dla przesyłki bez danych nadawcy.');
        } catch (ValidationException $e) {
            self::assertSame(400, $e->statusCode);
            self::assertNotEmpty($e->errors);
        }
    }

    public function testWaitingPackageFullCrudRegulationsProposalsAndRevalidateCommandLifecycle(): void
    {
        $client = $this->requireUserClient();
        $serviceId = $this->resolveFirstAvailableServiceId($client, 'dpd');
        $payload = $this->buildSamplePackagePayloadV1($serviceId);

        $created = $client->packages()->createPackage(
            CreatePackageRequest::fromArray($payload),
            ApiVersion::V1,
        )->toArray();
        $packageId = $this->extractPackageId($created);
        self::assertGreaterThan(0, $packageId);

        try {
            $details = $client->packages()->getPackage($packageId, false, PackageDetailsType::Waiting);
            self::assertSame(200, $details->statusCode);

            $list = $client->packages()->listPackages(
                limit: 10,
                listType: PackageListType::Waiting,
                filters: ['interval' => 'today'],
            );
            self::assertSame(200, $list->statusCode);

            $updatedPayload = $payload;
            $updatedPayload['user_reference_number'] = 'SANDBOX-UPD-' . $packageId;
            $updated = $client->packages()->updatePackage($packageId, $updatedPayload, ApiVersion::V1);
            self::assertSame(200, $updated->statusCode);

            $regulations = $client->packages()->getRegulationsForPackages([$packageId]);
            self::assertSame(200, $regulations->statusCode);

            $proposals = $client->packages()->getPickupDateProposals([
                'packages' => [['id' => (string) $packageId]],
            ]);
            self::assertSame(200, $proposals->statusCode);

            $cmdUuid = $this->generateUuidV4();
            $putCmd = $client->packages()->putRevalidateCommand($cmdUuid, [
                'packages' => [['id' => (string) $packageId]],
            ]);
            self::assertContains($putCmd->statusCode, [200, 201, 202]);

            $polled = $this->pollCommand(
                static fn (): \Kwarcek\FurgonetkaApi\Http\ApiResponse => $client->packages()->getRevalidateCommand($cmdUuid),
            );
            self::assertSame(200, $polled->statusCode);
        } finally {
            $deleted = $client->packages()->deletePackage($packageId);
            self::assertContains($deleted->statusCode, [200, 204]);
        }
    }

    public function testAsyncCreatePackageCommandAndMassDeleteLifecycle(): void
    {
        $client = $this->requireUserClient();
        $serviceId = $this->resolveFirstAvailableServiceId($client, 'dpd');
        $cmdUuid = $this->generateUuidV4();

        $putRes = $client->packages()->putCreatePackageCommand(
            uuid: $cmdUuid,
            payload: $this->buildSamplePackagePayloadV1($serviceId),
            version: ApiVersion::V1,
        );
        self::assertContains($putRes->statusCode, [200, 201, 202]);

        $statusRes = $this->pollCommand(
            static fn (): \Kwarcek\FurgonetkaApi\Http\ApiResponse => $client->packages()->getCreatePackageCommand($cmdUuid),
        );
        self::assertSame(200, $statusRes->statusCode);
        $statusArr = $statusRes->toArray();

        $createdId = $this->extractPackageId($statusArr);
        if ($createdId > 0) {
            $massDeleteRes = $client->packages()->deletePackages([
                'packages' => [['id' => (string) $createdId]],
            ]);
            self::assertContains($massDeleteRes->statusCode, [200, 204]);
        }
    }

    public function testOptionalOrderLabelProtocolTrackingAndCancelLifecycle(): void
    {
        if (!$this->credentials()->enableOrdering) {
            self::markTestSkipped(
                'Pominięto test zamawiania przesyłki: ustaw FURGONETKA_SANDBOX_ENABLE_ORDERING=true '
                . 'w .env.sandbox, aby przetestować pełne zamówienie, etykietę PDF, protokół i anulowanie.',
            );
        }

        $client = $this->requireUserClient();
        $serviceId = $this->resolveFirstAvailableServiceId($client, 'dpd');
        $created = $client->packages()->createPackage($this->buildSamplePackagePayloadV1($serviceId))->toArray();
        $packageId = $this->extractPackageId($created);
        self::assertGreaterThan(0, $packageId);

        $orderUuid = $this->generateUuidV4();
        $client->packages()->putOrderCommand($orderUuid, [
            'packages' => [['id' => (string) $packageId]],
            'label' => ['page_format' => 'a6', 'file_format' => 'pdf'],
            'skip_email_send' => true,
        ]);

        $orderStatus = $this->pollCommand(
            static fn (): \Kwarcek\FurgonetkaApi\Http\ApiResponse => $client->packages()->getOrderCommand($orderUuid),
            maxAttempts: 20,
            sleepMilliseconds: 750,
        )->toArray();

        $statusEnum = isset($orderStatus['status']) && is_string($orderStatus['status'])
            ? CommandStatus::tryFrom($orderStatus['status'])
            : null;
        self::assertContains($statusEnum, [CommandStatus::Successful, CommandStatus::PartialSuccess]);

        try {
            $label = $client->packages()->getLabel($packageId, LabelPageFormat::A6);
            if ($label->statusCode === 200) {
                self::assertStringStartsWith('%PDF-', $label->rawBody);
            }

            $tracking = $client->packages()->getTracking($packageId);
            self::assertSame(200, $tracking->statusCode);

            $protocol = $client->packages()->generateProtocol([
                'packages' => [['id' => (string) $packageId]],
            ]);
            self::assertContains($protocol->statusCode, [200, 204]);
        } finally {
            $cancelUuid = $this->generateUuidV4();
            $client->packages()->putCancelCommand($cancelUuid, [
                'packages' => [['id' => (string) $packageId]],
            ]);
            $this->pollCommand(static fn (): \Kwarcek\FurgonetkaApi\Http\ApiResponse => $client->packages()->getCancelCommand($cancelUuid));
        }
    }

    public function testMultipartFileUploadAndFileCommandStatusPolling(): void
    {
        $client = $this->requireUserClient();
        $fileUuid = $this->generateUuidV4();

        $tinyPng = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==', true);

        $uploadRes = $client->files()->uploadFile(
            uuid: $fileUuid,
            file: new MultipartFile('sandbox-photo.png', $tinyPng, 'image/png'),
            type: 'packagePhoto',
        );
        self::assertContains($uploadRes->statusCode, [200, 201, 202]);

        $summaryRes = $this->pollCommand(
            static fn (): \Kwarcek\FurgonetkaApi\Http\ApiResponse => $client->files()->getFileCommands([$fileUuid]),
        );
        self::assertSame(200, $summaryRes->statusCode);
    }

    public function testFileImportSummaryAndMissingPackageErrorContract(): void
    {
        $client = $this->requireUserClient();

        $importSummary = $client->packages()->getFileImportSummary();
        self::assertSame(200, $importSummary->statusCode);

        try {
            $client->packages()->getPackage(999999999);
            self::fail('Oczekiwano wyjątku ApiException dla nieistniejącej przesyłki.');
        } catch (ApiException $e) {
            self::assertContains($e->statusCode, [400, 404]);
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function buildSamplePackagePayloadV1(int $serviceId): array
    {
        return [
            'service_id' => $serviceId,
            'type' => 'package',
            'user_reference_number' => 'SANDBOX-SDK-' . substr(bin2hex(random_bytes(3)), 0, 6),
            'pickup' => [
                'company' => 'Nadawca Sandbox',
                'name' => 'Jan Nadawca',
                'street' => 'Marszałkowska 1',
                'postcode' => '00-001',
                'city' => 'Warszawa',
                'country_code' => 'PL',
                'phone' => '500100200',
                'email' => 'nadawca.sandbox@example.com',
            ],
            'receiver' => [
                'company' => 'Odbiorca Sandbox',
                'name' => 'Anna Odbiorca',
                'street' => 'Długa 10',
                'postcode' => '80-827',
                'city' => 'Gdańsk',
                'country_code' => 'PL',
                'phone' => '600200300',
                'email' => 'odbiorca.sandbox@example.com',
            ],
            'parcels' => [
                [
                    'width' => 20,
                    'depth' => 30,
                    'height' => 15,
                    'weight' => 2.0,
                    'description' => 'Materiały testowe SDK',
                ],
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function buildSamplePackagePayloadV2(int $serviceId): array
    {
        $payload = $this->buildSamplePackagePayloadV1($serviceId);
        unset($payload['type']);
        $payload['parcels'] = [
            [
                'type' => 'package',
                'width' => 20,
                'depth' => 30,
                'height' => 15,
                'weight' => 2.0,
                'description' => 'Materiały testowe SDK V2',
            ],
        ];

        return $payload;
    }

    /**
     * @param array<mixed> $data
     */
    private function extractPackageId(array $data): int
    {
        foreach (['package_id', 'id'] as $key) {
            if (isset($data[$key]) && (is_int($data[$key]) || (is_string($data[$key]) && ctype_digit($data[$key])))) {
                return (int) $data[$key];
            }
        }

        if (isset($data['package']) && is_array($data['package'])) {
            return $this->extractPackageId($data['package']);
        }

        return 0;
    }
}
