<?php

declare(strict_types=1);

namespace Kwarcek\FurgonetkaApi\Resource;

use JsonSerializable;
use Kwarcek\FurgonetkaApi\Http\ApiResponse;

final readonly class PrintingResource extends AbstractResource
{
    /**
     * @param array<string, mixed>|JsonSerializable $payload
     */
    public function printDocumentsUsingApplication(string $uuid, array|JsonSerializable $payload): ApiResponse
    {
        return $this->transport->request(
            method: 'PUT',
            path: '/packages/print-documents-using-application/' . $this->encodePath($uuid),
            body: $payload,
        );
    }

    public function getPrinters(): ApiResponse
    {
        return $this->transport->request('GET', '/account/printers', accept: 'application/json');
    }

    public function deletePrinters(): ApiResponse
    {
        return $this->transport->request(
            method: 'DELETE',
            path: '/account/printers',
            accept: 'text/plain; charset=utf-8',
        );
    }
}
