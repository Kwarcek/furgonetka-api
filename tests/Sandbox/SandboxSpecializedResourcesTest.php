<?php

declare(strict_types=1);

namespace Kwarcek\FurgonetkaApi\Tests\Sandbox;

use Kwarcek\FurgonetkaApi\Enum\AuctionOpinionType;
use Kwarcek\FurgonetkaApi\Exception\ApiException;
use PHPUnit\Framework\Attributes\IgnoreDeprecations;

final class SandboxSpecializedResourcesTest extends SandboxTestCase
{
    #[IgnoreDeprecations]
    public function testCarriersAgreementsInspectionAndCommandStatusContract(): void
    {
        $client = $this->requireUserClient();

        $agreementsRes = $client->account()->getServicesAgreements();
        self::assertSame(200, $agreementsRes->statusCode);
        $agreementsData = $agreementsRes->toArray();

        /** @var list<mixed> $agreements */
        $agreements = isset($agreementsData['services_agreements']) && is_array($agreementsData['services_agreements'])
            ? array_values($agreementsData['services_agreements'])
            : (isset($agreementsData['agreements']) && is_array($agreementsData['agreements'])
                ? array_values($agreementsData['agreements'])
                : (array_is_list($agreementsData) ? $agreementsData : []));

        foreach ($agreements as $agreement) {
            if (!is_array($agreement) || !isset($agreement['service']) || !is_string($agreement['service'])) {
                continue;
            }
            $id = $agreement['service_id'] ?? $agreement['agreement_id'] ?? $agreement['id'] ?? null;
            if (!is_int($id) && !is_string($id)) {
                continue;
            }

            $carrier = $agreement['service'];

            $details = match ($carrier) {
                'dpd' => $client->carriers()->getDpdAgreement($id),
                'dhl' => $client->carriers()->getDhlAgreement($id),
                'inpost' => $client->carriers()->getInpostAgreement($id),
                'ups' => $client->carriers()->getUpsAgreement($id),
                'gls' => $client->carriers()->getGlsAgreement($id),
                'orlen' => $client->carriers()->getOrlenAgreement($id),
                'poczta' => $client->carriers()->getPocztaAgreement($id),
                'fedex' => $client->carriers()->getFedexAgreement($id),
                'ambroexpress' => $client->carriers()->getAmbroExpressAgreement($id),
                'spx' => $client->carriers()->getSpxAgreement($id),
                'swiatprzesylek' => $client->carriers()->getSwiatPrzesylekAgreement($id),
                'allegro' => $client->carriers()->getWzaAgreement($id),
                default => null,
            };

            if ($details instanceof \Kwarcek\FurgonetkaApi\Http\ApiResponse) {
                self::assertSame(200, $details->statusCode);
            }
        }

        try {
            $res = $client->carriers()->getServiceCommand($this->generateUuidV4());
            self::assertSame(200, $res->statusCode);
        } catch (ApiException $e) {
            self::assertContains($e->statusCode, [400, 404]);
        }
    }

    public function testEcommerceMapClientsListAndErrorContract(): void
    {
        $client = $this->requireUserClient();

        try {
            $list = $client->ecommerceMap()->listClients();
            self::assertSame(200, $list->statusCode);
        } catch (ApiException $e) {
            self::assertContains($e->statusCode, [401, 403]);
        }

        try {
            $client->ecommerceMap()->deactivateClient($this->generateUuidV4());
        } catch (ApiException $e) {
            self::assertGreaterThanOrEqual(400, $e->statusCode);
        }
    }

    public function testAuctionsOpinionsAndMissingAuctionErrorContract(): void
    {
        $client = $this->requireUserClient();

        $companies = $client->account()->getCompanies()->toArray();
        $companyId = $this->extractFirstCompanyId($companies);

        if ($companyId !== null) {
            $orderOpinions = $client->auctions()->getUserOpinions($companyId, 5, AuctionOpinionType::Order);
            self::assertSame(200, $orderOpinions->statusCode);

            $transportOpinions = $client->auctions()->getUserOpinions($companyId, 5, AuctionOpinionType::Transport);
            self::assertSame(200, $transportOpinions->statusCode);
        }

        try {
            $client->auctions()->getAuctionDetails(999999999);
            self::fail('Oczekiwano wyjątku ApiException dla nieistniejącego zlecenia giełdowego.');
        } catch (ApiException $e) {
            self::assertContains($e->statusCode, [400, 403, 404]);
        }
    }

    public function testPudoQueuePartnerAndParcelLockerErrorAndAccessContracts(): void
    {
        $client = $this->requireUserClient();

        try {
            $res = $client->queue()->cancelGenericCommand($this->generateUuidV4());
            self::assertContains($res->statusCode, [200, 204]);
        } catch (ApiException $e) {
            self::assertContains($e->statusCode, [400, 404]);
        }

        try {
            $inv = $client->pudo()->listInventory(['filters' => ['target' => 'all']]);
            self::assertSame(200, $inv->statusCode);
        } catch (ApiException $e) {
            self::assertContains($e->statusCode, [400, 401, 403, 404]);
        }

        try {
            $byCode = $client->pudo()->getPackageByAccessCode('000000');
            self::assertSame(200, $byCode->statusCode);
        } catch (ApiException $e) {
            self::assertContains($e->statusCode, [400, 401, 403, 404]);
        }

        if ($this->credentials()->hasOAuthClientCredentials()) {
            $appClient = $this->requireApplicationClient();
            try {
                $partnerRes = $appClient->partner()->getRegisterPartnerCommand('sandbox', $this->generateUuidV4());
                self::assertSame(200, $partnerRes->statusCode);
            } catch (ApiException $e) {
                self::assertContains($e->statusCode, [400, 401, 403, 404]);
            }
        }

        try {
            $client->parcelLockers()->submitApplication([], [], [], []);
            self::fail('Oczekiwano błędu walidacji dla pustego zgłoszenia automatu paczkowego.');
        } catch (ApiException $e) {
            self::assertContains($e->statusCode, [400, 401, 403, 422]);
        }
    }

    /**
     * @param array<mixed> $data
     */
    private function extractFirstCompanyId(array $data): ?int
    {
        $items = isset($data['companies']) && is_array($data['companies'])
            ? $data['companies']
            : $data;

        foreach ($items as $item) {
            if (!is_array($item)) {
                continue;
            }
            foreach (['company_id', 'id'] as $key) {
                if (isset($item[$key]) && is_int($item[$key])) {
                    return $item[$key];
                }
            }
        }

        return null;
    }
}
