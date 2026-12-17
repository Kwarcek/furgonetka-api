<?php

declare(strict_types=1);

namespace Kwarcek\FurgonetkaApi\Tests\Sandbox;

use Kwarcek\FurgonetkaApi\Http\ApiResponse;
use PHPUnit\Framework\Attributes\IgnoreDeprecations;

final class SandboxCarriersPudoSweepTest extends SandboxTestCase
{
    #[IgnoreDeprecations]
    public function testCarrierAgreementWriteEndpointsProbe(): void
    {
        $client = $this->requireUserClient();

        /** @var list<array{0: string, 1: callable(): ApiResponse}> $probes */
        $probes = [
            ['PUT service-command/ambro-express', fn (): ApiResponse => $client->carriers()->saveAmbroExpressAgreement($this->generateUuidV4(), [])],
            ['PUT service-command/dhl', fn (): ApiResponse => $client->carriers()->saveDhlAgreement($this->generateUuidV4(), [])],
            ['PUT service-command/dpd', fn (): ApiResponse => $client->carriers()->saveDpdAgreement($this->generateUuidV4(), [])],
            ['PUT service-command/fedex', fn (): ApiResponse => $client->carriers()->saveFedexAgreement($this->generateUuidV4(), [])],
            ['PUT service-command/gls', fn (): ApiResponse => $client->carriers()->saveGlsAgreement($this->generateUuidV4(), [])],
            ['PUT service-command/inpost', fn (): ApiResponse => $client->carriers()->saveInpostAgreement($this->generateUuidV4(), [])],
            ['PUT service-command/orlen', fn (): ApiResponse => $client->carriers()->saveOrlenAgreement($this->generateUuidV4(), [])],
            ['PUT service-command/poczta', fn (): ApiResponse => $client->carriers()->savePocztaAgreement($this->generateUuidV4(), [])],
            ['PUT service-command/spx', fn (): ApiResponse => $client->carriers()->saveSpxAgreement($this->generateUuidV4(), [])],
            ['PUT service-command/swiatprzesylek', fn (): ApiResponse => $client->carriers()->saveSwiatPrzesylekAgreement($this->generateUuidV4(), [])],
            ['PUT service-command/ups', fn (): ApiResponse => $client->carriers()->saveUpsAgreement($this->generateUuidV4(), [])],
            ['PUT service-command/wza', fn (): ApiResponse => $client->carriers()->saveWzaAgreement($this->generateUuidV4(), [])],
        ];
        foreach ($probes as [$label, $call]) {
            $this->probeEndpoint($label, $call);
        }
    }

    #[IgnoreDeprecations]
    public function testCarrierCommandEndpointsProbe(): void
    {
        $client = $this->requireUserClient();

        /** @var list<array{0: string, 1: callable(): ApiResponse}> $probes */
        $probes = [
            ['GET inpost dispatch-points', static fn (): ApiResponse => $client->carriers()->getInpostDispatchPoints(999999999)],
            ['GET inpost dispatch-points-sync command', fn (): ApiResponse => $client->carriers()->getInpostDispatchPointsSyncCommand($this->generateUuidV4())],
            ['PUT inpost dispatch-points-sync command', fn (): ApiResponse => $client->carriers()->syncInpostDispatchPointsCommand($this->generateUuidV4(), ['agreementId' => 999999999])],
            ['GET poczta post-offices command', fn (): ApiResponse => $client->carriers()->getPocztaPostOfficesCommand($this->generateUuidV4())],
            ['PUT poczta post-offices command', fn (): ApiResponse => $client->carriers()->fetchPocztaPostOfficesCommand($this->generateUuidV4(), ['email' => 'sandbox@example.com', 'password' => 'probe'])],
            ['GET poczta refresh-services command', fn (): ApiResponse => $client->carriers()->getPocztaRefreshServicesCommand($this->generateUuidV4())],
            ['PUT poczta refresh-services command', fn (): ApiResponse => $client->carriers()->refreshPocztaServicesCommand($this->generateUuidV4(), ['agreementId' => 999999999])],
            ['GET poczta agreement services', static fn (): ApiResponse => $client->carriers()->getPocztaServices(999999999)],
            ['DELETE service agreement', static fn (): ApiResponse => $client->carriers()->deleteServiceAgreement(999999999)],
            ['GET service/spx agreement', static fn (): ApiResponse => $client->carriers()->getSpxAgreement(999999999)],
            ['GET service/swiatprzesylek agreement', static fn (): ApiResponse => $client->carriers()->getSwiatPrzesylekAgreement(999999999)],
        ];
        foreach ($probes as [$label, $call]) {
            $this->probeEndpoint($label, $call);
        }
    }

