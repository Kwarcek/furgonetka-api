<?php

declare(strict_types=1);

namespace Kwarcek\FurgonetkaApi\Http;

use Psr\Http\Message\ResponseInterface;

final readonly class RateLimitInfo
{
    public function __construct(
        public ?int $limit = null,
        public ?int $remaining = null,
        public ?int $retryAfter = null,
    ) {
    }

    public static function fromResponse(ResponseInterface $response): self
    {
        return new self(
            limit: self::intHeader($response, 'X-RateLimit-Limit'),
            remaining: self::intHeader($response, 'X-RateLimit-Remaining'),
            retryAfter: self::intHeader($response, 'X-RateLimit-Retry-After'),
        );
    }

    private static function intHeader(ResponseInterface $response, string $name): ?int
    {
        if (!$response->hasHeader($name)) {
            return null;
        }

        $raw = trim($response->getHeaderLine($name));
        if ($raw === '' || !ctype_digit($raw)) {
            return null;
        }

        return (int) $raw;
    }
}
