<?php

declare(strict_types=1);

namespace Kwarcek\FurgonetkaApi\Http;

enum AuthMode
{
    case Bearer;
    case ApplicationToken;
    case None;
}
