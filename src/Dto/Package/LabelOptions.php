<?php

declare(strict_types=1);

namespace Kwarcek\FurgonetkaApi\Dto\Package;

use JsonSerializable;
use Kwarcek\FurgonetkaApi\Enum\LabelFileFormat;
use Kwarcek\FurgonetkaApi\Enum\LabelPageFormat;

final readonly class LabelOptions implements JsonSerializable
{
    public function __construct(
        public LabelPageFormat|string|null $pageFormat = null,
        public LabelFileFormat|string|null $fileFormat = null,
    ) {
    }

    /**
     * @param array<string, mixed> $data
     */
    public static function fromArray(array $data): self
    {
        $pageFormat = null;
        if (isset($data['page_format']) && is_string($data['page_format'])) {
            $pageFormat = LabelPageFormat::tryFrom($data['page_format']) ?? $data['page_format'];
        }

        $fileFormat = null;
        if (isset($data['file_format']) && is_string($data['file_format'])) {
            $fileFormat = LabelFileFormat::tryFrom($data['file_format']) ?? $data['file_format'];
        }

        return new self(
            pageFormat: $pageFormat,
            fileFormat: $fileFormat,
        );
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return array_filter([
            'page_format' => $this->pageFormat instanceof LabelPageFormat
                ? $this->pageFormat->value
                : $this->pageFormat,
            'file_format' => $this->fileFormat instanceof LabelFileFormat
                ? $this->fileFormat->value
                : $this->fileFormat,
        ], static fn (mixed $value): bool => $value !== null);
    }

    /**
     * @return array<string, mixed>
     */
    public function jsonSerialize(): array
    {
        return $this->toArray();
    }
}
