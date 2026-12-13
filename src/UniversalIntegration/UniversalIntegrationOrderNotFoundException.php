<?php

declare(strict_types=1);

namespace Kwarcek\FurgonetkaApi\UniversalIntegration;

use Kwarcek\FurgonetkaApi\Exception\FurgonetkaException;

final class UniversalIntegrationOrderNotFoundException extends FurgonetkaException
{
    public function __construct(string $orderId)
    {
        parent::__construct("Order '{$orderId}' was not found.", 404);
    }
}
