<?php

declare(strict_types=1);

namespace Kwarcek\FurgonetkaApi\Dto\Points;

use JsonSerializable;
use Kwarcek\FurgonetkaApi\Dto\Internal\PayloadCast;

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
                ? Coordinates::fromArray(PayloadCast::asStringKeyedArray($data['coordinates']))
                : null,
            searchPhrase: PayloadCast::stringOrNull($data['search_phrase'] ?? null),
            address: isset($data['address']) && is_array($data['address'])
                ? PayloadCast::asStringKeyedArray($data['address'])
                : null,
            pointsMaxDistance: PayloadCast::floatOrNull($data['points_max_distance'] ?? null),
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
}
