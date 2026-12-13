<?php

declare(strict_types=1);

namespace Kwarcek\FurgonetkaApi\Resource;

use JsonSerializable;
use Kwarcek\FurgonetkaApi\Http\ApiResponse;

final readonly class PartnerResource extends AbstractResource
{
    public function getRegisterPartnerCommand(string $partner, string $uuid): ApiResponse
    {
        return $this->transport->request(
            'GET',
            '/account/register/' . $this->encodePath($partner) . '/' . $this->encodePath($uuid),
        );
    }

    /**
     * @param array<string, mixed>|JsonSerializable $payload
     */
    public function registerPartnerCommand(string $partner, string $uuid, array|JsonSerializable $payload): ApiResponse
    {
        return $this->transport->request(
            method: 'PUT',
            path: '/account/register/' . $this->encodePath($partner) . '/' . $this->encodePath($uuid),
            body: $payload,
        );
    }
}
