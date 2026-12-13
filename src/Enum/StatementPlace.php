<?php

declare(strict_types=1);

namespace Kwarcek\FurgonetkaApi\Enum;

enum StatementPlace: string
{
    case Contact = 'contact';
    case ContactGielda = 'contact_gielda';
    case Dashboard = 'dashboard';
    case Messages = 'messages';
    case OrderSummary = 'order_summary';
}
