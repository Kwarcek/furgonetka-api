<?php

declare(strict_types=1);

namespace Kwarcek\FurgonetkaApi\UniversalIntegration\Dto;

use InvalidArgumentException;
use JsonSerializable;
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
            sourceDatetimeChange: self::optString($data, 'sourceDatetimeChange'),
            service: $service,
            serviceDescription: self::optString($data, 'serviceDescription'),
            status: self::optString($data, 'status'),
            shippingCost: self::optFloat($data, 'shippingCost'),
            shippingMethodId: self::optString($data, 'shippingMethodId'),
            shippingTaxRate: self::optFloat($data, 'shippingTaxRate'),
            totalWeight: self::optFloat($data, 'totalWeight'),
            point: self::optString($data, 'point'),
            comment: self::optString($data, 'comment'),
            invoiceAddress: $invoiceAddrArr !== null ? InvoiceAddress::fromArray($invoiceAddrArr) : null,
            paymentDatetime: self::optString($data, 'paymentDatetime'),
        );
    }

    /**
     * @param array<string, mixed> $data
     */
    private static function optString(array $data, string $key): ?string
    {
        return isset($data[$key]) && is_string($data[$key]) ? $data[$key] : null;
    }

    /**
     * @param array<string, mixed> $data
     */
    private static function optFloat(array $data, string $key): ?float
    {
        return isset($data[$key]) && (is_float($data[$key]) || is_int($data[$key]))
            ? (float) $data[$key]
            : null;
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
