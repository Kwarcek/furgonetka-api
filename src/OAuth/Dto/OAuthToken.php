<?php

declare(strict_types=1);

namespace Kwarcek\FurgonetkaApi\OAuth\Dto;

use DateTimeImmutable;
use SensitiveParameter;

final readonly class OAuthToken
{
    public function __construct(
        public string $tokenType,
        public int $expiresIn,
        #[SensitiveParameter]
        public string $accessToken,
        #[SensitiveParameter]
        public ?string $refreshToken = null,
        public DateTimeImmutable $issuedAt = new DateTimeImmutable(),
    ) {
    }

    public function expiresAt(): DateTimeImmutable
    {
        return $this->issuedAt->modify('+' . $this->expiresIn . ' seconds');
    }

    public function isExpired(int $leewaySeconds = 0, ?DateTimeImmutable $now = null): bool
    {
        $reference = $now ?? new DateTimeImmutable();

        return $reference->getTimestamp() + $leewaySeconds >= $this->expiresAt()->getTimestamp();
    }
}
