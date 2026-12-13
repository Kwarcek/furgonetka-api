<?php

declare(strict_types=1);

namespace Kwarcek\FurgonetkaApi\Enum;

enum RegulationsType: string
{
    case Settings = 'settings';
    case MobileRegister = 'mobileRegister';
}
