<?php

declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';

use Kwarcek\FurgonetkaApi\Dto\Package\CalculatePriceRequest;
use Kwarcek\FurgonetkaApi\Dto\Package\CreatePackageRequest;
use Kwarcek\FurgonetkaApi\Dto\Package\LabelOptions;
use Kwarcek\FurgonetkaApi\Dto\Package\OrderCommandRequest;
use Kwarcek\FurgonetkaApi\Dto\Package\PackageAddress;
use Kwarcek\FurgonetkaApi\Dto\Package\PackageReference;
use Kwarcek\FurgonetkaApi\Dto\Package\Parcel;
use Kwarcek\FurgonetkaApi\Enum\ApiVersion;
use Kwarcek\FurgonetkaApi\Enum\CommandStatus;
use Kwarcek\FurgonetkaApi\Enum\LabelFileFormat;
use Kwarcek\FurgonetkaApi\Enum\LabelPageFormat;
use Kwarcek\FurgonetkaApi\Enum\PackageType;
use Kwarcek\FurgonetkaApi\Exception\ApiException;
use Kwarcek\FurgonetkaApi\Http\ApiResponse;

try {
    $client = exampleClient();

    $services = $client->account()->getServices()->toArray();
    $serviceList = isset($services['services']) && is_array($services['services'])
        ? $services['services']
        : $services;
    $serviceId = 0;
    foreach ($serviceList as $service) {
        if (is_array($service) && isset($service['id']) && is_int($service['id'])) {
            $serviceId = $service['id'];
            if (($service['service'] ?? null) === 'dpd') {
                break;
            }
        }
    }
    if ($serviceId === 0) {
        throw new RuntimeException('No active courier service on this Sandbox account.');
    }

    $request = new CreatePackageRequest(
        serviceId: $serviceId,
        pickup: new PackageAddress(
            street: 'Marszałkowska 1',
            postcode: '00-001',
            city: 'Warszawa',
            name: 'Jan Nadawca',
            countryCode: 'PL',
            email: 'nadawca@example.com',
            phone: '500100200',
        ),
        receiver: new PackageAddress(
            street: 'Długa 10',
            postcode: '80-300',
            city: 'Gdańsk',
            name: 'Anna Odbiorca',
            countryCode: 'PL',
            email: 'odbiorca@example.com',
            phone: '600200300',
        ),
        parcels: [new Parcel(width: 20, depth: 30, height: 15, weight: 2.5, description: 'Książki')],
        userReferenceNumber: 'LIFECYCLE-' . substr(bin2hex(random_bytes(3)), 0, 6),
        type: PackageType::Package,
    );

    $client->packages()->calculatePrice(
        new CalculatePriceRequest(package: $request),
        ApiVersion::V1,
    );
    $client->packages()->validatePackage($request, ApiVersion::V1);
    exampleSay('Priced and validated with service ' . $serviceId);

    $created = $client->packages()->createPackage($request)->toArray();
    $rawPackageId = $created['package_id'] ?? $created['id'] ?? null;
    $packageId = is_int($rawPackageId)
        ? $rawPackageId
        : (is_string($rawPackageId) && ctype_digit($rawPackageId) ? (int) $rawPackageId : 0);
    if ($packageId === 0) {
        throw new RuntimeException('API did not return a package id.');
    }
    exampleSay(
        'Created waiting package '
        . $packageId
        . ' (reuse it in 04-package-commands.php via EXAMPLE_PACKAGE_ID)',
    );

    try {
        $orderUuid = exampleUuid();
        $client->packages()->putOrderCommand($orderUuid, new OrderCommandRequest(
            packages: [new PackageReference(id: $packageId)],
            label: new LabelOptions(pageFormat: LabelPageFormat::A6, fileFormat: LabelFileFormat::Pdf),
            skipEmailSend: true,
        ));
        $orderStatus = examplePollCommand(
            static fn (): ApiResponse => $client->packages()->getOrderCommand($orderUuid),
            'order',
            maxAttempts: 40,
        );
        $status = isset($orderStatus['status']) && is_string($orderStatus['status'])
            ? CommandStatus::tryFrom($orderStatus['status'])
            : null;
        if ($status !== CommandStatus::Successful && $status !== CommandStatus::PartialSuccess) {
            throw new RuntimeException('Order did not succeed: ' . json_encode($orderStatus));
        }

        $label = $client->packages()->getLabel($packageId, LabelPageFormat::A6);
        if (!str_starts_with($label->rawBody, '%PDF-')) {
            throw new RuntimeException('Label is not a PDF (HTTP ' . $label->statusCode . ').');
        }
        $labelPath = __DIR__ . '/label-' . $packageId . '.pdf';
        file_put_contents($labelPath, $label->rawBody);
        exampleSay('Label saved to ' . $labelPath);

        exampleSay('Tracking: HTTP ' . $client->packages()->getTracking($packageId)->statusCode);
        $protocol = $client->packages()->generateProtocol(['packages' => [['id' => $packageId]]]);
        exampleSay('Protocol generated: HTTP ' . $protocol->statusCode);
    } finally {
        try {
            $cancelUuid = exampleUuid();
            $client->packages()->putCancelCommand($cancelUuid, ['packages' => [['id' => $packageId]]]);
            examplePollCommand(
                static fn (): ApiResponse => $client->packages()->getCancelCommand($cancelUuid),
                'cancel',
            );
        } catch (ApiException $e) {
            exampleSay('Cancel skipped: HTTP ' . $e->statusCode . ' (already handed over?)');
        }

        try {
            $client->packages()->deletePackage($packageId);
            exampleSay('Cleanup deletePackage: OK');
        } catch (ApiException $e) {
            exampleSay('Cleanup deletePackage: HTTP ' . $e->statusCode . ' (ordered packages cannot be deleted)');
        }

        try {
            $client->queue()->cancelGenericCommand(exampleUuid());
        } catch (ApiException $e) {
            exampleSay('cancelGenericCommand(unknown): HTTP ' . $e->statusCode . ' (expected)');
        }
    }

    exampleSay('15-full-lifecycle.php finished');
} catch (Throwable $e) {
    exampleFailed($e);
}
