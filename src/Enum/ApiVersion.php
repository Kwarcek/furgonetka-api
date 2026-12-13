<?php

declare(strict_types=1);

namespace Kwarcek\FurgonetkaApi\Enum;

enum ApiVersion: string
{
    case V1 = 'application/vnd.furgonetka.v1+json';
    case V2 = 'application/vnd.furgonetka.v2+json';
}
