<?php

declare(strict_types=1);

namespace Kwarcek\FurgonetkaApi\Exception;

use Throwable;

final class TwoFactorRequiredException extends OAuthException
{
    public function __construct(
        string $message,
        int $statusCode,
        public readonly string $uuid,
        ?string $errorDescription = null,
        string $rawBody = '',
        ?Throwable $previous = null,
    ) {
        parent::__construct(
            message: $message,
            statusCode: $statusCode,
            oauthError: '2fa_required',
            errorDescription: $errorDescription,
            hint: $uuid,
            rawBody: $rawBody,
            previous: $previous,
        );
    }
}
