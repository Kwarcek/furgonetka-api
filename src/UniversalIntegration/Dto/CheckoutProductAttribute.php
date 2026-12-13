<?php

declare(strict_types=1);

namespace Kwarcek\FurgonetkaApi\UniversalIntegration\Dto;

use JsonSerializable;

final readonly class CheckoutProductAttribute implements JsonSerializable
{
    public function __construct(
        public ?string $name = null,
        public ?string $value = null,
        public ?string $id = null,
        public ?string $valueId = null,
    ) {
    }

    /**
     * @param array<string, mixed> $data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            name: isset($data['name']) && is_string($data['name']) ? $data['name'] : null,
            value: isset($data['value']) && is_string($data['value']) ? $data['value'] : null,
            id: isset($data['id']) && is_string($data['id']) ? $data['id'] : null,
            valueId: isset($data['valueId']) && is_string($data['valueId']) ? $data['valueId'] : null,
        );
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return array_filter([
            'name' => $this->name,
            'value' => $this->value,
            'id' => $this->id,
            'valueId' => $this->valueId,
        ], static fn (mixed $v): bool => $v !== null);
    }

    /**
     * @return array<string, mixed>
     */
    public function jsonSerialize(): array
    {
        return $this->toArray();
    }
}
