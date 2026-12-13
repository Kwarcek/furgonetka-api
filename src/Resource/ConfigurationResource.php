<?php

declare(strict_types=1);

namespace Kwarcek\FurgonetkaApi\Resource;

use JsonSerializable;
use Kwarcek\FurgonetkaApi\Enum\ApiVersion;
use Kwarcek\FurgonetkaApi\Enum\StatementPlace;
use Kwarcek\FurgonetkaApi\Http\ApiResponse;

final readonly class ConfigurationResource extends AbstractResource
{
    public function getAllowedCountries(): ApiResponse
    {
        return $this->transport->request('GET', '/configuration/allowed-countries');
    }

    public function getDictionary(): ApiResponse
    {
        return $this->transport->request('GET', '/configuration/dictionary');
    }

    /**
     * @param array<string, mixed>|JsonSerializable|null $filters
     */
    public function getServicesStatements(
        array|JsonSerializable|null $filters = null,
        ApiVersion $version = ApiVersion::V1,
    ): ApiResponse {
        return $this->transport->request(
            method: 'GET',
            path: '/configuration/services-statements',
            query: ['filters' => $filters],
            accept: $version->value,
        );
    }

    public function getStatements(StatementPlace|string|null $place = null): ApiResponse
    {
        return $this->transport->request('GET', '/configuration/statements', query: [
            'place' => $place,
        ]);
    }
}
