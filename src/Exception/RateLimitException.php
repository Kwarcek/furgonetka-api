<?php

declare(strict_types=1);

namespace Kwarcek\FurgonetkaApi\Exception;

final class RateLimitException extends ApiException
{
    public function retryAfter(): ?int
    {
        return $this->rateLimit->retryAfter;
    }
}
