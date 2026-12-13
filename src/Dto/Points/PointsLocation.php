<?php

declare(strict_types=1);

namespace Kwarcek\FurgonetkaApi\Dto\Points;

use JsonSerializable;

final readonly class PointsLocation implements JsonSerializable
{
    /**
     * @param array<string, mixed>|null $address
     */
    public function __construct(
        public ?Coordinates $coordinates = null,
        public ?string $searchPhrase = null,
        public ?array $address = null,
        public ?float $pointsMaxDistance = null,
    ) {
    }

    /**
     * @param array<string, mixed> $data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            coordinates: isset($data['coordinates']) && is_array($data['coordinates'])
                ? Coordinates::fromArray(self::asStringKeyedArray($data['coordinates']))
                : null,
            searchPhrase: isset($data['search_phrase']) && is_string($data['search_phrase'])
                ? $data['search_phrase']
                : null,
            address: isset($data['address']) && is_array($data['address'])
                ? self::asStringKeyedArray($data['address'])
                : null,
            pointsMaxDistance: isset($data['points_max_distance'])
                && (is_float($data['points_max_distance']) || is_int($data['points_max_distance']))
                ? (float) $data['points_max_distance']
                : null,
        );
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return array_filter([
            'coordinates' => $this->coordinates?->toArray(),
            'search_phrase' => $this->searchPhrase,
            'address' => $this->address,
            'points_max_distance' => $this->pointsMaxDistance,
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
     * @param array<int|string, mixed> $value
     * @return array<string, mixed>
     */
    private static function asStringKeyedArray(array $value): array
    {
        /** @var array<string, mixed> $value */
        return $value;
    }
}
