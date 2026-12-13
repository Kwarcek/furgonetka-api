<?php

declare(strict_types=1);

namespace Kwarcek\FurgonetkaApi\Exception;

use Throwable;

class OAuthException extends FurgonetkaException
{
    public function __construct(
        string $message,
        public readonly int $statusCode,
        public readonly ?string $oauthError = null,
        public readonly ?string $errorDescription = null,
        public readonly ?string $hint = null,
        public readonly string $rawBody = '',
        ?Throwable $previous = null,
    ) {
        parent::__construct($message, $statusCode, $previous);
    }
}
