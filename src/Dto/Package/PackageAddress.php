<?php

declare(strict_types=1);

namespace Kwarcek\FurgonetkaApi\Dto\Package;

use InvalidArgumentException;
use JsonSerializable;
use Kwarcek\FurgonetkaApi\Dto\Internal\PayloadCast;

final readonly class PackageAddress implements JsonSerializable
{
    public function __construct(
        public ?string $street = null,
        public ?string $postcode = null,
        public ?string $city = null,
        public ?string $name = null,
        public ?string $company = null,
        public ?string $countryCode = null,
        public ?string $county = null,
        public ?string $email = null,
        public ?string $phone = null,
        public ?string $point = null,
    ) {
    }

    /**
     * @param array<string, mixed> $data
     */
    public static function fromArray(array $data, bool $requireAddressFields = true): self
    {
        $hasPoint = isset($data['point']) && is_string($data['point']) && $data['point'] !== '';
        if ($requireAddressFields && !$hasPoint) {
            foreach (['street', 'postcode', 'city'] as $required) {
                if (!isset($data[$required]) || !is_string($data[$required])) {
                    throw new InvalidArgumentException(
                        "Missing or invalid required PackageAddress field '{$required}'.",
                    );
                }
            }
        }

        return new self(
            street: PayloadCast::stringOrNull($data['street'] ?? null),
            postcode: PayloadCast::stringOrNull($data['postcode'] ?? null),
            city: PayloadCast::stringOrNull($data['city'] ?? null),
            name: PayloadCast::stringOrNull($data['name'] ?? null),
            company: PayloadCast::stringOrNull($data['company'] ?? null),
            countryCode: PayloadCast::stringOrNull($data['country_code'] ?? null),
            county: PayloadCast::stringOrNull($data['county'] ?? null),
            email: PayloadCast::stringOrNull($data['email'] ?? null),
            phone: PayloadCast::stringOrNull($data['phone'] ?? null),
            point: PayloadCast::stringOrNull($data['point'] ?? null),
        );
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return array_filter([
            'name' => $this->name,
            'company' => $this->company,
            'street' => $this->street,
            'postcode' => $this->postcode,
            'city' => $this->city,
            'country_code' => $this->countryCode,
            'county' => $this->county,
            'email' => $this->email,
            'phone' => $this->phone,
            'point' => $this->point,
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
