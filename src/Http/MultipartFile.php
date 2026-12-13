<?php

declare(strict_types=1);

namespace Kwarcek\FurgonetkaApi\Http;

final readonly class MultipartFile
{
    public function __construct(
        public string $filename,
        public string $contents,
        public string $contentType = 'application/octet-stream',
    ) {
    }
}
