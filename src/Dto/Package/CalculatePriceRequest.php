<?php

declare(strict_types=1);

namespace Kwarcek\FurgonetkaApi\Dto\Package;

use InvalidArgumentException;
use JsonSerializable;

final readonly class CalculatePriceRequest implements JsonSerializable
{
    /**
     * @param array<string, mixed>|CreatePackageRequest $package
     * @param list<string>|null $services carrier codes (`ServicesParams.service`)
     * @param list<int>|null $serviceIds configured service ids (`ServicesParams.service_id`)
     */
    public function __construct(
        public array|CreatePackageRequest $package,
        public ?array $services = null,
        public ?array $serviceIds = null,
    ) {
    }

    /**
     * @param array<string, mixed> $data
     */
    public static function fromArray(array $data): self
    {
        if (!isset($data['package']) || !is_array($data['package'])) {
            throw new InvalidArgumentException("Missing or invalid required CalculatePriceRequest field 'package'.");
        }

        /** @var array<string, mixed> $package */
        $package = $data['package'];

        /** @var array<string, mixed> $services */
        $services = isset($data['services']) && is_array($data['services']) ? $data['services'] : [];

        return new self(
            package: CreatePackageRequest::fromArray($package),
            services: self::stringList($services['service'] ?? null),
            serviceIds: self::intList($services['service_id'] ?? null),
        );
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        $services = array_filter([
            'service' => $this->services,
            'service_id' => $this->serviceIds,
        ], static fn (mixed $value): bool => $value !== null);

        return array_filter([
            'package' => $this->package instanceof CreatePackageRequest
                ? $this->package->toArray()
                : $this->package,
            'services' => $services === [] ? null : $services,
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
     * @return list<string>|null
     */
    private static function stringList(mixed $value): ?array
    {
        if (!is_array($value)) {
            return null;
        }

        $list = [];
        foreach ($value as $item) {
            if (is_string($item)) {
                $list[] = $item;
            }
        }

        return $list === [] ? null : $list;
    }

    /**
     * @return list<int>|null
     */
    private static function intList(mixed $value): ?array
    {
        if (!is_array($value)) {
            return null;
        }

        $list = [];
        foreach ($value as $item) {
            if (is_int($item)) {
                $list[] = $item;
            }
        }

        return $list === [] ? null : $list;
    }
}
