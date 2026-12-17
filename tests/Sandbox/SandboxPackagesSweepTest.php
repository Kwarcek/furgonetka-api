<?php

declare(strict_types=1);

namespace Kwarcek\FurgonetkaApi\Tests\Sandbox;

use Kwarcek\FurgonetkaApi\Enum\LabelPageFormat;
use Kwarcek\FurgonetkaApi\Http\ApiResponse;

final class SandboxPackagesSweepTest extends SandboxTestCase
{
    public function testAsyncCommandEndpointsProbe(): void
    {
        $client = $this->requireUserClient();

        /** @var list<array{0: string, 1: callable(): ApiResponse}> $probes */
        $probes = [
            ['DELETE /order-commands/{uuid}', fn (): ApiResponse => $client->packages()->cancelOrderCommand($this->generateUuidV4())],
            ['PUT /order-commands/{uuid}', fn (): ApiResponse => $client->packages()->putOrderCommand($this->generateUuidV4(), [])],
            ['GET /add-package-to-tracking-command/{uuid}', fn (): ApiResponse => $client->packages()->getAddPackageToTrackingCommand($this->generateUuidV4())],
            ['PUT /add-package-to-tracking-command/{uuid}', fn (): ApiResponse => $client->packages()->putAddPackageToTrackingCommand($this->generateUuidV4(), [])],
            ['DELETE /add-package-to-tracking-command/{uuid}', fn (): ApiResponse => $client->packages()->cancelAddPackageToTrackingCommand($this->generateUuidV4())],
            ['DELETE /cancel-command/{uuid}', fn (): ApiResponse => $client->packages()->cancelCancelCommand($this->generateUuidV4())],
            ['GET /create-package-command/{uuid}', fn (): ApiResponse => $client->packages()->getCreatePackageCommand($this->generateUuidV4())],
            ['DELETE /create-package-command/{uuid}', fn (): ApiResponse => $client->packages()->cancelCreatePackageCommand($this->generateUuidV4())],
            ['GET /csv-command/{uuid}', fn (): ApiResponse => $client->packages()->getCsvCommand($this->generateUuidV4())],
            ['PUT /csv-command/{uuid}', fn (): ApiResponse => $client->packages()->putCsvCommand($this->generateUuidV4(), [])],
            ['DELETE /csv-command/{uuid}', fn (): ApiResponse => $client->packages()->cancelCsvCommand($this->generateUuidV4())],
            ['GET /documents-command/{uuid}', fn (): ApiResponse => $client->packages()->getDocumentsCommand($this->generateUuidV4())],
            ['PUT /documents-command/{uuid}', fn (): ApiResponse => $client->packages()->putDocumentsCommand($this->generateUuidV4(), [])],
            ['DELETE /documents-command/{uuid}', fn (): ApiResponse => $client->packages()->cancelDocumentsCommand($this->generateUuidV4())],
            ['GET /pickup-commands/{uuid}', fn (): ApiResponse => $client->packages()->getPickupCommand($this->generateUuidV4())],
            ['PUT /pickup-commands/{uuid}', fn (): ApiResponse => $client->packages()->putPickupCommand($this->generateUuidV4(), [])],
            ['DELETE /pickup-commands/{uuid}', fn (): ApiResponse => $client->packages()->cancelPickupCommand($this->generateUuidV4())],
            ['GET /packages/readdressing/{uuid}', fn (): ApiResponse => $client->packages()->getReaddressingCommand($this->generateUuidV4())],
            ['PUT /packages/readdressing/{uuid}', fn (): ApiResponse => $client->packages()->putReaddressingCommand($this->generateUuidV4(), [])],
            ['DELETE /packages/readdressing/{uuid}', fn (): ApiResponse => $client->packages()->cancelReaddressingCommand($this->generateUuidV4())],
            ['DELETE /revalidate-command/{uuid}', fn (): ApiResponse => $client->packages()->cancelRevalidateCommand($this->generateUuidV4())],
            ['GET /packages/duty/hs-codes-autocomplete-command/{uuid}', fn (): ApiResponse => $client->packages()->getHsCodesAutocompleteCommand($this->generateUuidV4())],
            ['PUT /packages/duty/hs-codes-autocomplete-command/{uuid}', fn (): ApiResponse => $client->packages()->putHsCodesAutocompleteCommand($this->generateUuidV4(), ['service' => 'meest'])],
            ['PUT /packages/return/{uuid}', fn (): ApiResponse => $client->packages()->returnPackageCommand($this->generateUuidV4(), ['packageId' => '999999999'])],
        ];
        foreach ($probes as [$label, $call]) {
            $this->probeEndpoint($label, $call);
        }
    }

    public function testPackageActionEndpointsProbe(): void
    {
        $client = $this->requireUserClient();

        /** @var list<array{0: string, 1: callable(): ApiResponse}> $probes */
        $probes = [
            ['POST /packages/add-to-tracking', static fn (): ApiResponse => $client->packages()->addPackageToTracking([])],
            ['PUT /packages/edit-tracked-package/{package_id}', static fn (): ApiResponse => $client->packages()->editTrackedPackage(999999999, [])],
            ['POST /packages/mark-as-cancelled', static fn (): ApiResponse => $client->packages()->markAsCancelled(['packages' => [['id' => '999999999']]])],
            ['PUT /packages/file/import', fn (): ApiResponse => $client->packages()->importPackagesFromFile(['files_uuids' => [$this->generateUuidV4()]])],
            ['DELETE /packages/file/import', static fn (): ApiResponse => $client->packages()->deleteFileImportErrors(['rows_ids' => [999999999]])],
            ['POST /packages/protocol', static fn (): ApiResponse => $client->packages()->generateProtocol(['packages' => [['id' => '999999999']]])],
            ['POST /packages/send-email', static fn (): ApiResponse => $client->packages()->sendEmail(['packages' => [['id' => '999999999']]])],
            ['POST /packages/readdressing/calculate-price', static fn (): ApiResponse => $client->packages()->calculateReaddressingPrice(['packageId' => '999999999'])],
            ['POST /packages/return/calculate-price', static fn (): ApiResponse => $client->packages()->calculateReturnPrice(['packageId' => 999999999])],
            ['POST /packages/send-to-me-link', static fn (): ApiResponse => $client->packages()->createSendToMeLink([])],
            ['GET /packages/send-to-me-link/qr/{sendToMeData}', static fn (): ApiResponse => $client->packages()->getSendToMeQrCode('sandbox-probe')],
            ['PUT /packages/tracking/simulate', static fn (): ApiResponse => $client->packages()->simulateTracking(['packages_id' => 999999999, 'tracking_state' => 'delivered'])],
            ['GET /packages/{package_id}/label', static fn (): ApiResponse => $client->packages()->getLabel(999999999, LabelPageFormat::A6)],
            ['GET /packages/{package_id}/tracking', static fn (): ApiResponse => $client->packages()->getTracking(999999999)],
            ['GET /cancel-command/{uuid}', fn (): ApiResponse => $client->packages()->getCancelCommand($this->generateUuidV4())],
            ['PUT /cancel-command/{uuid}', fn (): ApiResponse => $client->packages()->putCancelCommand($this->generateUuidV4(), [])],
        ];
        foreach ($probes as [$label, $call]) {
            $this->probeEndpoint($label, $call);
        }
    }
}
