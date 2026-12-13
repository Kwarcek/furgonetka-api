<?php

declare(strict_types=1);

namespace Kwarcek\FurgonetkaApi\Tests\Support;

use Nyholm\Psr7\Response;
use Psr\Http\Client\ClientExceptionInterface;
use Psr\Http\Client\ClientInterface;
use Psr\Http\Message\RequestInterface;
use Psr\Http\Message\ResponseInterface;
use RuntimeException;

final class MockHttpClient implements ClientInterface
{
    /** @var list<RequestInterface> */
    private array $requests = [];

    /**
     * @param list<ResponseInterface|ClientExceptionInterface|callable(RequestInterface): ResponseInterface> $queue
     */
    public function __construct(private array $queue = [])
    {
    }

    /**
     * @param array<string, string|list<string>> $headers
     */
    public function pushJson(
        mixed $body,
        int $status = 200,
        array $headers = ['Content-Type' => 'application/vnd.furgonetka.v1+json'],
    ): self {
        $encoded = json_encode($body, JSON_THROW_ON_ERROR);
        $this->queue[] = new Response($status, $headers, $encoded);

        return $this;
    }

    /**
     * @param array<string, string|list<string>> $headers
     */
    public function pushRaw(
        string $body = '',
        int $status = 200,
        array $headers = [],
    ): self {
        $this->queue[] = new Response($status, $headers, $body);

        return $this;
    }

    public function pushException(ClientExceptionInterface $exception): self
    {
        $this->queue[] = $exception;

        return $this;
    }

    /**
     * @param callable(RequestInterface): ResponseInterface $handler
     */
    public function pushCallback(callable $handler): self
    {
        $this->queue[] = $handler;

        return $this;
    }

    public function sendRequest(RequestInterface $request): ResponseInterface
    {
        $this->requests[] = $request;

        if ($this->queue === []) {
            return new Response(200, ['Content-Type' => 'application/vnd.furgonetka.v1+json'], '{}');
        }

        $next = array_shift($this->queue);

        if ($next instanceof ClientExceptionInterface) {
            throw $next;
        }

        if ($next instanceof ResponseInterface) {
            return $next;
        }

        return $next($request);
    }

    /**
     * @return list<RequestInterface>
     */
    public function requests(): array
    {
        return $this->requests;
    }

    public function lastRequest(): RequestInterface
    {
        if ($this->requests === []) {
            throw new RuntimeException('No HTTP requests were recorded.');
        }

        return $this->requests[array_key_last($this->requests)];
    }
}
