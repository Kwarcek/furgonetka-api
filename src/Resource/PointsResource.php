<?php

declare(strict_types=1);

namespace Kwarcek\FurgonetkaApi\Resource;

use JsonSerializable;
use Kwarcek\FurgonetkaApi\Dto\Points\PointsMapRequest;
use Kwarcek\FurgonetkaApi\Http\ApiResponse;

final readonly class PointsResource extends AbstractResource
{
    /**
     * @param array<string, mixed>|PointsMapRequest|JsonSerializable $payload
     */
    public function getPointsMap(array|JsonSerializable $payload): ApiResponse
    {
        return $this->transport->request('POST', '/points/map', body: $payload);
    }
}
