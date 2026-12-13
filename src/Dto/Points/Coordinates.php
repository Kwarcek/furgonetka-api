<?php

declare(strict_types=1);

namespace Kwarcek\FurgonetkaApi\Dto\Points;

use InvalidArgumentException;
use JsonSerializable;

final readonly class Coordinates implements JsonSerializable
{
    public function __construct(
        public float $latitude,
        public float $longitude,
    ) {
    }

    /**
     * @param array<string, mixed> $data
     */
    public static function fromArray(array $data): self
    {
        foreach (['latitude', 'longitude'] as $required) {
            if (!isset($data[$required]) || (!is_float($data[$required]) && !is_int($data[$required]))) {
                throw new InvalidArgumentException(
                    "Missing or invalid required Coordinates field '{$required}'.",
                );
            }
        }

        /** @var float|int $latitude */
        $latitude = $data['latitude'];
        /** @var float|int $longitude */
        $longitude = $data['longitude'];

        return new self(
            latitude: (float) $latitude,
            longitude: (float) $longitude,
        );
    }

    /**
     * @return array{latitude: float, longitude: float}
     */
    public function toArray(): array
    {
        return [
            'latitude' => $this->latitude,
            'longitude' => $this->longitude,
        ];
    }

    /**
     * @return array{latitude: float, longitude: float}
     */
    public function jsonSerialize(): array
    {
        return $this->toArray();
    }
}
