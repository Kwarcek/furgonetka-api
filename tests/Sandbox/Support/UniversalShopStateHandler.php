<?php

declare(strict_types=1);

namespace Kwarcek\FurgonetkaApi\Tests\Sandbox\Support;

use Kwarcek\FurgonetkaApi\UniversalIntegration\Dto\AddOrderIn;
use Kwarcek\FurgonetkaApi\UniversalIntegration\Dto\AddPaymentIn;
use Kwarcek\FurgonetkaApi\UniversalIntegration\Dto\OrderOut;
use Kwarcek\FurgonetkaApi\UniversalIntegration\Dto\ShippingAddress;
use Kwarcek\FurgonetkaApi\UniversalIntegration\Dto\TrackingNumberIn;
use Kwarcek\FurgonetkaApi\UniversalIntegration\UniversalIntegrationHandlerInterface;
use Kwarcek\FurgonetkaApi\UniversalIntegration\UniversalIntegrationOrderNotFoundException;

final class UniversalShopStateHandler implements UniversalIntegrationHandlerInterface
{
    /** @var array<string, array<string, mixed>> */
    private array $orders = [];

    /** @var array<string, array<string, mixed>> */
    private array $payments = [];

    /** @var array<string, array<string, mixed>> */
    private array $tracking = [];

    public function __construct(
        private readonly string $stateFile,
    ) {
        $this->load();
    }

    /**
     * @return list<OrderOut>
     */
    public function getOrders(?string $datetime = null, ?int $limit = null): array
    {
        $orders = [];
        foreach ($this->orders as $data) {
            if ($datetime !== null && isset($data['datetimeOrder']) && is_string($data['datetimeOrder']) && $data['datetimeOrder'] < $datetime) {
                continue;
            }
            $orders[] = OrderOut::fromArray($data);
        }

        return $limit === null ? $orders : array_slice($orders, 0, $limit);
    }

    public function addOrder(AddOrderIn $order): OrderOut
    {
        $created = new OrderOut(
            sourceOrderId: $order->cartId ?? 'SANDBOX-' . bin2hex(random_bytes(4)),
            datetimeOrder: $order->datetimeOrder ?? date('Y-m-d\TH:i:s'),
            totalPrice: 100.0,
            totalPaid: 0.0,
            codAmount: $order->codAmount ?? 0.0,
            shippingAddress: $order->shippingAddress ?? new ShippingAddress(
                street: 'Polna 1',
                city: 'Warszawa',
                postcode: '00-001',
                countryCode: 'PL',
                phone: '500100200',
                email: 'jan@example.com',
            ),
            products: [],
            service: $order->service,
            point: $order->point,
            comment: $order->comment,
        );
        $this->orders[$created->sourceOrderId] = $created->toArray();
        $this->save();

        return $created;
    }

    public function addPayment(string $sourceOrderId, AddPaymentIn $payment): void
    {
        if (!isset($this->orders[$sourceOrderId])) {
            throw new UniversalIntegrationOrderNotFoundException($sourceOrderId);
        }
        $this->payments[$sourceOrderId] = $payment->toArray();
        $this->save();
    }

    public function addTrackingNumber(string $id, TrackingNumberIn $trackingNumber): void
    {
        if (!isset($this->orders[$id])) {
            throw new UniversalIntegrationOrderNotFoundException($id);
        }
        $this->tracking[$id] = $trackingNumber->toArray();
        $this->save();
    }

    private function load(): void
    {
        if (!is_file($this->stateFile)) {
            return;
        }
        $decoded = json_decode((string) file_get_contents($this->stateFile), true);
        if (!is_array($decoded)) {
            return;
        }
        $this->orders = $this->stringKeyedArrays($decoded['orders'] ?? null);
        $this->payments = $this->stringKeyedArrays($decoded['payments'] ?? null);
        $this->tracking = $this->stringKeyedArrays($decoded['tracking'] ?? null);
    }

    private function save(): void
    {
        file_put_contents($this->stateFile, json_encode([
            'orders' => $this->orders,
            'payments' => $this->payments,
            'tracking' => $this->tracking,
        ], JSON_THROW_ON_ERROR), LOCK_EX);
    }

    /**
     * @return array<string, array<string, mixed>>
     */
    private function stringKeyedArrays(mixed $value): array
    {
        if (!is_array($value)) {
            return [];
        }
        $result = [];
        foreach ($value as $key => $item) {
            if (is_string($key) && is_array($item)) {
                /** @var array<string, mixed> $item */
                $result[$key] = $item;
            }
        }

        return $result;
    }
}
