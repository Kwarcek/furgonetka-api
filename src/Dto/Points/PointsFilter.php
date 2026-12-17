<?php

declare(strict_types=1);

namespace Kwarcek\FurgonetkaApi\Dto\Points;

use InvalidArgumentException;
use JsonSerializable;
use Kwarcek\FurgonetkaApi\Dto\Internal\PayloadCast;

final readonly class PointsFilter implements JsonSerializable
{
    /**
     * @param list<string> $services
     * @param list<string>|null $pointTypes
     * @param array<string, mixed>|null $mapBounds
     * @param list<string>|null $countryCodes
     */
    public function __construct(
        public array $services,
        public ?array $pointTypes = null,
        public ?array $mapBounds = null,
        public ?string $type = null,
        public ?array $countryCodes = null,
        public ?string $pointId = null,
        public ?int $limit = null,
    ) {
        if ($this->services === []) {
            throw new InvalidArgumentException('PointsFilter requires at least one service.');
        }
    }

    /**
     * @param array<string, mixed> $data
     */
    public static function fromArray(array $data): self
    {
        $services = PayloadCast::stringList($data['services'] ?? null);
        if ($services === null) {
            throw new InvalidArgumentException("Missing or invalid required PointsFilter field 'services'.");
        }

        return new self(
            services: $services,
            pointTypes: PayloadCast::stringList($data['point_types'] ?? null),
            mapBounds: isset($data['map_bounds']) && is_array($data['map_bounds'])
                ? PayloadCast::asStringKeyedArray($data['map_bounds'])
                : null,
            type: PayloadCast::stringOrNull($data['type'] ?? null),
            countryCodes: PayloadCast::stringList($data['country_codes'] ?? null),
            pointId: PayloadCast::stringOrNull($data['point_id'] ?? null),
            limit: PayloadCast::intOrNull($data['limit'] ?? null),
        );
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return array_filter([
            'services' => $this->services,
            'point_types' => $this->pointTypes,
            'map_bounds' => $this->mapBounds,
            'type' => $this->type,
            'country_codes' => $this->countryCodes,
            'point_id' => $this->pointId,
            'limit' => $this->limit,
        ], static fn (mixed $value): bool => $value !== null);
    }

    /**
     * @return array<string, mixed>
     */
    public function jsonSerialize(): array
    {
        return $this->toArray();
    }
}
