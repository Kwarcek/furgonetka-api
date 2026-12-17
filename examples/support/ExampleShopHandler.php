<?php

declare(strict_types=1);

namespace FurgonetkaExamples\Support;

use Kwarcek\FurgonetkaApi\Enum\UniversalCourierService;
use Kwarcek\FurgonetkaApi\UniversalIntegration\Dto\AddOrderIn;
use Kwarcek\FurgonetkaApi\UniversalIntegration\Dto\AddPaymentIn;
use Kwarcek\FurgonetkaApi\UniversalIntegration\Dto\OrderOut;
use Kwarcek\FurgonetkaApi\UniversalIntegration\Dto\ShippingAddress;
use Kwarcek\FurgonetkaApi\UniversalIntegration\Dto\TrackingNumberIn;
use Kwarcek\FurgonetkaApi\UniversalIntegration\UniversalIntegrationHandlerInterface;
use Kwarcek\FurgonetkaApi\UniversalIntegration\UniversalIntegrationOrderNotFoundException;

final class ExampleShopHandler implements UniversalIntegrationHandlerInterface
{
    /** @var array<string, OrderOut> */
    private array $orders = [];

    /** @var array<string, string> */
    private array $trackingNumbers = [];

    public function getOrders(?string $datetime = null, ?int $limit = null): array
    {
        $orders = array_values($this->orders);

        return $limit === null ? $orders : array_slice($orders, 0, $limit);
    }

    public function addOrder(AddOrderIn $order): OrderOut
    {
        $shipping = $order->shippingAddress ?? new ShippingAddress(
            street: 'Polna 1',
            city: 'Warszawa',
            postcode: '00-001',
            countryCode: 'PL',
            phone: '500100200',
            email: 'klient@example.com',
        );

        $created = new OrderOut(
            sourceOrderId: $order->cartId ?? 'EXAMPLE-1',
            datetimeOrder: $order->datetimeOrder ?? date('Y-m-d\TH:i:s'),
            totalPrice: 100.0,
            totalPaid: 0.0,
            codAmount: $order->codAmount ?? 0.0,
            shippingAddress: $shipping,
            products: [],
            service: $order->service ?? UniversalCourierService::Dpd,
            status: 'paid',
        );
        $this->orders[$created->sourceOrderId] = $created;

        return $created;
    }

    public function addPayment(string $sourceOrderId, AddPaymentIn $payment): void
    {
        if (!isset($this->orders[$sourceOrderId])) {
            throw new UniversalIntegrationOrderNotFoundException($sourceOrderId);
        }
        \exampleSay('Payment recorded for ' . $sourceOrderId . ': ' . $payment->paymentStatus);
    }

    public function addTrackingNumber(string $id, TrackingNumberIn $trackingNumber): void
    {
        if (!isset($this->orders[$id])) {
            throw new UniversalIntegrationOrderNotFoundException($id);
        }
        $this->trackingNumbers[$id] = $trackingNumber->tracking->number;
        \exampleSay(
            'Tracking number for '
            . $id
            . ': '
            . $this->trackingNumbers[$id]
            . ' (total tracked: '
            . count($this->trackingNumbers)
            . ')',
        );
    }
}
