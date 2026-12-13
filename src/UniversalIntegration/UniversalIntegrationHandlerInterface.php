<?php

declare(strict_types=1);

namespace Kwarcek\FurgonetkaApi\UniversalIntegration;

use Kwarcek\FurgonetkaApi\UniversalIntegration\Dto\AddOrderIn;
use Kwarcek\FurgonetkaApi\UniversalIntegration\Dto\AddPaymentIn;
use Kwarcek\FurgonetkaApi\UniversalIntegration\Dto\OrderOut;
use Kwarcek\FurgonetkaApi\UniversalIntegration\Dto\TrackingNumberIn;

interface UniversalIntegrationHandlerInterface
{
    /**
     * @return list<OrderOut>
     */
    public function getOrders(?string $datetime = null, ?int $limit = null): array;


    public function addOrder(AddOrderIn $order): OrderOut;

    /**
     * @throws UniversalIntegrationOrderNotFoundException When order does not exist (maps to HTTP 404).
     */
    public function addPayment(string $sourceOrderId, AddPaymentIn $payment): void;

    /**
     * @throws UniversalIntegrationOrderNotFoundException When order does not exist (maps to HTTP 404).
     */
    public function addTrackingNumber(string $id, TrackingNumberIn $trackingNumber): void;
}
