<?php

declare(strict_types=1);

namespace Kwarcek\FurgonetkaApi\UniversalIntegration\Dto;

use InvalidArgumentException;
use JsonSerializable;

final readonly class TrackingNumberIn implements JsonSerializable
{
    public function __construct(
        public TrackingDetails $tracking,
    ) {
    }

    /**
     * @param array<string, mixed> $data
     */
    public static function fromArray(array $data): self
    {
        if (!isset($data['tracking']) || !is_array($data['tracking'])) {
            throw new InvalidArgumentException("Missing or invalid required TrackingNumberIn field 'tracking'.");
        }

        /** @var array<string, mixed> $tracking */
        $tracking = $data['tracking'];

        return new self(
            tracking: TrackingDetails::fromArray($tracking),
        );
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'tracking' => $this->tracking->toArray(),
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
