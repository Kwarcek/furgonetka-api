<?php

declare(strict_types=1);

namespace Kwarcek\FurgonetkaApi\UniversalIntegration\Dto;

use JsonSerializable;
use Kwarcek\FurgonetkaApi\Enum\UniversalCourierService;

final readonly class AddOrderIn implements JsonSerializable
{
    /**
     * @param list<CheckoutProduct>|null $products
     */
    public function __construct(
        public ?string $cartId = null,
        public ?string $datetimeOrder = null,
        public UniversalCourierService|string|null $service = null,
        public ?string $point = null,
        public ?float $codAmount = null,
        public ?string $comment = null,
        public ?Payment $payment = null,
        public ?Shipping $shipping = null,
        public ?ShippingAddress $shippingAddress = null,
        public ?InvoiceAddress $invoiceAddress = null,
        public ?array $products = null,
    ) {
    }

    /**
     * @param array<string, mixed> $data
     */
    public static function fromArray(array $data): self
    {
        $products = null;
        if (isset($data['products']) && is_array($data['products'])) {
            $products = [];
            foreach ($data['products'] as $item) {
                if (is_array($item)) {
                    /** @var array<string, mixed> $item */
                    $products[] = CheckoutProduct::fromArray($item);
                }
            }
        }

        $service = null;
        if (isset($data['service']) && is_string($data['service'])) {
            $service = UniversalCourierService::tryFrom($data['service']) ?? $data['service'];
        }

        /** @var array<string, mixed>|null $paymentArr */
        $paymentArr = isset($data['payment']) && is_array($data['payment']) ? $data['payment'] : null;
        /** @var array<string, mixed>|null $shippingArr */
        $shippingArr = isset($data['shipping']) && is_array($data['shipping']) ? $data['shipping'] : null;
        /** @var array<string, mixed>|null $shippingAddrArr */
        $shippingAddrArr = isset($data['shippingAddress']) && is_array($data['shippingAddress'])
            ? $data['shippingAddress']
            : null;
        /** @var array<string, mixed>|null $invoiceAddrArr */
        $invoiceAddrArr = isset($data['invoiceAddress']) && is_array($data['invoiceAddress'])
            ? $data['invoiceAddress']
            : null;

        $datetimeOrder = isset($data['datetimeOrder']) && is_string($data['datetimeOrder'])
            ? $data['datetimeOrder']
            : null;
        $codAmount = isset($data['codAmount']) && (is_float($data['codAmount']) || is_int($data['codAmount']))
            ? (float) $data['codAmount']
            : null;

        return new self(
            cartId: isset($data['cartId']) && is_string($data['cartId']) ? $data['cartId'] : null,
            datetimeOrder: $datetimeOrder,
            service: $service,
            point: isset($data['point']) && is_string($data['point']) ? $data['point'] : null,
            codAmount: $codAmount,
            comment: isset($data['comment']) && is_string($data['comment']) ? $data['comment'] : null,
            payment: $paymentArr !== null ? Payment::fromArray($paymentArr) : null,
            shipping: $shippingArr !== null ? Shipping::fromArray($shippingArr) : null,
            shippingAddress: $shippingAddrArr !== null ? ShippingAddress::fromArray($shippingAddrArr) : null,
            invoiceAddress: $invoiceAddrArr !== null ? InvoiceAddress::fromArray($invoiceAddrArr) : null,
            products: $products,
        );
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        $serviceValue = $this->service instanceof UniversalCourierService ? $this->service->value : $this->service;

        return array_filter([
            'cartId' => $this->cartId,
            'datetimeOrder' => $this->datetimeOrder,
            'service' => $serviceValue,
            'point' => $this->point,
            'codAmount' => $this->codAmount,
            'comment' => $this->comment,
            'payment' => $this->payment?->toArray(),
            'shipping' => $this->shipping?->toArray(),
            'shippingAddress' => $this->shippingAddress?->toArray(),
            'invoiceAddress' => $this->invoiceAddress?->toArray(),
            'products' => $this->products !== null
                ? array_map(static fn (CheckoutProduct $p): array => $p->toArray(), $this->products)
                : null,
        ], static fn (mixed $v): bool => $v !== null);
    }

    /**
     * @return array<string, mixed>
     */
    public function jsonSerialize(): array
    {
        return $this->toArray();
    }
}
