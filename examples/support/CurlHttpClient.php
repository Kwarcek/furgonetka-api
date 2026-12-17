<?php

declare(strict_types=1);

namespace FurgonetkaExamples\Support;

use Nyholm\Psr7\Factory\Psr17Factory;
use Psr\Http\Client\ClientExceptionInterface;
use Psr\Http\Client\ClientInterface;
use Psr\Http\Message\RequestInterface;
use Psr\Http\Message\ResponseInterface;
use RuntimeException;

final readonly class CurlHttpClient implements ClientInterface
{
    public function __construct(
        private Psr17Factory $psr17Factory = new Psr17Factory(),
        private int $timeoutSeconds = 30,
    ) {
    }

    public function sendRequest(RequestInterface $request): ResponseInterface
    {
        $handle = curl_init((string) $request->getUri());
        if ($handle === false) {
            throw $this->clientException('Failed to initialize cURL handle.');
        }

        /** @var array<string, list<string>> $responseHeaders */
        $responseHeaders = [];
        $headerCallback = static function ($ch, string $headerLine) use (&$responseHeaders): int {
            $trimmed = trim($headerLine);
            if ($trimmed === '') {
                return strlen($headerLine);
            }
            if (str_starts_with(strtoupper($trimmed), 'HTTP/')) {
                $responseHeaders = [];

                return strlen($headerLine);
            }
            $colonPos = strpos($trimmed, ':');
            if ($colonPos !== false) {
                $name = trim(substr($trimmed, 0, $colonPos));
                $value = trim(substr($trimmed, $colonPos + 1));
                if ($name !== '') {
                    $responseHeaders[$name][] = $value;
                }
            }

            return strlen($headerLine);
        };

        $formattedHeaders = [];
        foreach ($request->getHeaders() as $name => $values) {
            foreach ($values as $value) {
                $formattedHeaders[] = $name . ': ' . $value;
            }
        }

        $method = strtoupper($request->getMethod());
        curl_setopt_array($handle, [
            CURLOPT_CUSTOMREQUEST => $method === '' ? 'GET' : $method,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_TIMEOUT => $this->timeoutSeconds,
            CURLOPT_HTTPHEADER => $formattedHeaders,
            CURLOPT_HEADERFUNCTION => $headerCallback,
        ]);

        $body = (string) $request->getBody();
        if ($body !== '') {
            curl_setopt($handle, CURLOPT_POSTFIELDS, $body);
        }

        $rawResponse = curl_exec($handle);
        if (!is_string($rawResponse)) {
            $error = curl_error($handle);
            $errno = curl_errno($handle);
            throw $this->clientException("cURL error ({$errno}): {$error}");
        }

        $statusCode = curl_getinfo($handle, CURLINFO_RESPONSE_CODE);

        $response = $this->psr17Factory
            ->createResponse($statusCode > 0 ? $statusCode : 500)
            ->withBody($this->psr17Factory->createStream($rawResponse));
        foreach ($responseHeaders as $name => $values) {
            foreach ($values as $index => $value) {
                $response = $index === 0
                    ? $response->withHeader($name, $value)
                    : $response->withAddedHeader($name, $value);
            }
        }

        return $response;
    }

    private function clientException(string $message): ClientExceptionInterface
    {
        return new class ($message) extends RuntimeException implements ClientExceptionInterface {
        };
    }
}
