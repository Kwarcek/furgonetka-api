<?php

declare(strict_types=1);

namespace Kwarcek\FurgonetkaApi\Enum;

enum BalanceEffect: string
{
    case Plus = 'plus';
    case Minus = 'minus';
}
