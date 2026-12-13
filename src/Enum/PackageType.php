<?php

declare(strict_types=1);

namespace Kwarcek\FurgonetkaApi\Enum;

enum PackageType: string
{
    case Package = 'package';
    case Dox = 'dox';
    case Pallet = 'pallet';
    case Letterprint = 'letterprint';
    case Furniture = 'furniture';
    case Vehicles = 'vehicles';
    case Machines = 'machines';
    case Other = 'other';
}
