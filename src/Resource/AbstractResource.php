<?php

declare(strict_types=1);

namespace Kwarcek\FurgonetkaApi\Resource;

use Kwarcek\FurgonetkaApi\Http\HttpTransport;

abstract readonly class AbstractResource
{
    public function __construct(
        protected HttpTransport $transport,
    ) {
    }

    protected function encodePath(int|string $segment): string
    {
        return rawurlencode((string) $segment);
    }
}
