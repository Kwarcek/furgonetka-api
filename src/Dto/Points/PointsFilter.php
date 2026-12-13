<?php

declare(strict_types=1);

namespace Kwarcek\FurgonetkaApi\Dto\Points;

use InvalidArgumentException;
use JsonSerializable;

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
        $services = self::stringList($data['services'] ?? null);
        if ($services === null) {
            throw new InvalidArgumentException("Missing or invalid required PointsFilter field 'services'.");
        }

        return new self(
            services: $services,
            pointTypes: self::stringList($data['point_types'] ?? null),
            mapBounds: isset($data['map_bounds']) && is_array($data['map_bounds'])
                ? self::asStringKeyedArray($data['map_bounds'])
                : null,
            type: isset($data['type']) && is_string($data['type']) ? $data['type'] : null,
            countryCodes: self::stringList($data['country_codes'] ?? null),
            pointId: isset($data['point_id']) && is_string($data['point_id']) ? $data['point_id'] : null,
            limit: isset($data['limit']) && is_int($data['limit']) ? $data['limit'] : null,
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

    /**
     * @return list<string>
     */
    private static function stringList(mixed $value): ?array
    {
        if (!is_array($value)) {
            return null;
        }

        $list = [];
        foreach ($value as $item) {
            if (is_string($item)) {
                $list[] = $item;
            }
        }

        return $list === [] ? null : $list;
    }

    /**
     * @param array<int|string, mixed> $value
     * @return array<string, mixed>
     */
    private static function asStringKeyedArray(array $value): array
    {
        /** @var array<string, mixed> $value */
        return $value;
    }
}
