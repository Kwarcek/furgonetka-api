<?php

declare(strict_types=1);

namespace Kwarcek\FurgonetkaApi\UniversalIntegration;

use InvalidArgumentException;
use JsonException;
use Kwarcek\FurgonetkaApi\UniversalIntegration\Dto\AddOrderIn;
use Kwarcek\FurgonetkaApi\UniversalIntegration\Dto\AddPaymentIn;
use Kwarcek\FurgonetkaApi\UniversalIntegration\Dto\OrderOut;
use Kwarcek\FurgonetkaApi\UniversalIntegration\Dto\TrackingNumberIn;
use Psr\Http\Message\RequestInterface;
use Psr\Http\Message\ResponseFactoryInterface;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\StreamFactoryInterface;
use SensitiveParameter;

final readonly class UniversalIntegrationRouter
{
    private string $basePath;

    public function __construct(
        private UniversalIntegrationHandlerInterface $handler,
        #[SensitiveParameter]
        private string $authorizationToken,
        private ResponseFactoryInterface $responseFactory,
        private StreamFactoryInterface $streamFactory,
        string $basePath = '',
    ) {
        $this->basePath = $basePath === '/' ? '' : rtrim($basePath, '/');
    }

    public function handle(RequestInterface $request): ResponseInterface
    {
        if (!$this->isAuthorized($request)) {
            return $this->responseFactory->createResponse(401);
        }

        $method = strtoupper($request->getMethod());
        $path = $this->stripBasePath($request->getUri()->getPath());

        try {
            if ($method === 'GET' && $path === '/orders') {
                parse_str($request->getUri()->getQuery(), $query);
                $datetime = isset($query['datetime']) && is_string($query['datetime']) && $query['datetime'] !== ''
                    ? $query['datetime']
                    : null;
                $limit = isset($query['limit']) && is_string($query['limit']) && ctype_digit($query['limit'])
                    ? (int) $query['limit']
                    : null;

                $orders = $this->handler->getOrders($datetime, $limit);
                $serialized = array_map(static fn (OrderOut $o): array => $o->toArray(), $orders);

                return $this->jsonResponse(200, $serialized);
            }

            if ($method === 'POST' && $path === '/orders') {
                $data = $this->decodeJsonObject($request);
                $created = $this->handler->addOrder(AddOrderIn::fromArray($data));

                return $this->jsonResponse(200, $created->toArray());
            }

            if ($method === 'POST' && preg_match('#^/orders/([^/]+)/payments$#', $path, $matches) === 1) {
                $sourceOrderId = rawurldecode($matches[1]);
                $data = $this->decodeJsonObject($request);
                $this->handler->addPayment($sourceOrderId, AddPaymentIn::fromArray($data));

                return $this->responseFactory->createResponse(200);
            }

            if ($method === 'POST' && preg_match('#^/orders/([^/]+)/tracking_number$#', $path, $matches) === 1) {
                $id = rawurldecode($matches[1]);
                $data = $this->decodeJsonObject($request);
                $this->handler->addTrackingNumber($id, TrackingNumberIn::fromArray($data));

                return $this->responseFactory->createResponse(200);
            }
        } catch (UniversalIntegrationOrderNotFoundException) {
            return $this->responseFactory->createResponse(404);
        } catch (InvalidArgumentException | JsonException) {
            return $this->responseFactory->createResponse(400);
        }

        return $this->responseFactory->createResponse(404);
    }

    private function isAuthorized(RequestInterface $request): bool
    {
        if ($this->authorizationToken === '' || !$request->hasHeader('Authorization')) {
            return false;
        }

        $provided = trim($request->getHeaderLine('Authorization'));
        if (hash_equals($this->authorizationToken, $provided)) {
            return true;
        }

        if (str_starts_with(strtolower($provided), 'bearer ')) {
            $stripped = trim(substr($provided, 7));

            return hash_equals($this->authorizationToken, $stripped);
        }

        return false;
    }

    private function stripBasePath(string $path): string
    {
        if (
            $this->basePath !== ''
            && ($path === $this->basePath || str_starts_with($path, $this->basePath . '/'))
        ) {
            $rest = substr($path, strlen($this->basePath));

            return $rest === '' ? '/' : $rest;
        }

        return $path === '' ? '/' : $path;
    }

    /**
     * @return array<string, mixed>
     * @throws JsonException
     */
    private function decodeJsonObject(RequestInterface $request): array
    {
        $raw = (string) $request->getBody();
        $decoded = json_decode($raw, true, 512, JSON_THROW_ON_ERROR);
        if (!is_array($decoded) || ($decoded !== [] && array_is_list($decoded))) {
            throw new InvalidArgumentException('Expected JSON object payload.');
        }

        /** @var array<string, mixed> $decoded */
        return $decoded;
    }

    private function jsonResponse(int $status, mixed $payload): ResponseInterface
    {
        $json = json_encode($payload, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE);

        return $this->responseFactory
            ->createResponse($status)
            ->withHeader('Content-Type', 'application/json')
            ->withBody($this->streamFactory->createStream($json));
    }
}
