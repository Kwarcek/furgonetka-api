<?php

declare(strict_types=1);

namespace Kwarcek\FurgonetkaApi\Exception;

use Kwarcek\FurgonetkaApi\Http\RateLimitInfo;
use Throwable;

class ApiException extends FurgonetkaException
{
    /**
     * @param list<ApiErrorItem> $errors
     */
    public function __construct(
        string $message,
        public readonly int $statusCode,
        public readonly string $rawBody = '',
        public readonly RateLimitInfo $rateLimit = new RateLimitInfo(),
        public readonly array $errors = [],
        public readonly ?string $errorCode = null,
        public readonly ?string $details = null,
        ?Throwable $previous = null,
    ) {
        parent::__construct($message, $statusCode, $previous);
    }
}
