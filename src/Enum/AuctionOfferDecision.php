<?php

declare(strict_types=1);

namespace Kwarcek\FurgonetkaApi\Enum;

enum AuctionOfferDecision: string
{
    case Accept = 'accept';
    case Reject = 'reject';
}
