<?php

declare(strict_types=1);

namespace Kwarcek\FurgonetkaApi\UniversalIntegration\Dto;

use InvalidArgumentException;
use JsonSerializable;

final readonly class ShippingAddress implements JsonSerializable
{
    public function __construct(
        public string $street,
        public string $city,
        public string $postcode,
        public string $countryCode,
        public string $phone,
        public string $email,
        public ?string $company = null,
        public ?string $name = null,
        public ?string $surname = null,
    ) {
    }

    /**
     * @param array<string, mixed> $data
     */
    public static function fromArray(array $data): self
    {
        foreach (['street', 'city', 'postcode', 'countryCode', 'phone', 'email'] as $required) {
            if (!isset($data[$required]) || !is_string($data[$required])) {
                throw new InvalidArgumentException("Missing or invalid required ShippingAddress field '{$required}'.");
            }
        }

        /** @var string $street */
        $street = $data['street'];
        /** @var string $city */
        $city = $data['city'];
        /** @var string $postcode */
        $postcode = $data['postcode'];
        /** @var string $countryCode */
        $countryCode = $data['countryCode'];
        /** @var string $phone */
        $phone = $data['phone'];
        /** @var string $email */
        $email = $data['email'];

        return new self(
            street: $street,
            city: $city,
            postcode: $postcode,
            countryCode: $countryCode,
            phone: $phone,
            email: $email,
            company: isset($data['company']) && is_string($data['company']) ? $data['company'] : null,
            name: isset($data['name']) && is_string($data['name']) ? $data['name'] : null,
            surname: isset($data['surname']) && is_string($data['surname']) ? $data['surname'] : null,
        );
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'company' => $this->company,
            'name' => $this->name,
            'surname' => $this->surname,
            'street' => $this->street,
            'city' => $this->city,
            'postcode' => $this->postcode,
            'countryCode' => $this->countryCode,
            'phone' => $this->phone,
            'email' => $this->email,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function jsonSerialize(): array
    {
        return $this->toArray();
    }
}
