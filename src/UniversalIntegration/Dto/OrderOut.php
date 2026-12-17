<?php

declare(strict_types=1);

namespace Kwarcek\FurgonetkaApi\UniversalIntegration\Dto;

use InvalidArgumentException;
use JsonSerializable;
use Kwarcek\FurgonetkaApi\Dto\Internal\PayloadCast;
use Kwarcek\FurgonetkaApi\Enum\UniversalCourierService;

final readonly class OrderOut implements JsonSerializable
{
    /**
     * @param list<Product> $products
     */
    public function __construct(
        public string $sourceOrderId,
        public string $datetimeOrder,
        public float $totalPrice,
        public float $totalPaid,
        public float $codAmount,
        public ShippingAddress $shippingAddress,
        public array $products,
        public ?int $sourceClientId = null,
        public ?string $sourceDatetimeChange = null,
        public UniversalCourierService|string|null $service = null,
        public ?string $serviceDescription = null,
        public ?string $status = null,
        public ?float $shippingCost = null,
        public ?string $shippingMethodId = null,
        public ?float $shippingTaxRate = null,
        public ?float $totalWeight = null,
        public ?string $point = null,
        public ?string $comment = null,
        public ?InvoiceAddress $invoiceAddress = null,
        public ?string $paymentDatetime = null,
    ) {
    }

    /**
     * @param array<string, mixed> $data
     */
    public static function fromArray(array $data): self
    {
        if (!isset($data['sourceOrderId']) || !is_string($data['sourceOrderId'])) {
            throw new InvalidArgumentException("Missing or invalid required OrderOut field 'sourceOrderId'.");
        }
        if (!isset($data['datetimeOrder']) || !is_string($data['datetimeOrder'])) {
            throw new InvalidArgumentException("Missing or invalid required OrderOut field 'datetimeOrder'.");
        }
        foreach (['totalPrice', 'totalPaid', 'codAmount'] as $numField) {
            if (!isset($data[$numField]) || (!is_float($data[$numField]) && !is_int($data[$numField]))) {
                throw new InvalidArgumentException("Missing or invalid required OrderOut field '{$numField}'.");
            }
        }
        if (!isset($data['shippingAddress']) || !is_array($data['shippingAddress'])) {
            throw new InvalidArgumentException("Missing or invalid required OrderOut field 'shippingAddress'.");
        }
        if (!isset($data['products']) || !is_array($data['products'])) {
            throw new InvalidArgumentException("Missing or invalid required OrderOut field 'products'.");
        }

        /** @var array<string, mixed> $shippingAddrArr */
        $shippingAddrArr = $data['shippingAddress'];
        $products = [];
        foreach ($data['products'] as $productItem) {
            if (is_array($productItem)) {
                /** @var array<string, mixed> $productItem */
                $products[] = Product::fromArray($productItem);
            }
        }

        $service = null;
        if (isset($data['service']) && is_string($data['service'])) {
            $service = UniversalCourierService::tryFrom($data['service']) ?? $data['service'];
        }

        /** @var array<string, mixed>|null $invoiceAddrArr */
        $invoiceAddrArr = isset($data['invoiceAddress']) && is_array($data['invoiceAddress'])
            ? $data['invoiceAddress']
            : null;

        /** @var float|int $totalPrice */
        $totalPrice = $data['totalPrice'];
        /** @var float|int $totalPaid */
        $totalPaid = $data['totalPaid'];
        /** @var float|int $codAmount */
        $codAmount = $data['codAmount'];

        return new self(
            sourceOrderId: $data['sourceOrderId'],
            datetimeOrder: $data['datetimeOrder'],
            totalPrice: (float) $totalPrice,
            totalPaid: (float) $totalPaid,
            codAmount: (float) $codAmount,
            shippingAddress: ShippingAddress::fromArray($shippingAddrArr),
            products: $products,
            sourceClientId: isset($data['sourceClientId']) && is_int($data['sourceClientId'])
                ? $data['sourceClientId']
                : null,
            sourceDatetimeChange: PayloadCast::stringOrNull($data['sourceDatetimeChange'] ?? null),
            service: $service,
            serviceDescription: PayloadCast::stringOrNull($data['serviceDescription'] ?? null),
            status: PayloadCast::stringOrNull($data['status'] ?? null),
            shippingCost: PayloadCast::floatOrNull($data['shippingCost'] ?? null),
            shippingMethodId: PayloadCast::stringOrNull($data['shippingMethodId'] ?? null),
            shippingTaxRate: PayloadCast::floatOrNull($data['shippingTaxRate'] ?? null),
            totalWeight: PayloadCast::floatOrNull($data['totalWeight'] ?? null),
            point: PayloadCast::stringOrNull($data['point'] ?? null),
            comment: PayloadCast::stringOrNull($data['comment'] ?? null),
            invoiceAddress: $invoiceAddrArr !== null ? InvoiceAddress::fromArray($invoiceAddrArr) : null,
            paymentDatetime: PayloadCast::stringOrNull($data['paymentDatetime'] ?? null),
        );
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        $serviceValue = $this->service instanceof UniversalCourierService ? $this->service->value : $this->service;

        return [
            'sourceOrderId' => $this->sourceOrderId,
            'sourceClientId' => $this->sourceClientId,
            'datetimeOrder' => $this->datetimeOrder,
            'sourceDatetimeChange' => $this->sourceDatetimeChange,
            'service' => $serviceValue,
            'serviceDescription' => $this->serviceDescription,
            'status' => $this->status,
            'totalPrice' => $this->totalPrice,
            'shippingCost' => $this->shippingCost,
            'shippingMethodId' => $this->shippingMethodId,
            'shippingTaxRate' => $this->shippingTaxRate,
            'totalPaid' => $this->totalPaid,
            'codAmount' => $this->codAmount,
            'totalWeight' => $this->totalWeight,
            'point' => $this->point,
            'comment' => $this->comment,
            'shippingAddress' => $this->shippingAddress->toArray(),
            'invoiceAddress' => $this->invoiceAddress?->toArray(),
            'products' => array_map(static fn (Product $p): array => $p->toArray(), $this->products),
            'paymentDatetime' => $this->paymentDatetime,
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
