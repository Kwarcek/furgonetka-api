<?php

declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';

use Kwarcek\FurgonetkaApi\Exception\ApiException;
use Kwarcek\FurgonetkaApi\Http\ApiResponse;

try {
    $client = exampleClient();
    $carriers = $client->carriers();

    $agreements = $client->account()->getServicesAgreements()->toArray();
    $agreementList = isset($agreements['services_agreements']) && is_array($agreements['services_agreements'])
        ? $agreements['services_agreements']
        : (isset($agreements['agreements']) && is_array($agreements['agreements'])
            ? $agreements['agreements']
            : (array_is_list($agreements) ? $agreements : []));
    exampleSay('Services agreements received: ' . count($agreementList));

    foreach ($agreementList as $agreement) {
        if (!is_array($agreement) || !isset($agreement['service']) || !is_string($agreement['service'])) {
            continue;
        }
        $id = $agreement['service_id'] ?? $agreement['agreement_id'] ?? $agreement['id'] ?? null;
        if (!is_int($id) && !is_string($id)) {
            continue;
        }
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
        'ambro-express' => fn (string $uuid): ApiResponse => $carriers->saveAmbroExpressAgreement($uuid, []),
        'dhl' => fn (string $uuid): ApiResponse => $carriers->saveDhlAgreement($uuid, []),
        'dpd' => fn (string $uuid): ApiResponse => $carriers->saveDpdAgreement($uuid, []),
        'fedex' => fn (string $uuid): ApiResponse => $carriers->saveFedexAgreement($uuid, []),
        'gls' => fn (string $uuid): ApiResponse => $carriers->saveGlsAgreement($uuid, []),
        'inpost' => fn (string $uuid): ApiResponse => $carriers->saveInpostAgreement($uuid, []),
        'orlen' => fn (string $uuid): ApiResponse => $carriers->saveOrlenAgreement($uuid, []),
        'poczta' => fn (string $uuid): ApiResponse => $carriers->savePocztaAgreement($uuid, []),
        'spx' => fn (string $uuid): ApiResponse => $carriers->saveSpxAgreement($uuid, []),
        'swiatprzesylek' => fn (string $uuid): ApiResponse => $carriers->saveSwiatPrzesylekAgreement($uuid, []),
        'ups' => fn (string $uuid): ApiResponse => $carriers->saveUpsAgreement($uuid, []),
        'wza' => fn (string $uuid): ApiResponse => $carriers->saveWzaAgreement($uuid, []),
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
        exampleSay(
            'saveDpdAgreement/getServiceCommand: HTTP '
            . $e->statusCode
            . ' (set EXAMPLE_DPD_FID with Sandbox DPD credentials)',
        );
    }

    $inpostAgreementId = (int) (exampleEnv('EXAMPLE_INPOST_AGREEMENT_ID') ?? 0);
    if ($inpostAgreementId > 0) {
        $dispatchPoints = $carriers->getInpostDispatchPoints($inpostAgreementId);
        exampleSay('getInpostDispatchPoints: HTTP ' . $dispatchPoints->statusCode);
        $syncUuid = exampleUuid();
        $carriers->syncInpostDispatchPointsCommand($syncUuid, ['agreementId' => $inpostAgreementId]);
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
        $carriers->fetchPocztaPostOfficesCommand($officesUuid, [
            'email' => exampleEnv('EXAMPLE_POCZTA_EMAIL') ?? 'poczta@example.com',
            'password' => exampleEnv('EXAMPLE_POCZTA_PASSWORD') ?? 'example-password',
        ]);
        examplePollCommand(
            static fn (): ApiResponse => $carriers->getPocztaPostOfficesCommand($officesUuid),
            'poczta post offices',
        );

        $refreshUuid = exampleUuid();
        $carriers->refreshPocztaServicesCommand($refreshUuid, ['agreementId' => $pocztaAgreementId]);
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
