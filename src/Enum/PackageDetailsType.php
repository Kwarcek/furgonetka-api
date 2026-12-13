<?php

declare(strict_types=1);

namespace Kwarcek\FurgonetkaApi\Enum;

enum PackageDetailsType: string
{
    case Sent = 'sent';
    case Waiting = 'waiting';
    case Tracking = 'tracking';
    case Storage = 'storage';
}
