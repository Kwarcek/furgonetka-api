<?php

declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';

use Kwarcek\FurgonetkaApi\Exception\ApiException;
use Kwarcek\FurgonetkaApi\Http\ApiResponse;

try {
    $client = exampleClient();
    $carriers = $client->carriers();

    $agreements = $client->account()->getServicesAgreements()->toArray();
    $agreementList = $agreements['agreements'] ?? (array_is_list($agreements) ? $agreements : []);
    exampleSay('Services agreements received: ' . count($agreementList));

    foreach ($agreementList as $agreement) {
        if (!is_array($agreement) || !isset($agreement['id'], $agreement['service'])) {
            continue;
        }
        $id = $agreement['id'];
        $details = match ($agreement['service']) {
            'dpd' => $carriers->getDpdAgreement($id),
            'dhl' => $carriers->getDhlAgreement($id),
            'inpost' => $carriers->getInpostAgreement($id),
            'ups' => $carriers->getUpsAgreement($id),
            'gls' => $carriers->getGlsAgreement($id),
            'orlen' => $carriers->getOrlenAgreement($id),
            'poczta' => $carriers->getPocztaAgreement($id),
            'fedex' => $carriers->getFedexAgreement($id),
            'ambroexpress' => $carriers->getAmbroExpressAgreement($id),
            'spx' => $carriers->getSpxAgreement($id),
            'swiatprzesylek' => $carriers->getSwiatPrzesylekAgreement($id),
            'allegro' => $carriers->getWzaAgreement($id),
            default => null,
        };
        if ($details instanceof ApiResponse) {
            exampleSay('Agreement ' . $agreement['service'] . ': HTTP ' . $details->statusCode);
        }
    }

    $saveAgreementCalls = [
        'ambro-express' => fn (string $uuid) => $carriers->saveAmbroExpressAgreement($uuid, []),
        'dhl' => fn (string $uuid) => $carriers->saveDhlAgreement($uuid, []),
        'dpd' => fn (string $uuid) => $carriers->saveDpdAgreement($uuid, []),
        'fedex' => fn (string $uuid) => $carriers->saveFedexAgreement($uuid, []),
        'gls' => fn (string $uuid) => $carriers->saveGlsAgreement($uuid, []),
        'inpost' => fn (string $uuid) => $carriers->saveInpostAgreement($uuid, []),
        'orlen' => fn (string $uuid) => $carriers->saveOrlenAgreement($uuid, []),
        'poczta' => fn (string $uuid) => $carriers->savePocztaAgreement($uuid, []),
        'spx' => fn (string $uuid) => $carriers->saveSpxAgreement($uuid, []),
        'swiatprzesylek' => fn (string $uuid) => $carriers->saveSwiatPrzesylekAgreement($uuid, []),
        'ups' => fn (string $uuid) => $carriers->saveUpsAgreement($uuid, []),
        'wza' => fn (string $uuid) => $carriers->saveWzaAgreement($uuid, []),
    ];
    $commandUuid = exampleUuid();
    foreach ($saveAgreementCalls as $carrier => $call) {
        try {
            $call($commandUuid);
            exampleSay('save ' . $carrier . ' agreement: accepted');
        } catch (ApiException $e) {
            exampleSay('save ' . $carrier . ' agreement: HTTP ' . $e->statusCode . ' (empty payload — expected)');
        }
        $commandUuid = exampleUuid();
    }

    $dpdUuid = exampleUuid();
    try {
        $carriers->saveDpdAgreement($dpdUuid, [
            'fid' => exampleEnv('EXAMPLE_DPD_FID') ?? '',
        ]);
        examplePollCommand(
            static fn (): ApiResponse => $carriers->getServiceCommand($dpdUuid),
            'dpd agreement',
        );
    } catch (ApiException $e) {
        exampleSay('saveDpdAgreement/getServiceCommand: HTTP ' . $e->statusCode . ' (set EXAMPLE_DPD_FID with Sandbox DPD credentials)');
    }

    $inpostAgreementId = (int) (exampleEnv('EXAMPLE_INPOST_AGREEMENT_ID') ?? 0);
    if ($inpostAgreementId > 0) {
        exampleSay('getInpostDispatchPoints: HTTP ' . $carriers->getInpostDispatchPoints($inpostAgreementId)->statusCode);
        $syncUuid = exampleUuid();
        $carriers->syncInpostDispatchPointsCommand($syncUuid, ['agreement_id' => $inpostAgreementId]);
        examplePollCommand(
            static fn (): ApiResponse => $carriers->getInpostDispatchPointsSyncCommand($syncUuid),
            'inpost dispatch-points sync',
        );
    } else {
        exampleSay('InPost dispatch points skipped (set EXAMPLE_INPOST_AGREEMENT_ID)');
    }

    $pocztaAgreementId = (int) (exampleEnv('EXAMPLE_POCZTA_AGREEMENT_ID') ?? 0);
    if ($pocztaAgreementId > 0) {
        exampleSay('getPocztaServices: HTTP ' . $carriers->getPocztaServices($pocztaAgreementId)->statusCode);

        $officesUuid = exampleUuid();
        $carriers->fetchPocztaPostOfficesCommand($officesUuid, ['agreement_id' => $pocztaAgreementId]);
        examplePollCommand(
            static fn (): ApiResponse => $carriers->getPocztaPostOfficesCommand($officesUuid),
            'poczta post offices',
        );

        $refreshUuid = exampleUuid();
        $carriers->refreshPocztaServicesCommand($refreshUuid, ['agreement_id' => $pocztaAgreementId]);
        examplePollCommand(
            static fn (): ApiResponse => $carriers->getPocztaRefreshServicesCommand($refreshUuid),
            'poczta refresh services',
        );
    } else {
        exampleSay('Poczta commands skipped (set EXAMPLE_POCZTA_AGREEMENT_ID)');
    }

    $serviceToDelete = exampleEnv('EXAMPLE_SERVICE_ID_TO_DELETE');
    if ($serviceToDelete !== null && $serviceToDelete !== '') {
        $carriers->deleteServiceAgreement((int) $serviceToDelete);
        exampleSay('deleteServiceAgreement: OK');
    } else {
        exampleSay('deleteServiceAgreement skipped (set EXAMPLE_SERVICE_ID_TO_DELETE on a disposable agreement)');
    }

    exampleSay('07-carriers.php finished');
} catch (Throwable $e) {
    exampleFailed($e);
}
