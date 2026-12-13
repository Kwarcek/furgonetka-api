<?php

declare(strict_types=1);

namespace Kwarcek\FurgonetkaApi\Enum;

enum AuctionCompanyRate: string
{
    case Neutral = 'neutral';
    case Positive = 'positive';
    case Negative = 'negative';
}
