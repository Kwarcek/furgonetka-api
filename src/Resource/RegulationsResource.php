<?php

declare(strict_types=1);

namespace Kwarcek\FurgonetkaApi\Resource;

use JsonSerializable;
use Kwarcek\FurgonetkaApi\Enum\RegulationsType;
use Kwarcek\FurgonetkaApi\Http\ApiResponse;

final readonly class RegulationsResource extends AbstractResource
{
    public function getRegulations(
        RegulationsType|string|null $type = null,
        ?bool $companyOwnerRegulations = null,
    ): ApiResponse {
        return $this->transport->request('GET', '/regulations', query: [
            'type' => $type,
            'companyOwnerRegulations' => $companyOwnerRegulations,
        ]);
    }

    /**
     * @param array<string, mixed>|JsonSerializable $payload
     */
    public function acceptRegulations(array|JsonSerializable $payload): ApiResponse
    {
        return $this->transport->request('POST', '/regulations', body: $payload);
    }
}
