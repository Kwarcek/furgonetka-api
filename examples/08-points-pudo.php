<?php

declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';

use Kwarcek\FurgonetkaApi\Dto\Points\Coordinates;
use Kwarcek\FurgonetkaApi\Dto\Points\PointsFilter;
use Kwarcek\FurgonetkaApi\Dto\Points\PointsLocation;
use Kwarcek\FurgonetkaApi\Dto\Points\PointsMapRequest;
use Kwarcek\FurgonetkaApi\Enum\ApiVersion;
use Kwarcek\FurgonetkaApi\Exception\ApiException;
use Kwarcek\FurgonetkaApi\Http\ApiResponse;

try {
    $client = exampleClient();
    $pudo = $client->pudo();

    $machines = $client->points()->getPointsMap(new PointsMapRequest(
        location: new PointsLocation(
            coordinates: new Coordinates(latitude: 52.2297, longitude: 21.0122),
            pointsMaxDistance: 10.0,
        ),
        filters: new PointsFilter(services: ['inpost'], type: 'parcel_machine'),
    ));
    exampleSay('getPointsMap (DTO): HTTP ' . $machines->statusCode);

    $servicePointsArray = $client->points()->getPointsMap([
        'location' => ['coordinates' => ['latitude' => 54.3520, 'longitude' => 18.6466]],
        'filters' => ['services' => ['dpd', 'orlen'], 'type' => 'service_point'],
    ]);
    exampleSay('getPointsMap (array): HTTP ' . $servicePointsArray->statusCode);

    $packageNo = exampleEnv('EXAMPLE_PUDO_PACKAGE_NO') ?? 'SANDBOX-PROBE-000';
    $accessCode = exampleEnv('EXAMPLE_PUDO_ACCESS_CODE') ?? '000000';

    $pudoCalls = [
        'listInventory' => static fn (): ApiResponse => $pudo->listInventory(
            ['filters' => ['target' => 'all']],
            ApiVersion::V2,
        ),
        'getPackageByAccessCode' => static fn (): ApiResponse => $pudo->getPackageByAccessCode($accessCode),
        'archivePackage' => static fn (): ApiResponse => $pudo->archivePackage($packageNo),
        'addPackagesReasons' => static fn (): ApiResponse => $pudo->addPackagesReasons(['packages_reasons' => []]),
    ];
    foreach ($pudoCalls as $label => $call) {
        try {
            $response = $call();
            exampleSay($label . ': HTTP ' . $response->statusCode);
        } catch (ApiException $e) {
            exampleSay($label . ': HTTP ' . $e->statusCode . ' (requires a PUDO account/package)');
        }
    }

    $demoPudoCommand = static function (string $label, callable $put, callable $get): void {
        $uuid = exampleUuid();
        try {
            $put($uuid);
            examplePollCommand(static function () use ($get, $uuid): ApiResponse {
                $response = $get($uuid);
                assert($response instanceof ApiResponse);

                return $response;
            }, $label);
        } catch (ApiException $e) {
            exampleSay($label . ': HTTP ' . $e->statusCode . ' (requires a PUDO account/package)');
        }
    };

    $demoPudoCommand(
        'collection',
        fn (string $uuid): ApiResponse => $pudo->putCollectionCommand(
            $packageNo,
            $uuid,
            ['confirmation_type' => 'none'],
        ),
        fn (string $uuid): ApiResponse => $pudo->getCollectionCommand($packageNo, $uuid),
    );
    $demoPudoCommand(
        'client-reject',
        fn (string $uuid): ApiResponse => $pudo->putClientRejectCommand($packageNo, $uuid, ['reason' => 'damaged']),
        fn (string $uuid): ApiResponse => $pudo->getClientRejectCommand($packageNo, $uuid),
    );
    $demoPudoCommand(
        'return',
        fn (string $uuid): ApiResponse => $pudo->putReturnCommand($packageNo, $uuid),
        fn (string $uuid): ApiResponse => $pudo->getReturnCommand($packageNo, $uuid),
    );
    $demoPudoCommand(
        'resend access code',
        fn (string $uuid): ApiResponse => $pudo->putResendDispatchAccessCodeCommand(
            $packageNo,
            $uuid,
            ['package_no' => $packageNo],
            '500100200',
        ),
        fn (string $uuid): ApiResponse => $pudo->getResendDispatchAccessCodeCommand($packageNo, $uuid),
    );
    $demoPudoCommand(
        'prepare storage',
        fn (string $uuid): ApiResponse => $pudo->putPrepareStoragePackageCommand($uuid, ['provider' => 'dhl']),
        fn (string $uuid): ApiResponse => $pudo->getPrepareStoragePackageCommand($uuid),
    );
    $demoPudoCommand(
        'print documents',
        fn (string $uuid): ApiResponse => $pudo->putPrintDocumentsCommand($uuid, ['documents_type' => 'labels']),
        fn (string $uuid): ApiResponse => $pudo->getPrintDocumentsCommand($uuid),
    );
    $demoPudoCommand(
        'training mode',
        fn (string $uuid): ApiResponse => $pudo->putTrainingModeCommand($uuid, ['enable' => true]),
        fn (string $uuid): ApiResponse => $pudo->getTrainingModeCommand($uuid),
    );

    $dispatchUuid = exampleUuid();
    try {
        $pudo->putDispatchCommand($dispatchUuid, ['relation' => 'client']);
        examplePollCommand(
            static fn (): ApiResponse => $pudo->getDispatchCommand($dispatchUuid),
            'dispatch',
        );
        $pudo->cancelDispatchCommand($dispatchUuid);
        exampleSay('cancelDispatchCommand: OK');
    } catch (ApiException $e) {
        exampleSay('dispatch: HTTP ' . $e->statusCode . ' (requires a PUDO account/package)');
    }

    exampleSay('08-points-pudo.php finished');
} catch (Throwable $e) {
    exampleFailed($e);
}
