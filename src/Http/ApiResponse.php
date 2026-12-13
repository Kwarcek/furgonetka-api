<?php

declare(strict_types=1);

namespace Kwarcek\FurgonetkaApi\Http;

final readonly class ApiResponse
{
    /**
     * @param array<string, list<string>> $headers
     */
    public function __construct(
        public int $statusCode,
        public array $headers,
        public string $rawBody,
        public mixed $data,
        public RateLimitInfo $rateLimit,
    ) {
    }

    public function isNoContent(): bool
    {
        return $this->statusCode === 204 || $this->rawBody === '';
    }

    public function header(string $name): ?string
    {
        $needle = strtolower($name);
        foreach ($this->headers as $key => $values) {
            if (strtolower($key) === $needle && $values !== []) {
                return implode(', ', $values);
            }
        }

        return null;
    }

    /**
     * @return array<mixed>
     */
    public function toArray(): array
    {
        if (is_array($this->data)) {
            return $this->data;
        }

        return [];
    }
}
