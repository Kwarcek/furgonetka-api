<?php

declare(strict_types=1);

namespace Kwarcek\FurgonetkaApi\Dto\Account;

use InvalidArgumentException;
use JsonSerializable;

final readonly class AddressBookEntryRequest implements JsonSerializable
{
    public function __construct(
        public string $company,
        public ?string $name = null,
        public ?string $email = null,
        public ?string $street = null,
        public ?string $buildingNumber = null,
        public ?string $flatNumber = null,
        public ?string $postcode = null,
        public ?string $city = null,
        public ?string $countryCode = null,
        public ?string $county = null,
        public ?string $nip = null,
        public ?string $iban = null,
        public ?string $ibanName = null,
        public ?string $phone = null,
        public ?string $point = null,
        public ?string $service = null,
        public ?bool $defaultPickup = null,
        public ?bool $defaultMyAddress = null,
        public ?bool $defaultSender = null,
        public ?bool $isPublic = null,
        public ?string $uuid = null,
    ) {
    }

    /**
     * @param array<string, mixed> $data
     */
    public static function fromArray(array $data): self
    {
        if (!isset($data['company']) || !is_string($data['company'])) {
            throw new InvalidArgumentException(
                "Missing or invalid required AddressBookEntryRequest field 'company'.",
            );
        }

        $company = $data['company'];

        return new self(
            company: $company,
            name: isset($data['name']) && is_string($data['name']) ? $data['name'] : null,
            email: isset($data['email']) && is_string($data['email']) ? $data['email'] : null,
            street: isset($data['street']) && is_string($data['street']) ? $data['street'] : null,
            buildingNumber: isset($data['building_number']) && is_string($data['building_number'])
                ? $data['building_number']
                : null,
            flatNumber: isset($data['flat_number']) && is_string($data['flat_number'])
                ? $data['flat_number']
                : null,
            postcode: isset($data['postcode']) && is_string($data['postcode']) ? $data['postcode'] : null,
            city: isset($data['city']) && is_string($data['city']) ? $data['city'] : null,
            countryCode: isset($data['country_code']) && is_string($data['country_code'])
                ? $data['country_code']
                : null,
            county: isset($data['county']) && is_string($data['county']) ? $data['county'] : null,
            nip: isset($data['nip']) && is_string($data['nip']) ? $data['nip'] : null,
            iban: isset($data['iban']) && is_string($data['iban']) ? $data['iban'] : null,
            ibanName: isset($data['iban_name']) && is_string($data['iban_name']) ? $data['iban_name'] : null,
            phone: isset($data['phone']) && is_string($data['phone']) ? $data['phone'] : null,
            point: isset($data['point']) && is_string($data['point']) ? $data['point'] : null,
            service: isset($data['service']) && is_string($data['service']) ? $data['service'] : null,
            defaultPickup: isset($data['default_pickup']) && is_bool($data['default_pickup'])
                ? $data['default_pickup']
                : null,
            defaultMyAddress: isset($data['default_my_address']) && is_bool($data['default_my_address'])
                ? $data['default_my_address']
                : null,
            defaultSender: isset($data['default_sender']) && is_bool($data['default_sender'])
                ? $data['default_sender']
                : null,
            isPublic: isset($data['is_public']) && is_bool($data['is_public']) ? $data['is_public'] : null,
            uuid: isset($data['uuid']) && is_string($data['uuid']) ? $data['uuid'] : null,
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
            'email' => $this->email,
            'street' => $this->street,
            'building_number' => $this->buildingNumber,
            'flat_number' => $this->flatNumber,
            'postcode' => $this->postcode,
            'city' => $this->city,
            'country_code' => $this->countryCode,
            'county' => $this->county,
            'nip' => $this->nip,
            'iban' => $this->iban,
            'iban_name' => $this->ibanName,
            'phone' => $this->phone,
            'point' => $this->point,
            'service' => $this->service,
            'default_pickup' => $this->defaultPickup,
            'default_my_address' => $this->defaultMyAddress,
            'default_sender' => $this->defaultSender,
            'is_public' => $this->isPublic,
            'uuid' => $this->uuid,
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
