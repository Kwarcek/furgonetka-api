<?php

declare(strict_types=1);

namespace Kwarcek\FurgonetkaApi\Enum;

enum CommandStatus: string
{
    case Queueing = 'queueing';
    case Running = 'running';
    case Successful = 'successful';
    case PartialSuccess = 'partial_success';
    case Error = 'error';
}
