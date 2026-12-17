<?php

declare(strict_types=1);

namespace Kwarcek\FurgonetkaApi\UniversalIntegration\Dto;

use InvalidArgumentException;
use JsonSerializable;
use Kwarcek\FurgonetkaApi\Dto\Internal\PayloadCast;

final readonly class Product implements JsonSerializable
{
    /**
     * @param int|null $vat Deprecated in official Universal Integration OpenAPI specification in favor of $taxRate.
     */
    public function __construct(
        public string $sourceProductId,
        public string $name,
        public float $priceGross,
        public float $quantity,
        public ?float $priceNet = null,
        /** @deprecated Use $taxRate instead (marked deprecated in official OpenAPI spec). */
        public ?int $vat = null,
        public ?float $taxRate = null,
        public ?float $weight = null,
        public ?int $width = null,
        public ?int $height = null,
        public ?int $depth = null,
        public ?string $sku = null,
        public ?string $gtin = null,
        public ?string $imageUrl = null,
        public ?string $unit = null,
    ) {
    }

    /**
     * @param array<string, mixed> $data
     */
    public static function fromArray(array $data): self
    {
        if (!isset($data['sourceProductId']) || !is_string($data['sourceProductId'])) {
            throw new InvalidArgumentException("Missing or invalid required Product field 'sourceProductId'.");
        }
        if (!isset($data['name']) || !is_string($data['name'])) {
            throw new InvalidArgumentException("Missing or invalid required Product field 'name'.");
        }
        if (!isset($data['priceGross']) || (!is_float($data['priceGross']) && !is_int($data['priceGross']))) {
            throw new InvalidArgumentException("Missing or invalid required Product field 'priceGross'.");
        }
        if (!isset($data['quantity']) || (!is_float($data['quantity']) && !is_int($data['quantity']))) {
            throw new InvalidArgumentException("Missing or invalid required Product field 'quantity'.");
        }

        return new self(
            sourceProductId: $data['sourceProductId'],
            name: $data['name'],
            priceGross: (float) $data['priceGross'],
            quantity: (float) $data['quantity'],
            priceNet: PayloadCast::floatOrNull($data['priceNet'] ?? null),
            vat: PayloadCast::intOrNull($data['vat'] ?? null),
            taxRate: PayloadCast::floatOrNull($data['taxRate'] ?? null),
            weight: PayloadCast::floatOrNull($data['weight'] ?? null),
            width: PayloadCast::intOrNull($data['width'] ?? null),
            height: PayloadCast::intOrNull($data['height'] ?? null),
            depth: PayloadCast::intOrNull($data['depth'] ?? null),
            sku: PayloadCast::stringOrNull($data['sku'] ?? null),
            gtin: PayloadCast::stringOrNull($data['gtin'] ?? null),
            imageUrl: PayloadCast::stringOrNull($data['imageUrl'] ?? null),
            unit: PayloadCast::stringOrNull($data['unit'] ?? null),
        );
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        $result = [
            'sourceProductId' => $this->sourceProductId,
            'name' => $this->name,
            'priceGross' => $this->priceGross,
            'priceNet' => $this->priceNet,
            'taxRate' => $this->taxRate,
            'weight' => $this->weight,
            'quantity' => $this->quantity,
            'width' => $this->width,
            'height' => $this->height,
            'depth' => $this->depth,
            'sku' => $this->sku,
            'gtin' => $this->gtin,
            'imageUrl' => $this->imageUrl,
            'unit' => $this->unit,
        ];

        $vat = $this->readDeprecatedVat();
        if ($vat !== null) {
            $result['vat'] = $vat;
        }

        return $result;
    }

    /**
     * @return array<string, mixed>
     */
    public function jsonSerialize(): array
    {
        return $this->toArray();
    }

    private function readDeprecatedVat(): ?int
    {
        /** @var array<string, mixed> $vars */
        $vars = get_object_vars($this);

        return isset($vars['vat']) && is_int($vars['vat']) ? $vars['vat'] : null;
    }
}
