<?php

declare(strict_types=1);

namespace Kwarcek\FurgonetkaApi\UniversalIntegration\Dto;

use JsonSerializable;

final readonly class CheckoutProduct implements JsonSerializable
{
    /**
     * @param list<CheckoutProductAttribute>|null $attributes
     */
    public function __construct(
        public ?string $sourceProductId = null,
        public ?string $stockId = null,
        public ?float $quantity = null,
        public ?array $attributes = null,
    ) {
    }

    /**
     * @param array<string, mixed> $data
     */
    public static function fromArray(array $data): self
    {
        $attributes = null;
        if (isset($data['attributes']) && is_array($data['attributes'])) {
            $attributes = [];
            foreach ($data['attributes'] as $attr) {
                if (is_array($attr)) {
                    /** @var array<string, mixed> $attr */
                    $attributes[] = CheckoutProductAttribute::fromArray($attr);
                }
            }
        }

        $sourceProductId = isset($data['sourceProductId']) && is_string($data['sourceProductId'])
            ? $data['sourceProductId']
            : null;
        $quantity = isset($data['quantity']) && (is_float($data['quantity']) || is_int($data['quantity']))
            ? (float) $data['quantity']
            : null;

        return new self(
            sourceProductId: $sourceProductId,
            stockId: isset($data['stockId']) && is_string($data['stockId']) ? $data['stockId'] : null,
            quantity: $quantity,
            attributes: $attributes,
        );
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return array_filter([
            'sourceProductId' => $this->sourceProductId,
            'stockId' => $this->stockId,
            'quantity' => $this->quantity,
            'attributes' => $this->attributes !== null
                ? array_map(static fn (CheckoutProductAttribute $a): array => $a->toArray(), $this->attributes)
                : null,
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
