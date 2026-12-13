<?php

declare(strict_types=1);

namespace Kwarcek\FurgonetkaApi\Dto\Package;

use JsonSerializable;
use Kwarcek\FurgonetkaApi\Enum\PackageType;

final readonly class Parcel implements JsonSerializable
{
    public function __construct(
        public ?int $width = null,
        public ?int $depth = null,
        public ?int $height = null,
        public ?float $weight = null,
        public ?float $value = null,
        public ?string $description = null,
        public PackageType|string|null $type = null,
        public ?int $quantity = null,
        public ?string $brand = null,
        public ?string $model = null,
    ) {
    }

    /**
     * @param array<string, mixed> $data
     */
    public static function fromArray(array $data): self
    {
        $type = null;
        if (isset($data['type']) && is_string($data['type'])) {
            $type = PackageType::tryFrom($data['type']) ?? $data['type'];
        }

        return new self(
            width: isset($data['width']) && is_int($data['width']) ? $data['width'] : null,
            depth: isset($data['depth']) && is_int($data['depth']) ? $data['depth'] : null,
            height: isset($data['height']) && is_int($data['height']) ? $data['height'] : null,
            weight: isset($data['weight']) && (is_float($data['weight']) || is_int($data['weight']))
                ? (float) $data['weight']
                : null,
            value: isset($data['value']) && (is_float($data['value']) || is_int($data['value']))
                ? (float) $data['value']
                : null,
            description: isset($data['description']) && is_string($data['description'])
                ? $data['description']
                : null,
            type: $type,
            quantity: isset($data['quantity']) && is_int($data['quantity']) ? $data['quantity'] : null,
            brand: isset($data['brand']) && is_string($data['brand']) ? $data['brand'] : null,
            model: isset($data['model']) && is_string($data['model']) ? $data['model'] : null,
        );
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return array_filter([
            'width' => $this->width,
            'depth' => $this->depth,
            'height' => $this->height,
            'weight' => $this->weight,
            'value' => $this->value,
            'description' => $this->description,
            'type' => $this->type instanceof PackageType ? $this->type->value : $this->type,
            'quantity' => $this->quantity,
            'brand' => $this->brand,
            'model' => $this->model,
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
