<?php

declare(strict_types=1);

namespace Kwarcek\FurgonetkaApi\Enum;

enum UniversalCourierService: string
{
    case Dpd = 'dpd';
    case Ups = 'ups';
    case Gls = 'gls';
    case Fedex = 'fedex';
    case Inpost = 'inpost';
    case InpostKurier = 'inpostkurier';
    case Orlen = 'orlen';
    case Poczta = 'poczta';
    case Dhl = 'dhl';
    case DhlInternational = 'dhlinternational';
}
