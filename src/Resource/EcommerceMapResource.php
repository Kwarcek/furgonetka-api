<?php

declare(strict_types=1);

namespace Kwarcek\FurgonetkaApi\Resource;

use JsonSerializable;
use Kwarcek\FurgonetkaApi\Http\ApiResponse;

final readonly class EcommerceMapResource extends AbstractResource
{
    public function deactivateClient(string $uuid): ApiResponse
    {
        return $this->transport->request(
            'POST',
            '/ecommerce/map/clients/' . $this->encodePath($uuid) . '/action/deactivate',
        );
    }

    /**
     * @param array<string, mixed>|JsonSerializable $payload
     */
    public function updateClientDomains(string $uuid, array|JsonSerializable $payload): ApiResponse
    {
        return $this->transport->request(
            method: 'PATCH',
            path: '/ecommerce/map/clients/' . $this->encodePath($uuid),
            body: $payload,
        );
    }

    public function listClients(): ApiResponse
    {
        return $this->transport->request('GET', '/ecommerce/map/clients');
    }

    /**
     * @param array<string, mixed>|JsonSerializable $payload
     */
    public function registerClient(array|JsonSerializable $payload): ApiResponse
    {
        return $this->transport->request('POST', '/ecommerce/map/clients', body: $payload);
    }

    public function regenerateClientKey(string $uuid): ApiResponse
    {
        return $this->transport->request(
            'POST',
            '/ecommerce/map/clients/' . $this->encodePath($uuid) . '/action/regenerate-key',
        );
    }
}
