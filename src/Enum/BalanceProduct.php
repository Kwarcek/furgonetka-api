<?php

declare(strict_types=1);

namespace Kwarcek\FurgonetkaApi\Enum;

enum BalanceProduct: string
{
    case CourierServices = 'courier_services';
    case HaulerCommission = 'hauler_commission';
    case PointStarterPack = 'point_starter_pack';
    case CourierServicesNonEu = 'courier_services_non_eu';
}