    public function testPudoCommandEndpointsProbe(): void
    {
        $client = $this->requireUserClient();
        $packageNo = 'SANDBOX-PROBE-000';

        /** @var list<array{0: string, 1: callable(): ApiResponse}> $probes */
        $probes = [
            ['PUT box/point/packages/reasons/add', static fn (): ApiResponse => $client->pudo()->addPackagesReasons([])],
            ['PUT box/point/packages/{package_no}/archive', static fn (): ApiResponse => $client->pudo()->archivePackage($packageNo)],
            ['GET client-reject command', fn (): ApiResponse => $client->pudo()->getClientRejectCommand($packageNo, $this->generateUuidV4())],
            ['PUT client-reject command', fn (): ApiResponse => $client->pudo()->putClientRejectCommand($packageNo, $this->generateUuidV4(), [])],
            ['GET collection command', fn (): ApiResponse => $client->pudo()->getCollectionCommand($packageNo, $this->generateUuidV4())],
            ['PUT collection command', fn (): ApiResponse => $client->pudo()->putCollectionCommand($packageNo, $this->generateUuidV4(), [])],
            ['GET dispatch command', fn (): ApiResponse => $client->pudo()->getDispatchCommand($this->generateUuidV4())],
            ['PUT dispatch command', fn (): ApiResponse => $client->pudo()->putDispatchCommand($this->generateUuidV4(), [])],
            ['DELETE dispatch command', fn (): ApiResponse => $client->pudo()->cancelDispatchCommand($this->generateUuidV4())],
            ['GET resend-dispatch-access-code command', fn (): ApiResponse => $client->pudo()->getResendDispatchAccessCodeCommand($packageNo, $this->generateUuidV4())],
            ['PUT resend-dispatch-access-code command', fn (): ApiResponse => $client->pudo()->putResendDispatchAccessCodeCommand($packageNo, $this->generateUuidV4(), [], '500100200')],
            ['GET return command', fn (): ApiResponse => $client->pudo()->getReturnCommand($packageNo, $this->generateUuidV4())],
            ['PUT return command', fn (): ApiResponse => $client->pudo()->putReturnCommand($packageNo, $this->generateUuidV4())],
            ['GET prepare-storage command', fn (): ApiResponse => $client->pudo()->getPrepareStoragePackageCommand($this->generateUuidV4())],
            ['PUT prepare-storage command', fn (): ApiResponse => $client->pudo()->putPrepareStoragePackageCommand($this->generateUuidV4(), [])],
            ['GET print-documents command', fn (): ApiResponse => $client->pudo()->getPrintDocumentsCommand($this->generateUuidV4())],
            ['PUT print-documents command', fn (): ApiResponse => $client->pudo()->putPrintDocumentsCommand($this->generateUuidV4(), [])],
            ['GET training-mode command', fn (): ApiResponse => $client->pudo()->getTrainingModeCommand($this->generateUuidV4())],
            ['PUT training-mode command', fn (): ApiResponse => $client->pudo()->putTrainingModeCommand($this->generateUuidV4(), [])],
        ];
        foreach ($probes as [$label, $call]) {
            $this->probeEndpoint($label, $call);
        }
    }
}
