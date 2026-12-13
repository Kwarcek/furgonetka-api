<?php

declare(strict_types=1);

namespace Kwarcek\FurgonetkaApi\Enum;

enum PackageListType: string
{
    case Sent = 'sent';
    case Ordered = 'ordered';
    case Waiting = 'waiting';
    case All = 'all';
    case Storage = 'storage';
    case Tracking = 'tracking';
    case Auction = 'auction';
}
