<?php

declare(strict_types=1);

namespace Kwarcek\FurgonetkaApi\Resource;

use Kwarcek\FurgonetkaApi\Http\ApiResponse;

final readonly class EcommerceReturnsResource extends AbstractResource
{
    public function getReturnRoute(
        string $shopDomain,
        ?string $userEmail = null,
        ?string $orderNumber = null,
        ?string $ref = null,
    ): ApiResponse {
        return $this->transport->request(
            method: 'GET',
            path: '/zwrot-zakupow/' . $this->encodePath($shopDomain),
            query: [
                'userEmail' => $userEmail,
                'orderNumber' => $orderNumber,
                'ref' => $ref,
            ],
            accept: '',
            useWebServer: true,
        );
    }

    public function buildReturnFormUrl(
        string $shopDomain,
        ?string $userEmail = null,
        ?string $orderNumber = null,
        ?string $ref = null,
    ): string {
        return $this->transport->buildUri(
            path: '/zwrot-zakupow/' . $this->encodePath($shopDomain),
            query: [
                'userEmail' => $userEmail,
                'orderNumber' => $orderNumber,
                'ref' => $ref,
            ],
            useWebServer: true,
        );
    }
}
