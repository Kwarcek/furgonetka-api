<?php

declare(strict_types=1);

namespace Kwarcek\FurgonetkaApi\Http;

use BackedEnum;
use JsonSerializable;
use Kwarcek\FurgonetkaApi\Config\FurgonetkaConfig;
use Kwarcek\FurgonetkaApi\Enum\ApiVersion;
use Kwarcek\FurgonetkaApi\Exception\ApiErrorItem;
use Kwarcek\FurgonetkaApi\Exception\ApiException;
use Kwarcek\FurgonetkaApi\Exception\AuthenticationException;
use Kwarcek\FurgonetkaApi\Exception\GoneException;
use Kwarcek\FurgonetkaApi\Exception\NotFoundException;
use Kwarcek\FurgonetkaApi\Exception\RateLimitException;
use Kwarcek\FurgonetkaApi\Exception\TransportException;
use Kwarcek\FurgonetkaApi\Exception\ValidationException;
use Psr\Http\Client\ClientExceptionInterface;
use Psr\Http\Client\ClientInterface;
use Psr\Http\Message\RequestFactoryInterface;
use Psr\Http\Message\RequestInterface;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\StreamFactoryInterface;

final readonly class HttpTransport
{
    public function __construct(
        private ClientInterface $httpClient,
        private RequestFactoryInterface $requestFactory,
        private StreamFactoryInterface $streamFactory,
        private FurgonetkaConfig $config,
    ) {
    }

    public function config(): FurgonetkaConfig
    {
        return $this->config;
    }

    /**
     * @param array<string, mixed> $query
     * @param array<string, string> $headers
     */
    public function request(
        string $method,
        string $path,
        array $query = [],
        mixed $body = null,
        string $contentType = ApiVersion::V1->value,
        string $accept = ApiVersion::V1->value,
        AuthMode $authMode = AuthMode::Bearer,
        bool $useWebServer = false,
        array $headers = [],
    ): ApiResponse {
        $uri = $this->buildUri($path, $query, $useWebServer);
        $request = $this->requestFactory->createRequest($method, $uri);
        $request = $this->applyCommonHeaders($request, $accept, $authMode, $headers);

        if ($body !== null) {
            $payload = $body instanceof JsonSerializable ? $body->jsonSerialize() : $body;
            $encoded = json_encode($payload, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE);
            $request = $request
                ->withHeader('Content-Type', $contentType)
                ->withBody($this->streamFactory->createStream($encoded));
        }

        return $this->dispatch($request);
    }

    /**
     * @param array<string, mixed> $fields
     * @param array<string, MultipartFile|list<MultipartFile>> $files
     * @param array<string, mixed> $query
     * @param array<string, string> $headers
     */
    public function multipart(
        string $method,
        string $path,
        array $fields = [],
        array $files = [],
        array $query = [],
        string $accept = ApiVersion::V1->value,
        AuthMode $authMode = AuthMode::Bearer,
        array $headers = [],
    ): ApiResponse {
        $boundary = '----FurgonetkaBoundary' . bin2hex(random_bytes(12));
        $uri = $this->buildUri($path, $query, false);
        $request = $this->requestFactory->createRequest($method, $uri);
        $request = $this->applyCommonHeaders($request, $accept, $authMode, $headers);

        $chunks = [];
        $flatFields = [];
        $this->flattenMultipartFields($fields, '', $flatFields);

        foreach ($flatFields as [$fieldName, $fieldValue]) {
            $escapedName = $this->escapeMultipartParam($fieldName);
            $chunks[] = "--{$boundary}\r\n"
                . "Content-Disposition: form-data; name=\"{$escapedName}\"\r\n\r\n"
                . "{$fieldValue}\r\n";
        }

        foreach ($files as $fieldName => $fileEntry) {
            if (is_array($fileEntry)) {
                $arrayFieldName = str_ends_with($fieldName, '[]') ? $fieldName : $fieldName . '[]';
                foreach ($fileEntry as $singleFile) {
                    $chunks[] = $this->buildFilePart($boundary, $arrayFieldName, $singleFile);
                }
            } else {
                $chunks[] = $this->buildFilePart($boundary, $fieldName, $fileEntry);
            }
        }

        $chunks[] = "--{$boundary}--\r\n";

        $request = $request
            ->withHeader('Content-Type', 'multipart/form-data; boundary=' . $boundary)
            ->withBody($this->streamFactory->createStream(implode('', $chunks)));

        return $this->dispatch($request);
    }

    /**
     * @param array<string, mixed> $query
     */
    public function buildUri(string $path, array $query = [], bool $useWebServer = false): string
    {
        $base = $useWebServer ? $this->config->webBaseUrl() : $this->config->apiBaseUrl();
        $normalizedPath = '/' . ltrim($path, '/');
        $qs = QueryString::build($query);

        return $qs === '' ? $base . $normalizedPath : $base . $normalizedPath . '?' . $qs;
    }

    /**
     * @param array<string, string> $extraHeaders
     */
    private function applyCommonHeaders(
        RequestInterface $request,
        string $accept,
        AuthMode $authMode,
        array $extraHeaders,
    ): RequestInterface {
        if ($accept !== '') {
            $request = $request->withHeader('Accept', $accept);
        }

        if ($authMode === AuthMode::Bearer) {
            $token = $this->config->resolveAccessToken();
            if ($token !== null && $token !== '') {
                $request = $request->withHeader('Authorization', 'Bearer ' . $token);
            }
        } elseif ($authMode === AuthMode::ApplicationToken) {
            $appToken = $this->config->applicationToken;
            if ($appToken !== null && $appToken !== '') {
                $request = $request->withHeader('x-application-token', $appToken);
            }
        }

        $companyId = $this->config->companyIdHeader();
        if ($companyId !== null && $companyId !== '') {
            $request = $request->withHeader('X-Company-Id', $companyId);
        }

        if ($this->config->language instanceof \Kwarcek\FurgonetkaApi\Enum\Language) {
            $request = $request->withHeader('X-Language', $this->config->language->value);
        }

        foreach ($extraHeaders as $headerName => $headerValue) {
            $request = $request->withHeader($headerName, $headerValue);
        }

        return $request;
    }

    private function dispatch(RequestInterface $request): ApiResponse
    {
        try {
            $response = $this->httpClient->sendRequest($request);
        } catch (ClientExceptionInterface $e) {
            throw new TransportException($e->getMessage(), $e);
        }

        $statusCode = $response->getStatusCode();
        $rawBody = (string) $response->getBody();
        $rateLimit = RateLimitInfo::fromResponse($response);

        /** @var array<string, list<string>> $headers */
        $headers = array_map(
            array_values(...),
            $response->getHeaders(),
        );

        $decoded = $this->decodeBodyIfJson($response, $rawBody);

        if ($statusCode >= 400) {
            $this->throwApiException($statusCode, $rawBody, $decoded, $rateLimit);
        }

        return new ApiResponse(
            statusCode: $statusCode,
            headers: $headers,
            rawBody: $rawBody,
            data: $decoded,
            rateLimit: $rateLimit,
        );
    }

    private function decodeBodyIfJson(ResponseInterface $response, string $rawBody): mixed
    {
        if ($rawBody === '') {
            return null;
        }

        $contentType = strtolower($response->getHeaderLine('Content-Type'));
        $trimmed = ltrim($rawBody);
        $looksJson = str_contains($contentType, 'json')
            || ($contentType === '' && (str_starts_with($trimmed, '{') || str_starts_with($trimmed, '[')));

        if (!$looksJson) {
            return null;
        }

        $decoded = json_decode($rawBody, true);

        return json_last_error() === JSON_ERROR_NONE ? $decoded : null;
    }

    private function throwApiException(
        int $statusCode,
        string $rawBody,
        mixed $decoded,
        RateLimitInfo $rateLimit,
    ): never {
        $errors = [];
        $errorCode = null;
        $details = null;
        $message = "Furgonetka API error (HTTP {$statusCode})";

        if (is_array($decoded)) {
            if (isset($decoded['errors']) && is_array($decoded['errors'])) {
                foreach ($decoded['errors'] as $item) {
                    if (is_array($item)) {
                        /** @var array<string, mixed> $item */
                        $errors[] = ApiErrorItem::fromArray($item);
                    }
                }
            }

            if ($errors !== [] && $errors[0]->message !== null && $errors[0]->message !== '') {
                $message = $errors[0]->message;
                $errorCode = $errors[0]->code;
                $details = $errors[0]->details;
            } else {
                if (isset($decoded['message']) && is_string($decoded['message']) && $decoded['message'] !== '') {
                    $message = $decoded['message'];
                }
                if (isset($decoded['code']) && is_string($decoded['code'])) {
                    $errorCode = $decoded['code'];
                }
                if (isset($decoded['details']) && is_string($decoded['details'])) {
                    $details = $decoded['details'];
                }
            }
        }

        throw match ($statusCode) {
            400 => new ValidationException(
                $message,
                $statusCode,
                $rawBody,
                $rateLimit,
                $errors,
                $errorCode,
                $details,
            ),
            401 => new AuthenticationException(
                $message,
                $statusCode,
                $rawBody,
                $rateLimit,
                $errors,
                $errorCode,
                $details,
            ),
            404 => new NotFoundException($message, $statusCode, $rawBody, $rateLimit, $errors, $errorCode, $details),
            410 => new GoneException($message, $statusCode, $rawBody, $rateLimit, $errors, $errorCode, $details),
            429 => new RateLimitException($message, $statusCode, $rawBody, $rateLimit, $errors, $errorCode, $details),
            default => new ApiException($message, $statusCode, $rawBody, $rateLimit, $errors, $errorCode, $details),
        };
    }

    /**
     * @param array<int|string, mixed> $fields
     * @param list<array{0: string, 1: string}> $output
     */
    private function flattenMultipartFields(array $fields, string $prefix, array &$output): void
    {
        foreach ($fields as $key => $value) {
            if ($value === null) {
                continue;
            }

            $fieldName = $prefix === '' ? (string) $key : $prefix . '[' . $key . ']';

            if ($value instanceof JsonSerializable) {
                $value = $value->jsonSerialize();
            }

            if (is_array($value)) {
                $this->flattenMultipartFields($value, $fieldName, $output);
                continue;
            }

            if ($value instanceof BackedEnum) {
                $scalar = (string) $value->value;
            } elseif (is_bool($value)) {
                $scalar = $value ? '1' : '0';
            } elseif (is_int($value) || is_float($value) || is_string($value)) {
                $scalar = (string) $value;
            } else {
                $scalar = '';
            }

            $output[] = [$fieldName, $scalar];
        }
    }

    private function buildFilePart(string $boundary, string $fieldName, MultipartFile $file): string
    {
        $escapedName = $this->escapeMultipartParam($fieldName);
        $escapedFilename = $this->escapeMultipartParam($file->filename);
        $contentType = $this->sanitizeHeaderValue($file->contentType);

        return "--{$boundary}\r\n"
            . "Content-Disposition: form-data; name=\"{$escapedName}\"; filename=\"{$escapedFilename}\"\r\n"
            . "Content-Type: {$contentType}\r\n\r\n"
            . "{$file->contents}\r\n";
    }

    private function escapeMultipartParam(string $value): string
    {
        return str_replace(["\r", "\n", '"'], ['', '', '\"'], $value);
    }

    private function sanitizeHeaderValue(string $value): string
    {
        return str_replace(["\r", "\n"], '', $value);
    }
}
