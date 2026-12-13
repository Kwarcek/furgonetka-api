<?php

declare(strict_types=1);

namespace Kwarcek\FurgonetkaApi\Auth;

use SensitiveParameter;

final readonly class StaticTokenProvider implements TokenProviderInterface
{
    public function __construct(
        #[SensitiveParameter]
        private string $accessToken,
    ) {
    }

    public function getAccessToken(): string
    {
        return $this->accessToken;
    }
}
