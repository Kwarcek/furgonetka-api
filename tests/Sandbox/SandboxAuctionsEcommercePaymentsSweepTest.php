<?php

declare(strict_types=1);

namespace Kwarcek\FurgonetkaApi\Tests\Sandbox;

use Kwarcek\FurgonetkaApi\Http\ApiResponse;

final class SandboxAuctionsEcommercePaymentsSweepTest extends SandboxTestCase
{
    public function testAuctionWriteEndpointsProbe(): void
    {
        $client = $this->requireUserClient();

        /** @var list<array{0: string, 1: callable(): ApiResponse}> $probes */
        $probes = [
            ['POST auction discussion entry', static fn (): ApiResponse => $client->auctions()->addDiscussionEntry(999999999, 999999999, ['comment' => 'sandbox probe'])],
            ['GET auction discussion', static fn (): ApiResponse => $client->auctions()->getDiscussion(999999999, 999999999)],
            ['POST auctions extend', static fn (): ApiResponse => $client->auctions()->extendAuction(999999999)],
            ['PUT auctions offer decision', static fn (): ApiResponse => $client->auctions()->decideOffer(999999999, [])],
            ['POST auction rate', static fn (): ApiResponse => $client->auctions()->rateCompany(999999999, [])],
        ];
        foreach ($probes as [$label, $call]) {
            $this->probeEndpoint($label, $call);
        }
    }

    public function testEcommerceMapRemainingEndpointsProbe(): void
    {
        $client = $this->requireUserClient();

        /** @var list<array{0: string, 1: callable(): ApiResponse}> $probes */
        $probes = [
            ['POST ecommerce/map/clients', static fn (): ApiResponse => $client->ecommerceMap()->registerClient([])],
            ['PATCH ecommerce/map/clients/{uuid}', fn (): ApiResponse => $client->ecommerceMap()->updateClientDomains($this->generateUuidV4(), ['urls' => ['sandbox-probe.example']])],
            ['POST regenerate-key', fn (): ApiResponse => $client->ecommerceMap()->regenerateClientKey($this->generateUuidV4())],
        ];
        foreach ($probes as [$label, $call]) {
            $this->probeEndpoint($label, $call);
        }
    }

    public function testPaymentsAndRegulationsEndpointsProbe(): void
    {
        $client = $this->requireUserClient();

        /** @var list<array{0: string, 1: callable(): ApiResponse}> $probes */
        $probes = [
            ['PUT /payments/create', static fn (): ApiResponse => $client->payments()->createPayment([])],
            ['GET /payments/{payment_id}/status', static fn (): ApiResponse => $client->payments()->getPaymentStatus(999999999)],
            ['POST /regulations', static fn (): ApiResponse => $client->regulations()->acceptRegulations([])],
        ];
        foreach ($probes as [$label, $call]) {
            $this->probeEndpoint($label, $call);
        }
    }

    public function testPartnerRegisterCommandProbe(): void
    {
        $client = $this->credentials()->hasOAuthClientCredentials()
            ? $this->requireApplicationClient()
            : $this->requireUserClient();

        $this->probeEndpoint(
            'PUT /account/register/{partner}/{uuid}',
            fn (): ApiResponse => $client->partner()->registerPartnerCommand('sandbox', $this->generateUuidV4(), [
                'email' => 'sandbox+nodata@example.com',
                'identifier' => 'sandbox-probe',
            ]),
        );
    }
}
