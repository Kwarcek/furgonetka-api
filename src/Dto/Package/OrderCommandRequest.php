<?php

declare(strict_types=1);

namespace Kwarcek\FurgonetkaApi\Dto\Package;

use InvalidArgumentException;
use JsonSerializable;
use Kwarcek\FurgonetkaApi\Dto\Internal\PayloadCast;

final readonly class OrderCommandRequest implements JsonSerializable
{
    /**
     * @param list<PackageReference> $packages
     */
    public function __construct(
        public array $packages,
        public ?LabelOptions $label = null,
        public ?bool $onlyOrderPickup = null,
        public ?bool $skipEmailSend = null,
    ) {
        if ($this->packages === []) {
            throw new InvalidArgumentException('OrderCommandRequest requires at least one package.');
        }
    }

    /**
     * @param array<string, mixed> $data
     */
    public static function fromArray(array $data): self
    {
        if (!isset($data['packages']) || !is_array($data['packages']) || $data['packages'] === []) {
            throw new InvalidArgumentException("Missing or invalid required OrderCommandRequest field 'packages'.");
        }

        $packages = [];
        foreach ($data['packages'] as $item) {
            if (is_int($item) || is_string($item)) {
                $packages[] = new PackageReference(id: $item);
            } elseif (is_array($item)) {
                /** @var array<string, mixed> $item */
                $packages[] = PackageReference::fromArray($item);
            }
        }
        if ($packages === []) {
            throw new InvalidArgumentException("Missing or invalid required OrderCommandRequest field 'packages'.");
        }

        return new self(
            packages: $packages,
            label: isset($data['label']) && is_array($data['label'])
                ? LabelOptions::fromArray(PayloadCast::asStringKeyedArray($data['label']))
                : null,
            onlyOrderPickup: PayloadCast::boolOrNull($data['only_order_pickup'] ?? null),
            skipEmailSend: PayloadCast::boolOrNull($data['skip_email_send'] ?? null),
        );
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return array_filter([
            'packages' => array_map(
                static fn (PackageReference $package): array => $package->toArray(),
                $this->packages,
            ),
            'label' => $this->label?->toArray(),
            'only_order_pickup' => $this->onlyOrderPickup,
            'skip_email_send' => $this->skipEmailSend,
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
