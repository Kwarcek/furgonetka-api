<?php

declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';

use Kwarcek\FurgonetkaApi\Dto\Package\CalculatePriceRequest;
use Kwarcek\FurgonetkaApi\Dto\Package\CreatePackageRequest;
use Kwarcek\FurgonetkaApi\Dto\Package\PackageAddress;
use Kwarcek\FurgonetkaApi\Dto\Package\Parcel;
use Kwarcek\FurgonetkaApi\Dto\Package\UpdatePackageRequest;
use Kwarcek\FurgonetkaApi\Enum\ApiVersion;
use Kwarcek\FurgonetkaApi\Enum\LabelPageFormat;
use Kwarcek\FurgonetkaApi\Enum\PackageDetailsType;
use Kwarcek\FurgonetkaApi\Enum\PackageListType;
use Kwarcek\FurgonetkaApi\Enum\PackageType;
use Kwarcek\FurgonetkaApi\Exception\ApiException;
use Kwarcek\FurgonetkaApi\Http\ApiResponse;

try {
    $client = exampleClient();

    $services = $client->account()->getServices()->toArray();
    $serviceList = isset($services['services']) && is_array($services['services'])
        ? $services['services']
        : $services;
    $envServiceId = exampleEnv('EXAMPLE_SERVICE_ID');
    $serviceId = $envServiceId !== null && ctype_digit($envServiceId) ? (int) $envServiceId : 0;
    foreach ($serviceList as $service) {
        if (!is_array($service) || !isset($service['id']) || !is_int($service['id'])) {
            continue;
        }
        if (($service['service'] ?? null) === 'dpd' || $serviceId === 0) {
            $serviceId = $service['id'];
            if (($service['service'] ?? null) === 'dpd') {
                break;
            }
        }
    }
    if ($serviceId === 0) {
        throw new RuntimeException('No active courier service on this Sandbox account (GET /account/services).');
    }

    $pickup = new PackageAddress(
        street: 'Marszałkowska 1',
        postcode: '00-001',
        city: 'Warszawa',
        name: 'Jan Nadawca',
        countryCode: 'PL',
        email: 'nadawca@example.com',
        phone: '500100200',
    );
    $receiver = new PackageAddress(
        street: 'Długa 10',
        postcode: '80-300',
        city: 'Gdańsk',
        name: 'Anna Odbiorca',
        countryCode: 'PL',
        email: 'odbiorca@example.com',
        phone: '600200300',
    );
    $parcels = [new Parcel(width: 20, depth: 30, height: 15, weight: 2.5, description: 'Książki')];

    $packageRequest = new CreatePackageRequest(
        serviceId: $serviceId,
        pickup: $pickup,
        receiver: $receiver,
        parcels: $parcels,
        userReferenceNumber: 'EXAMPLE-' . substr(bin2hex(random_bytes(3)), 0, 6),
        type: PackageType::Package,
    );

    $pricing = $client->packages()->calculatePrice(
        new CalculatePriceRequest(package: $packageRequest, services: ['dpd']),
        ApiVersion::V1,
    );
    exampleSay('calculatePrice: HTTP ' . $pricing->statusCode);
    exampleSay('Rate limit remaining: ' . ($pricing->rateLimit->remaining ?? 'n/a'));

    $client->packages()->validatePackage($packageRequest, ApiVersion::V1);
    exampleSay('validatePackage: OK');

    $created = $client->packages()->createPackage($packageRequest)->toArray();
    $rawPackageId = $created['package_id'] ?? $created['id'] ?? null;
    $packageId = is_int($rawPackageId)
        ? $rawPackageId
        : (is_string($rawPackageId) && ctype_digit($rawPackageId) ? (int) $rawPackageId : 0);
    if ($packageId === 0) {
        throw new RuntimeException('API did not return a package id: ' . json_encode($created));
    }
    exampleSay('createPackage: id=' . $packageId);

    try {
        $details = $client->packages()->getPackage($packageId, false, PackageDetailsType::Waiting);
        exampleSay('getPackage: HTTP ' . $details->statusCode);

        $list = $client->packages()->listPackages(
            limit: 10,
            listType: PackageListType::Waiting,
            filters: ['interval' => 'today'],
        );
        exampleSay('listPackages: HTTP ' . $list->statusCode);

        $client->packages()->updatePackage(
            $packageId,
            new UpdatePackageRequest(userReferenceNumber: 'EXAMPLE-UPD-' . $packageId),
        );
        exampleSay('updatePackage (partial DTO): OK');

        $client->packages()->getRegulationsForPackages([$packageId]);
        exampleSay('getRegulationsForPackages: OK');

        $client->packages()->getPickupDateProposals(['packages' => [['id' => (string) $packageId]]]);
        exampleSay('getPickupDateProposals: OK');

        $tracking = $client->packages()->getTracking($packageId);
        exampleSay('getTracking: HTTP ' . $tracking->statusCode);

        $packageActionCalls = [
            'editTrackedPackage' => fn (): ApiResponse => $client->packages()->editTrackedPackage(
                $packageId,
                ['name' => 'Example'],
            ),
            'addPackageToTracking' => fn (): ApiResponse => $client->packages()->addPackageToTracking([
                'package_no' => 'EXAMPLE123',
                'service' => 'dpd',
            ]),
            'simulateTracking' => fn (): ApiResponse => $client->packages()->simulateTracking([
                'packages_id' => $packageId,
                'tracking_state' => 'delivered',
            ]),
            'calculateReaddressingPrice' => fn (): ApiResponse => $client->packages()->calculateReaddressingPrice([
                'packageId' => (string) $packageId,
                'receiver' => ['city' => 'Gdańsk'],
            ]),
            'calculateReturnPrice' => fn (): ApiResponse => $client->packages()->calculateReturnPrice([
                'packageId' => $packageId,
            ]),
            'returnPackageCommand' => fn (): ApiResponse => $client->packages()->returnPackageCommand(
                exampleUuid(),
                ['packageId' => (string) $packageId],
            ),
            'sendEmail' => fn (): ApiResponse => $client->packages()->sendEmail([
                'packages' => [['id' => $packageId]],
            ]),
        ];
        foreach ($packageActionCalls as $label => $call) {
            try {
                $call();
                exampleSay($label . ': OK');
            } catch (ApiException $e) {
                exampleSay($label . ': skipped (HTTP ' . $e->statusCode . ' — expected for non-ordered packages)');
            }
        }

        try {
            $linkData = $client->packages()->createSendToMeLink([
                'receiver' => $receiver->toArray(),
            ])->toArray();
            $url = isset($linkData['url']) && is_string($linkData['url']) ? $linkData['url'] : null;
            $sendToMeData = null;
            if ($url !== null) {
                $queryString = parse_url($url, PHP_URL_QUERY);
                if (is_string($queryString)) {
                    parse_str($queryString, $queryParams);
                    if (isset($queryParams['sendToMeData']) && is_string($queryParams['sendToMeData'])) {
                        $sendToMeData = $queryParams['sendToMeData'];
                    }
                }
            }
            if ($sendToMeData !== null && $sendToMeData !== '') {
                $qr = $client->packages()->getSendToMeQrCode($sendToMeData);
                exampleSay('getSendToMeQrCode: HTTP ' . $qr->statusCode . ', ' . strlen($qr->rawBody) . ' bytes');
            }
        } catch (ApiException $e) {
            exampleSay('createSendToMeLink: skipped (HTTP ' . $e->statusCode . ')');
        }

        try {
            $label = $client->packages()->getLabel($packageId, LabelPageFormat::A6);
            if (str_starts_with($label->rawBody, '%PDF-')) {
                file_put_contents(__DIR__ . '/label-example.pdf', $label->rawBody);
                exampleSay('getLabel: PDF saved to examples/label-example.pdf');
            }
        } catch (ApiException $e) {
            exampleSay('getLabel: skipped until ordered (HTTP ' . $e->statusCode . ')');
        }

        $created2 = $client->packages()->createPackage(
            new CreatePackageRequest(
                serviceId: $serviceId,
                pickup: $pickup,
                receiver: $receiver,
                parcels: $parcels,
                type: PackageType::Package,
            ),
        )->toArray();
        $rawSecondId = $created2['package_id'] ?? $created2['id'] ?? null;
        $secondId = is_int($rawSecondId)
            ? $rawSecondId
            : (is_string($rawSecondId) && ctype_digit($rawSecondId) ? (int) $rawSecondId : 0);
        if ($secondId > 0) {
            $client->packages()->markAsCancelled(['packages' => [['id' => $secondId]]]);
            exampleSay('markAsCancelled: OK for package ' . $secondId);
            $client->packages()->deletePackages(['packages' => [['id' => $secondId]]]);
            exampleSay('deletePackages (mass): OK');
        }
    } finally {
        $client->packages()->deletePackage($packageId);
        exampleSay('deletePackage (cleanup): OK');
    }

    exampleSay('03-packages.php finished');
} catch (Throwable $e) {
    exampleFailed($e);
}
