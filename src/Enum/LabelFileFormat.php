<?php

declare(strict_types=1);

namespace Kwarcek\FurgonetkaApi\Enum;

enum LabelFileFormat: string
{
    case Pdf = 'pdf';
    case Zpl = 'zpl';
    case Epl = 'epl';
}
