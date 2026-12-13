<?php

declare(strict_types=1);

namespace Kwarcek\FurgonetkaApi\UniversalIntegration\Dto;

use InvalidArgumentException;
use JsonSerializable;

final readonly class AddPaymentIn implements JsonSerializable
{
    public function __construct(
        public string $paymentStatus,
        public float $paidAmount,
    ) {
    }

    /**
     * @param array<string, mixed> $data
     */
    public static function fromArray(array $data): self
    {
        if (!isset($data['paymentStatus']) || !is_string($data['paymentStatus'])) {
            throw new InvalidArgumentException("Missing or invalid required AddPaymentIn field 'paymentStatus'.");
        }
        if (!isset($data['paidAmount']) || (!is_float($data['paidAmount']) && !is_int($data['paidAmount']))) {
            throw new InvalidArgumentException("Missing or invalid required AddPaymentIn field 'paidAmount'.");
        }

        return new self(
            paymentStatus: $data['paymentStatus'],
            paidAmount: (float) $data['paidAmount'],
        );
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'paymentStatus' => $this->paymentStatus,
            'paidAmount' => $this->paidAmount,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function jsonSerialize(): array
    {
        return $this->toArray();
    }
}
