<?php

declare(strict_types=1);

namespace Kwarcek\FurgonetkaApi\UniversalIntegration;

use Kwarcek\FurgonetkaApi\Exception\ApiException;
use Kwarcek\FurgonetkaApi\Exception\AuthenticationException;
use Kwarcek\FurgonetkaApi\Exception\GoneException;
use Kwarcek\FurgonetkaApi\Exception\NotFoundException;
use Kwarcek\FurgonetkaApi\Exception\RateLimitException;
use Kwarcek\FurgonetkaApi\Exception\TransportException;
use Kwarcek\FurgonetkaApi\Exception\ValidationException;
use Kwarcek\FurgonetkaApi\Http\QueryString;
use Kwarcek\FurgonetkaApi\Http\RateLimitInfo;
use Kwarcek\FurgonetkaApi\UniversalIntegration\Dto\AddOrderIn;
use Kwarcek\FurgonetkaApi\UniversalIntegration\Dto\AddPaymentIn;
use Kwarcek\FurgonetkaApi\UniversalIntegration\Dto\OrderOut;
use Kwarcek\FurgonetkaApi\UniversalIntegration\Dto\TrackingNumberIn;
use Psr\Http\Client\ClientExceptionInterface;
use Psr\Http\Client\ClientInterface;
use Psr\Http\Message\RequestFactoryInterface;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\StreamFactoryInterface;
use SensitiveParameter;

final readonly class UniversalIntegrationClient
{
    private string $baseUri;

    public function __construct(
        string $baseUri,
        #[SensitiveParameter]
        private string $authorizationToken,
        private ClientInterface $httpClient,
        private RequestFactoryInterface $requestFactory,
        private StreamFactoryInterface $streamFactory,
    ) {
        $this->baseUri = rtrim($baseUri, '/');
    }

    /**
     * @return list<OrderOut>
     */
    public function getOrders(?string $datetime = null, ?int $limit = null): array
    {
        $qs = QueryString::build([
            'datetime' => $datetime,
            'limit' => $limit,
        ]);
        $uri = $qs === '' ? $this->baseUri . '/orders' : $this->baseUri . '/orders?' . $qs;

        $response = $this->send('GET', $uri);
        $decoded = json_decode((string) $response->getBody(), true, 512, JSON_THROW_ON_ERROR);
        if (!is_array($decoded)) {
            return [];
        }

        $orders = [];
        foreach ($decoded as $item) {
            if (is_array($item)) {
                /** @var array<string, mixed> $item */
                $orders[] = OrderOut::fromArray($item);
            }
        }

        return $orders;
    }


    public function addOrder(AddOrderIn $order): OrderOut
    {
        $response = $this->send('POST', $this->baseUri . '/orders', $order->toArray());
        /** @var array<string, mixed> $decoded */
        $decoded = json_decode((string) $response->getBody(), true, 512, JSON_THROW_ON_ERROR);

        return OrderOut::fromArray($decoded);
    }


    public function addPayment(string $sourceOrderId, AddPaymentIn $payment): void
    {
        $this->send(
            'POST',
            $this->baseUri . '/orders/' . rawurlencode($sourceOrderId) . '/payments',
            $payment->toArray(),
        );
    }


    public function addTrackingNumber(string $id, TrackingNumberIn $trackingNumber): void
    {
        $this->send(
            'POST',
            $this->baseUri . '/orders/' . rawurlencode($id) . '/tracking_number',
            $trackingNumber->toArray(),
        );
    }

    /**
     * @param array<string, mixed>|null $payload
     */
    private function send(string $method, string $uri, ?array $payload = null): ResponseInterface
    {
        $request = $this->requestFactory
            ->createRequest($method, $uri)
            ->withHeader('Authorization', $this->authorizationToken)
            ->withHeader('Accept', 'application/json');

        if ($payload !== null) {
            $json = json_encode($payload, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE);
            $request = $request
                ->withHeader('Content-Type', 'application/json')
                ->withBody($this->streamFactory->createStream($json));
        }

        try {
            $response = $this->httpClient->sendRequest($request);
        } catch (ClientExceptionInterface $e) {
            throw new TransportException($e->getMessage(), $e);
        }

        $status = $response->getStatusCode();
        if ($status >= 400) {
            $raw = (string) $response->getBody();
            $rate = RateLimitInfo::fromResponse($response);

            throw match ($status) {
                400 => new ValidationException('Universal Integration validation error.', 400, $raw, $rate),
                401 => new AuthenticationException('Unauthorized Universal Integration request.', 401, $raw, $rate),
                404 => new NotFoundException('Universal Integration resource not found.', 404, $raw, $rate),
                410 => new GoneException('Universal Integration resource gone.', 410, $raw, $rate),
                429 => new RateLimitException('Universal Integration rate limit exceeded.', 429, $raw, $rate),
                default => new ApiException("Universal Integration HTTP {$status} error.", $status, $raw, $rate),
            };
        }

        return $response;
    }
}
