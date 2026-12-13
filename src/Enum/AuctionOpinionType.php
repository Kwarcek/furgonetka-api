<?php

declare(strict_types=1);

namespace Kwarcek\FurgonetkaApi\Enum;

enum AuctionOpinionType: string
{
    case Order = 'order';
    case Transport = 'transport';
}
