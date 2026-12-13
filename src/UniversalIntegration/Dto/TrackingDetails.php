<?php

declare(strict_types=1);

namespace Kwarcek\FurgonetkaApi\UniversalIntegration\Dto;

use InvalidArgumentException;
use JsonSerializable;
use Kwarcek\FurgonetkaApi\Enum\UniversalCourierService;

final readonly class TrackingDetails implements JsonSerializable
{
    public function __construct(
        public string $number,
        public UniversalCourierService|string $courierService,
    ) {
    }

    /**
     * @param array<string, mixed> $data
     */
    public static function fromArray(array $data): self
    {
        if (!isset($data['number']) || !is_string($data['number'])) {
            throw new InvalidArgumentException("Missing or invalid required tracking field 'number'.");
        }
        if (!isset($data['courierService']) || !is_string($data['courierService'])) {
            throw new InvalidArgumentException("Missing or invalid required tracking field 'courierService'.");
        }

        $service = UniversalCourierService::tryFrom($data['courierService']) ?? $data['courierService'];

        return new self(
            number: $data['number'],
            courierService: $service,
        );
    }

    /**
     * @return array<string, string>
     */
    public function toArray(): array
    {
        return [
            'number' => $this->number,
            'courierService' => $this->courierService instanceof UniversalCourierService
                ? $this->courierService->value
                : $this->courierService,
        ];
    }

    /**
     * @return array<string, string>
     */
    public function jsonSerialize(): array
    {
        return $this->toArray();
    }
}
