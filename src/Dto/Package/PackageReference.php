<?php

declare(strict_types=1);

namespace Kwarcek\FurgonetkaApi\Dto\Package;

use InvalidArgumentException;
use JsonSerializable;

final readonly class PackageReference implements JsonSerializable
{
    public function __construct(
        public int|string $id,
    ) {
    }

    /**
     * @param array<string, mixed> $data
     */
    public static function fromArray(array $data): self
    {
        if (!isset($data['id']) || (!is_int($data['id']) && !is_string($data['id']))) {
            throw new InvalidArgumentException("Missing or invalid required PackageReference field 'id'.");
        }

        $id = $data['id'];

        return new self(id: $id);
    }

    /**
     * @return array{id: int|string}
     */
    public function toArray(): array
    {
        return ['id' => $this->id];
    }

    /**
     * @return array{id: int|string}
     */
    public function jsonSerialize(): array
    {
        return $this->toArray();
    }
}
