<?php

declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';

use Kwarcek\FurgonetkaApi\Dto\Package\CreatePackageRequest;
use Kwarcek\FurgonetkaApi\Dto\Package\LabelOptions;
use Kwarcek\FurgonetkaApi\Dto\Package\OrderCommandRequest;
use Kwarcek\FurgonetkaApi\Dto\Package\PackageAddress;
use Kwarcek\FurgonetkaApi\Dto\Package\PackageReference;
use Kwarcek\FurgonetkaApi\Dto\Package\Parcel;
use Kwarcek\FurgonetkaApi\Enum\LabelFileFormat;
use Kwarcek\FurgonetkaApi\Enum\LabelPageFormat;
use Kwarcek\FurgonetkaApi\Enum\PackageType;
use Kwarcek\FurgonetkaApi\Exception\ApiException;
use Kwarcek\FurgonetkaApi\Http\ApiResponse;

try {
    $client = exampleClient();
    $packageId = (int) (exampleRequireEnv('EXAMPLE_PACKAGE_ID'));

    $cancelQuietly = static function (string $label, callable $call): void {
        try {
            $call();
            exampleSay($label . ': cancelled');
        } catch (ApiException $e) {
            exampleSay($label . ': HTTP ' . $e->statusCode . ' (already finished)');
        }
    };

    $orderUuid = exampleUuid();
    $client->packages()->putOrderCommand($orderUuid, new OrderCommandRequest(
        packages: [new PackageReference(id: $packageId)],
        label: new LabelOptions(pageFormat: LabelPageFormat::A6, fileFormat: LabelFileFormat::Pdf),
        skipEmailSend: true,
    ));
    examplePollCommand(
        static fn (): ApiResponse => $client->packages()->getOrderCommand($orderUuid),
        'order',
    );

    try {
        $cancelQuietly(
            'cancelOrderCommand',
            fn (): ApiResponse => $client->packages()->cancelOrderCommand(exampleUuid()),
        );
    } catch (ApiException $e) {
        exampleSay('cancelOrderCommand on unknown UUID: HTTP ' . $e->statusCode . ' (expected)');
    }

    $createUuid = exampleUuid();
    $client->packages()->putCreatePackageCommand($createUuid, new CreatePackageRequest(
        serviceId: (int) (exampleEnv('EXAMPLE_SERVICE_ID') ?? 1),
        pickup: new PackageAddress(street: 'Marszałkowska 1', postcode: '00-001', city: 'Warszawa'),
        receiver: new PackageAddress(street: 'Długa 10', postcode: '80-300', city: 'Gdańsk'),
        parcels: [new Parcel(width: 20, type: PackageType::Package)],
        type: PackageType::Package,
    ));
    examplePollCommand(
        static fn (): ApiResponse => $client->packages()->getCreatePackageCommand($createUuid),
        'create-package',
    );
    $cancelQuietly(
        'cancelCreatePackageCommand',
        fn (): ApiResponse => $client->packages()->cancelCreatePackageCommand(exampleUuid()),
    );

    $cancelUuid = exampleUuid();
    $client->packages()->putCancelCommand($cancelUuid, ['packages' => [['id' => $packageId]]]);
    examplePollCommand(
        static fn (): ApiResponse => $client->packages()->getCancelCommand($cancelUuid),
        'cancel',
    );
    $cancelQuietly(
        'cancelCancelCommand',
        fn (): ApiResponse => $client->packages()->cancelCancelCommand(exampleUuid()),
    );

    $revalidateUuid = exampleUuid();
    $client->packages()->putRevalidateCommand($revalidateUuid, ['packages' => [['id' => $packageId]]]);
    examplePollCommand(
        static fn (): ApiResponse => $client->packages()->getRevalidateCommand($revalidateUuid),
        'revalidate',
    );
    $cancelQuietly(
        'cancelRevalidateCommand',
        fn (): ApiResponse => $client->packages()->cancelRevalidateCommand(exampleUuid()),
    );

    $trackingUuid = exampleUuid();
    $client->packages()->putAddPackageToTrackingCommand($trackingUuid, [
        'package_no' => exampleEnv('EXAMPLE_TRACKING_NUMBER') ?? 'EXAMPLE123',
        'service' => 'dpd',
    ]);
    examplePollCommand(
        static fn (): ApiResponse => $client->packages()->getAddPackageToTrackingCommand($trackingUuid),
        'add-to-tracking',
    );
    $cancelQuietly(
        'cancelAddPackageToTrackingCommand',
        fn (): ApiResponse => $client->packages()->cancelAddPackageToTrackingCommand(exampleUuid()),
    );

    $csvUuid = exampleUuid();
    $client->packages()->putCsvCommand($csvUuid, ['range' => 'today']);
    examplePollCommand(
        static fn (): ApiResponse => $client->packages()->getCsvCommand($csvUuid),
        'csv',
    );
    $cancelQuietly(
        'cancelCsvCommand',
        fn (): ApiResponse => $client->packages()->cancelCsvCommand(exampleUuid()),
    );

    $documentsUuid = exampleUuid();
    $client->packages()->putDocumentsCommand($documentsUuid, [
        'packages' => [['id' => $packageId]],
        'documents_types' => ['labels'],
    ]);
    examplePollCommand(
        static fn (): ApiResponse => $client->packages()->getDocumentsCommand($documentsUuid),
        'documents',
    );
    $cancelQuietly(
        'cancelDocumentsCommand',
        fn (): ApiResponse => $client->packages()->cancelDocumentsCommand(exampleUuid()),
    );

    $pickupUuid = exampleUuid();
    $client->packages()->putPickupCommand($pickupUuid, ['packages' => [['id' => $packageId]]]);
    examplePollCommand(
        static fn (): ApiResponse => $client->packages()->getPickupCommand($pickupUuid),
        'pickup',
    );
    $cancelQuietly(
        'cancelPickupCommand',
        fn (): ApiResponse => $client->packages()->cancelPickupCommand(exampleUuid()),
    );

    $readdressingUuid = exampleUuid();
    $client->packages()->putReaddressingCommand($readdressingUuid, [
        'packageId' => (string) $packageId,
        'service' => 'dpd',
        'receiver' => ['city' => 'Gdańsk'],
    ]);
    examplePollCommand(
        static fn (): ApiResponse => $client->packages()->getReaddressingCommand($readdressingUuid),
        'readdressing',
    );
    $cancelQuietly(
        'cancelReaddressingCommand',
        fn (): ApiResponse => $client->packages()->cancelReaddressingCommand(exampleUuid()),
    );

    $hsUuid = exampleUuid();
    $client->packages()->putHsCodesAutocompleteCommand($hsUuid, ['service' => 'meest']);
    examplePollCommand(
        static fn (): ApiResponse => $client->packages()->getHsCodesAutocompleteCommand($hsUuid),
        'hs-codes',
    );

    exampleSay('04-package-commands.php finished');
} catch (Throwable $e) {
    exampleFailed($e);
}
