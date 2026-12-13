<?php

declare(strict_types=1);

namespace Kwarcek\FurgonetkaApi\Dto\Package;

use InvalidArgumentException;
use JsonSerializable;

final readonly class PackageAddress implements JsonSerializable
{
    public function __construct(
        public string $street,
        public string $postcode,
        public string $city,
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
    public static function fromArray(array $data): self
    {
        foreach (['street', 'postcode', 'city'] as $required) {
            if (!isset($data[$required]) || !is_string($data[$required])) {
                throw new InvalidArgumentException(
                    "Missing or invalid required PackageAddress field '{$required}'.",
                );
            }
        }

        /** @var string $street */
        $street = $data['street'];
        /** @var string $postcode */
        $postcode = $data['postcode'];
        /** @var string $city */
        $city = $data['city'];

        return new self(
            street: $street,
            postcode: $postcode,
            city: $city,
            name: isset($data['name']) && is_string($data['name']) ? $data['name'] : null,
            company: isset($data['company']) && is_string($data['company']) ? $data['company'] : null,
            countryCode: isset($data['country_code']) && is_string($data['country_code'])
                ? $data['country_code']
                : null,
            county: isset($data['county']) && is_string($data['county']) ? $data['county'] : null,
            email: isset($data['email']) && is_string($data['email']) ? $data['email'] : null,
            phone: isset($data['phone']) && is_string($data['phone']) ? $data['phone'] : null,
            point: isset($data['point']) && is_string($data['point']) ? $data['point'] : null,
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
