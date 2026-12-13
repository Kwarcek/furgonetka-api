<?php

declare(strict_types=1);

namespace Kwarcek\FurgonetkaApi\Resource;

use JsonSerializable;
use Kwarcek\FurgonetkaApi\Enum\ApiVersion;
use Kwarcek\FurgonetkaApi\Http\ApiResponse;

final readonly class PaymentsResource extends AbstractResource
{
    /**
     * @param array<string, mixed>|JsonSerializable $payload
     */
    public function createPayment(array|JsonSerializable $payload, ApiVersion $version = ApiVersion::V1): ApiResponse
    {
        return $this->transport->request(
            method: 'PUT',
            path: '/payments/create',
            body: $payload,
            accept: $version->value,
        );
    }

    public function getChannels(int|float|null $rechargeAmount = null): ApiResponse
    {
        return $this->transport->request('GET', '/payments/channels', query: [
            'recharge_amount' => $rechargeAmount,
        ]);
    }

    public function getPaymentStatus(int $paymentId): ApiResponse
    {
        return $this->transport->request('GET', '/payments/' . $this->encodePath($paymentId) . '/status');
    }

    public function getUnacceptedPaymentRegulations(?int $channel = null): ApiResponse
    {
        return $this->transport->request('GET', '/regulations/payments', query: [
            'channel' => $channel,
        ]);
    }
}
