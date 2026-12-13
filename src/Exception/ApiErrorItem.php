<?php

declare(strict_types=1);

namespace Kwarcek\FurgonetkaApi\Exception;

final readonly class ApiErrorItem
{
    public function __construct(
        public ?string $path = null,
        public ?string $message = null,
        public ?string $details = null,
        public ?string $code = null,
    ) {
    }

    /**
     * @param array<string, mixed> $data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            path: isset($data['path']) && is_string($data['path']) ? $data['path'] : null,
            message: isset($data['message']) && is_string($data['message']) ? $data['message'] : null,
            details: isset($data['details']) && is_string($data['details']) ? $data['details'] : null,
            code: isset($data['code']) && is_string($data['code']) ? $data['code'] : null,
        );
    }
}
