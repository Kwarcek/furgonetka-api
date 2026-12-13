<?php

declare(strict_types=1);

namespace Kwarcek\FurgonetkaApi\Resource;

use Kwarcek\FurgonetkaApi\Http\ApiResponse;
use Kwarcek\FurgonetkaApi\Http\MultipartFile;

final readonly class FilesResource extends AbstractResource
{
    /**
     * @param list<string> $uuids
     */
    public function getFileCommands(array $uuids): ApiResponse
    {
        return $this->transport->request('GET', '/file-command', query: [
            'uuid[]' => $uuids,
        ]);
    }

    public function uploadFile(string $uuid, MultipartFile $file, ?string $type = null): ApiResponse
    {
        return $this->transport->multipart(
            method: 'POST',
            path: '/file-command/' . $this->encodePath($uuid),
            fields: ['type' => $type],
            files: ['file' => $file],
        );
    }
}
