<?php

declare(strict_types=1);

namespace Kwarcek\FurgonetkaApi\Resource;

use Kwarcek\FurgonetkaApi\Http\ApiResponse;

final readonly class QueueResource extends AbstractResource
{
    public function cancelGenericCommand(string $uuid): ApiResponse
    {
        return $this->transport->request('DELETE', '/generic-command/' . $this->encodePath($uuid));
    }
}
