<?php

declare(strict_types=1);

namespace Kwarcek\FurgonetkaApi\Dto\Package;

use InvalidArgumentException;
use JsonSerializable;
use Kwarcek\FurgonetkaApi\Dto\Internal\PayloadCast;

final readonly class CalculatePriceRequest implements JsonSerializable
{
    /**
     * @param array<string, mixed>|CreatePackageRequest|UpdatePackageRequest $package
     * @param list<string>|null $services carrier codes (`ServicesParams.service`)
     * @param list<int>|null $serviceIds configured service ids (`ServicesParams.service_id`)
     */
    public function __construct(
        public array|CreatePackageRequest|UpdatePackageRequest $package,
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
            package: isset($package['service_id']) && is_int($package['service_id'])
                ? CreatePackageRequest::fromArray($package)
                : UpdatePackageRequest::fromArray($package, requireAddressFields: false),
            services: PayloadCast::stringList($services['service'] ?? null),
            serviceIds: PayloadCast::intList($services['service_id'] ?? null),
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

        $isDto = $this->package instanceof CreatePackageRequest || $this->package instanceof UpdatePackageRequest;

        return array_filter([
            'package' => $isDto ? $this->package->toArray() : $this->package,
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
}
