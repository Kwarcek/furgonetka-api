<?php

declare(strict_types=1);

namespace Kwarcek\FurgonetkaApi\Enum;

enum TrackingState: string
{
    case Waiting = 'waiting';
    case Ordered = 'ordered';
    case CollectProblem = 'collect-problem';
    case Collected = 'collected';
    case Transit = 'transit';
    case Delivery = 'delivery';
    case DeliveryProblem = 'delivery-problem';
    case Delivered = 'delivered';
    case UnexpectedSituation = 'unexpected-situation';
    case Canceled = 'canceled';
    case Returned = 'returned';
    case ReadyForTransport = 'ready-for-transport';
    case WaitingForReceiver = 'waiting-for-receiver';
}
