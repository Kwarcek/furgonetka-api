<?php

declare(strict_types=1);

namespace Kwarcek\FurgonetkaApi\Dto\Points;

use InvalidArgumentException;
use JsonSerializable;

final readonly class PointsMapRequest implements JsonSerializable
{
    public function __construct(
        public PointsLocation $location,
        public PointsFilter $filters,
    ) {
    }

    /**
     * @param array<string, mixed> $data
     */
    public static function fromArray(array $data): self
    {
        foreach (['location', 'filters'] as $required) {
            if (!isset($data[$required]) || !is_array($data[$required])) {
                throw new InvalidArgumentException(
                    "Missing or invalid required PointsMapRequest field '{$required}'.",
                );
            }
        }

        /** @var array<string, mixed> $location */
        $location = $data['location'];
        /** @var array<string, mixed> $filters */
        $filters = $data['filters'];

        return new self(
            location: PointsLocation::fromArray($location),
            filters: PointsFilter::fromArray($filters),
        );
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'location' => $this->location->toArray(),
            'filters' => $this->filters->toArray(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function jsonSerialize(): array
    {
        return $this->toArray();
    }
}
