<?php

declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';

use Kwarcek\FurgonetkaApi\Config\FurgonetkaConfig;
use Kwarcek\FurgonetkaApi\Dto\Package\CreatePackageRequest;
use Kwarcek\FurgonetkaApi\Enum\ApiVersion;
use Kwarcek\FurgonetkaApi\Exception\ApiException;
use Kwarcek\FurgonetkaApi\Exception\AuthenticationException;
use Kwarcek\FurgonetkaApi\Exception\GoneException;
use Kwarcek\FurgonetkaApi\Exception\NotFoundException;
use Kwarcek\FurgonetkaApi\Exception\RateLimitException;
use Kwarcek\FurgonetkaApi\Exception\TransportException;
use Kwarcek\FurgonetkaApi\Exception\ValidationException;
use Kwarcek\FurgonetkaApi\Http\ApiResponse;

/**
 * @param callable(): ApiResponse $call
 */
function attempt(string $label, callable $call): void
{
    try {
        $response = $call();
        exampleSay($label . ': HTTP ' . $response->statusCode
            . ' (rate limit remaining: ' . ($response->rateLimit->remaining ?? 'n/a') . ')');
    } catch (ValidationException $e) {
        foreach ($e->errors as $error) {
            exampleSay($label . ': validation ' . ($error->path ?? '?') . ' — ' . ($error->message ?? '?'));
        }
        if ($e->errors === []) {
            exampleSay($label . ': validation failed: ' . $e->getMessage());
        }
    } catch (AuthenticationException) {
        exampleSay($label . ': authentication failed — refresh/recreate the token');
    } catch (NotFoundException) {
        exampleSay($label . ': resource not found (HTTP 404)');
    } catch (GoneException) {
        exampleSay($label . ': resource gone (HTTP 410)');
    } catch (RateLimitException $e) {
        exampleSay($label . ': rate limited, retry after ' . ($e->retryAfter() ?? 60) . 's');
    } catch (TransportException $e) {
        exampleSay($label . ': transport failure — ' . $e->getMessage());
    } catch (ApiException $e) {
        exampleSay($label . ': API error HTTP ' . $e->statusCode . ' — ' . $e->getMessage());
    }
}

try {
    $client = exampleClient();

    attempt(
        'validatePackage([])',
        static fn (): ApiResponse => $client->packages()->validatePackage([], ApiVersion::V1),
    );

    try {
        CreatePackageRequest::fromArray(['service_id' => 1]);
    } catch (InvalidArgumentException $e) {
        exampleSay('DTO fromArray: ' . $e->getMessage());
    }

    attempt(
        'getPackage(999999999)',
        static fn (): ApiResponse => $client->packages()->getPackage(999999999),
    );

    $psr17 = examplePsr17Factory();
    $anonymousClient = new \Kwarcek\FurgonetkaApi\FurgonetkaClient(
        httpClient: exampleHttpClient(),
        requestFactory: $psr17,
        streamFactory: $psr17,
        config: new FurgonetkaConfig(environment: exampleEnvironment()),
    );
    attempt(
        'getNotifications (no token)',
        static fn (): ApiResponse => $anonymousClient->account()->getNotifications(),
    );

    $response = $client->configuration()->getDictionary();
    exampleSay('Content-Type: ' . $response->header('Content-Type'));
    exampleSay('RateLimitInfo: limit=' . var_export($response->rateLimit->limit, true)
        . ' remaining=' . var_export($response->rateLimit->remaining, true)
        . ' retryAfter=' . var_export($response->rateLimit->retryAfter, true));
    exampleSay('isNoContent: ' . ($response->isNoContent() ? 'true' : 'false'));
    exampleSay('toArray keys: ' . implode(',', array_keys($response->toArray())));

    $withRetry = static function (callable $call): ApiResponse {
        $attempts = 0;
        while (true) {
            try {
                $response = $call();
                assert($response instanceof ApiResponse);

                return $response;
            } catch (RateLimitException $e) {
                if (++$attempts >= 3) {
                    throw $e;
                }
                sleep(min($e->retryAfter() ?? 1, 30));
            }
        }
    };
    attempt(
        'getServices with retry wrapper',
        static fn (): ApiResponse => $withRetry(
            static fn (): ApiResponse => $client->account()->getServices(),
        ),
    );

    exampleSay('14-errors-and-rate-limits.php finished');
} catch (Throwable $e) {
    exampleFailed($e);
}
