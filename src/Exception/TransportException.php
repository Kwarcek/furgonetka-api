<?php

declare(strict_types=1);

namespace Kwarcek\FurgonetkaApi\Exception;

use Throwable;

final class TransportException extends FurgonetkaException
{
    public function __construct(string $message, ?Throwable $previous = null)
    {
        parent::__construct($message, 0, $previous);
    }
}
