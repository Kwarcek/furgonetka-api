<?php

declare(strict_types=1);

namespace Kwarcek\FurgonetkaApi\Dto\Package;

use InvalidArgumentException;
use JsonSerializable;
use Kwarcek\FurgonetkaApi\Dto\Internal\PayloadCast;
use Kwarcek\FurgonetkaApi\Enum\PackageType;

final readonly class UpdatePackageRequest implements JsonSerializable
{
    /**
     * @param list<Parcel>|null $parcels
     * @param array<string, mixed>|null $duty
     * @param array<string, mixed>|null $payer
     * @param list<string>|null $filesUuids
     * @param list<string>|null $photos
     * @param list<array<string, mixed>>|null $tires
     * @param array<string, mixed>|null $auction
     * @param array<string, mixed>|null $additionalServices
     */
    public function __construct(
        public ?int $serviceId = null,
        public ?PackageAddress $pickup = null,
        public ?PackageAddress $receiver = null,
        public ?array $parcels = null,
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
            throw new InvalidArgumentException('UpdatePackageRequest parcels must not be empty when provided.');
        }
    }

    /**
     * @param array<string, mixed> $data
     */
    public static function fromArray(array $data, bool $requireAddressFields = true): self
    {
        $parcels = null;
        if (isset($data['parcels']) && is_array($data['parcels'])) {
            $parcels = [];
            foreach ($data['parcels'] as $item) {
                if (is_array($item)) {
                    /** @var array<string, mixed> $item */
                    $parcels[] = Parcel::fromArray($item);
                }
            }
            if ($parcels === []) {
                $parcels = null;
            }
        }

        $type = null;
        if (isset($data['type']) && is_string($data['type'])) {
            $type = PackageType::tryFrom($data['type']) ?? $data['type'];
        }

        return new self(
            serviceId: PayloadCast::intOrNull($data['service_id'] ?? null),
            pickup: isset($data['pickup']) && is_array($data['pickup'])
                ? PackageAddress::fromArray(PayloadCast::asStringKeyedArray($data['pickup']), $requireAddressFields)
                : null,
            receiver: isset($data['receiver']) && is_array($data['receiver'])
                ? PackageAddress::fromArray(PayloadCast::asStringKeyedArray($data['receiver']), $requireAddressFields)
                : null,
            parcels: $parcels,
            sender: isset($data['sender']) && is_array($data['sender'])
                ? PackageAddress::fromArray(PayloadCast::asStringKeyedArray($data['sender']), $requireAddressFields)
                : null,
            duty: PayloadCast::arrayOrNull($data['duty'] ?? null),
            payer: PayloadCast::arrayOrNull($data['payer'] ?? null),
            userReferenceNumber: PayloadCast::stringOrNull($data['user_reference_number'] ?? null),
            filesUuids: PayloadCast::stringList($data['files_uuids'] ?? null),
            photos: PayloadCast::stringList($data['photos'] ?? null),
            auction: PayloadCast::arrayOrNull($data['auction'] ?? null),
            tires: PayloadCast::arrayList($data['tires'] ?? null),
            type: $type,
            additionalServices: PayloadCast::arrayOrNull($data['additional_services'] ?? null),
        );
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return array_filter([
            'pickup' => $this->pickup?->toArray(),
            'receiver' => $this->receiver?->toArray(),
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
            'parcels' => $this->parcels !== null
                ? array_map(static fn (Parcel $parcel): array => $parcel->toArray(), $this->parcels)
                : null,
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
}
