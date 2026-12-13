<?php

declare(strict_types=1);

namespace Kwarcek\FurgonetkaApi\Auth;

use Closure;

final readonly class CallbackTokenProvider implements TokenProviderInterface
{
    /** @var Closure(): ?string */
    private Closure $resolver;

    /**
     * @param callable(): ?string $resolver
     */
    public function __construct(callable $resolver)
    {
        $this->resolver = $resolver(...);
    }

    public function getAccessToken(): ?string
    {
        return ($this->resolver)();
    }
}
