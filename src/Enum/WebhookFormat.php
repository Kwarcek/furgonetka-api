<?php

declare(strict_types=1);

namespace Kwarcek\FurgonetkaApi\Enum;

enum WebhookFormat: string
{
    case Json = 'json';
    case Xml = 'xml';
}
