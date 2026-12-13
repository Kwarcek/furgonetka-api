<?php

declare(strict_types=1);

namespace Kwarcek\FurgonetkaApi\UniversalIntegration\Dto;

use InvalidArgumentException;
use JsonSerializable;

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
            priceNet: self::optFloat($data, 'priceNet'),
            vat: isset($data['vat']) && is_int($data['vat']) ? $data['vat'] : null,
            taxRate: self::optFloat($data, 'taxRate'),
            weight: self::optFloat($data, 'weight'),
            width: isset($data['width']) && is_int($data['width']) ? $data['width'] : null,
            height: isset($data['height']) && is_int($data['height']) ? $data['height'] : null,
            depth: isset($data['depth']) && is_int($data['depth']) ? $data['depth'] : null,
            sku: isset($data['sku']) && is_string($data['sku']) ? $data['sku'] : null,
            gtin: isset($data['gtin']) && is_string($data['gtin']) ? $data['gtin'] : null,
            imageUrl: isset($data['imageUrl']) && is_string($data['imageUrl']) ? $data['imageUrl'] : null,
            unit: isset($data['unit']) && is_string($data['unit']) ? $data['unit'] : null,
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

    /**
     * @param array<string, mixed> $data
     */
    private static function optFloat(array $data, string $key): ?float
    {
        return isset($data[$key]) && (is_float($data[$key]) || is_int($data[$key]))
            ? (float) $data[$key]
            : null;
    }

    private function readDeprecatedVat(): ?int
    {
        /** @var array<string, mixed> $vars */
        $vars = get_object_vars($this);

        return isset($vars['vat']) && is_int($vars['vat']) ? $vars['vat'] : null;
    }
}
