<?php

declare(strict_types=1);

namespace Kwarcek\FurgonetkaApi\Dto\Package;

use InvalidArgumentException;
use JsonSerializable;
use Kwarcek\FurgonetkaApi\Enum\PackageType;

final readonly class CreatePackageRequest implements JsonSerializable
{
    /**
     * @param list<Parcel> $parcels
     * @param array<string, mixed>|null $duty
     * @param array<string, mixed>|null $payer
     * @param list<string>|null $filesUuids
     * @param list<string>|null $photos
     * @param list<array<string, mixed>>|null $tires
     * @param array<string, mixed>|null $auction
     * @param array<string, mixed>|null $additionalServices
     */
    public function __construct(
        public int $serviceId,
        public PackageAddress $pickup,
        public PackageAddress $receiver,
        public array $parcels,
        public ?PackageAddress $sender = null,
        public ?array $duty = null,
        public ?array $payer = null,
        public ?string $userReferenceNumber = null,
        public ?array $filesUuids = null,
        public ?array $photos = null,
        public ?array $auction = null,
        public ?array $tires = null,
        public PackageType|string|null $type = null,
        public ?array $additionalServices = null,
    ) {
        if ($this->parcels === []) {
            throw new InvalidArgumentException('CreatePackageRequest requires at least one parcel.');
        }
    }

    /**
     * @param array<string, mixed> $data
     */
    public static function fromArray(array $data): self
    {
        if (!isset($data['service_id']) || !is_int($data['service_id'])) {
            throw new InvalidArgumentException("Missing or invalid required CreatePackageRequest field 'service_id'.");
        }
        foreach (['pickup', 'receiver'] as $required) {
            if (!isset($data[$required]) || !is_array($data[$required])) {
                throw new InvalidArgumentException(
                    "Missing or invalid required CreatePackageRequest field '{$required}'.",
                );
            }
        }
        if (!isset($data['parcels']) || !is_array($data['parcels']) || $data['parcels'] === []) {
            throw new InvalidArgumentException("Missing or invalid required CreatePackageRequest field 'parcels'.");
        }

        $serviceId = $data['service_id'];
        /** @var array<string, mixed> $pickup */
        $pickup = $data['pickup'];
        /** @var array<string, mixed> $receiver */
        $receiver = $data['receiver'];

        $parcels = [];
        foreach ($data['parcels'] as $item) {
            if (is_array($item)) {
                /** @var array<string, mixed> $item */
                $parcels[] = Parcel::fromArray($item);
            }
        }
        if ($parcels === []) {
            throw new InvalidArgumentException("Missing or invalid required CreatePackageRequest field 'parcels'.");
        }

        $type = null;
        if (isset($data['type']) && is_string($data['type'])) {
            $type = PackageType::tryFrom($data['type']) ?? $data['type'];
        }

        return new self(
            serviceId: $serviceId,
            pickup: PackageAddress::fromArray($pickup),
            receiver: PackageAddress::fromArray($receiver),
            parcels: $parcels,
            sender: isset($data['sender']) && is_array($data['sender'])
                ? PackageAddress::fromArray(self::asStringKeyedArray($data['sender']))
                : null,
            duty: self::arrayValue($data['duty'] ?? null),
            payer: self::arrayValue($data['payer'] ?? null),
            userReferenceNumber: isset($data['user_reference_number']) && is_string($data['user_reference_number'])
                ? $data['user_reference_number']
                : null,
            filesUuids: self::stringList($data['files_uuids'] ?? null),
            photos: self::stringList($data['photos'] ?? null),
            auction: self::arrayValue($data['auction'] ?? null),
            tires: self::arrayList($data['tires'] ?? null),
            type: $type,
            additionalServices: self::arrayValue($data['additional_services'] ?? null),
        );
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return array_filter([
            'pickup' => $this->pickup->toArray(),
            'receiver' => $this->receiver->toArray(),
            'sender' => $this->sender?->toArray(),
            'duty' => $this->duty,
            'payer' => $this->payer,
            'user_reference_number' => $this->userReferenceNumber,
            'service_id' => $this->serviceId,
            'files_uuids' => $this->filesUuids,
            'photos' => $this->photos,
            'auction' => $this->auction,
            'tires' => $this->tires,
            'type' => $this->type instanceof PackageType ? $this->type->value : $this->type,
            'parcels' => array_map(static fn (Parcel $parcel): array => $parcel->toArray(), $this->parcels),
            'additional_services' => $this->additionalServices,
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
     * @param array<int|string, mixed> $value
     * @return array<string, mixed>
     */
    private static function asStringKeyedArray(array $value): array
    {
        /** @var array<string, mixed> $value */
        return $value;
    }

    /**
     * @return array<string, mixed>|null
     */
    private static function arrayValue(mixed $value): ?array
    {
        if (!is_array($value)) {
            return null;
        }

        /** @var array<string, mixed> $value */
        return $value;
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
     * @return list<array<string, mixed>>|null
     */
    private static function arrayList(mixed $value): ?array
    {
        if (!is_array($value)) {
            return null;
        }

        $list = [];
        foreach ($value as $item) {
            if (is_array($item)) {
                /** @var array<string, mixed> $item */
                $list[] = $item;
            }
        }

        return $list === [] ? null : $list;
    }
}
