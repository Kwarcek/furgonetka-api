<?php

declare(strict_types=1);

use FurgonetkaExamples\Support\CurlHttpClient;
use Kwarcek\FurgonetkaApi\Config\Environment;
use Kwarcek\FurgonetkaApi\Config\FurgonetkaConfig;
use Kwarcek\FurgonetkaApi\Enum\CommandStatus;
use Kwarcek\FurgonetkaApi\Enum\Language;
use Kwarcek\FurgonetkaApi\Exception\ApiException;
use Kwarcek\FurgonetkaApi\FurgonetkaClient;
use Kwarcek\FurgonetkaApi\Http\ApiResponse;
use Kwarcek\FurgonetkaApi\OAuth\OAuthClient;
use Nyholm\Psr7\Factory\Psr17Factory;
use Psr\Http\Client\ClientInterface;

require_once __DIR__ . '/../vendor/autoload.php';
require_once __DIR__ . '/support/CurlHttpClient.php';

exampleLoadEnvFiles();

function exampleLoadEnvFiles(): void
{
    $root = dirname(__DIR__);
    foreach (['.env.sandbox', '.env.sandbox.local'] as $fileName) {
        $path = $root . '/' . $fileName;
        if (!is_file($path)) {
            continue;
        }
        $lines = file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [];
        foreach ($lines as $line) {
            $line = trim($line);
            if ($line === '' || str_starts_with($line, '#')) {
                continue;
            }
            $eqPos = strpos($line, '=');
            if ($eqPos === false) {
                continue;
            }
            $name = trim(substr($line, 0, $eqPos));
            $value = trim(substr($line, $eqPos + 1));
            if (strlen($value) >= 2 && str_starts_with($value, '"') && str_ends_with($value, '"')) {
                $value = substr($value, 1, -1);
            }
            if ($name !== '' && getenv($name) === false) {
                putenv($name . '=' . $value);
                $_ENV[$name] = $value;
            }
        }
    }
}

function exampleEnv(string $name): ?string
{
    $value = getenv($name);
    if (is_string($value) && trim($value) !== '') {
        return trim($value);
    }

    return isset($_ENV[$name]) && is_string($_ENV[$name]) && trim($_ENV[$name]) !== ''
        ? trim($_ENV[$name])
        : null;
}

function exampleRequireEnv(string $name): string
{
    $value = exampleEnv($name);
    if ($value === null) {
        throw new RuntimeException(
            "Missing required environment variable {$name}. "
            . 'Copy .env.sandbox.example to .env.sandbox in the project root and fill it in.',
        );
    }

    return $value;
}

function exampleSay(string $message): void
{
    echo $message, PHP_EOL;
}

function exampleEnvironment(): Environment
{
    $raw = strtolower(exampleEnv('FURGONETKA_ENVIRONMENT') ?? 'sandbox');

    return $raw === 'production' ? Environment::Production : Environment::Sandbox;
}

function examplePsr17Factory(): Psr17Factory
{
    if (!class_exists(Psr17Factory::class)) {
        throw new RuntimeException(
            'nyholm/psr7 is not installed. Run "composer install" in the project root '
            . '(examples use the dev dependencies) or inject your own PSR-17 factories.',
        );
    }

    return new Psr17Factory();
}

function exampleHttpClient(): ClientInterface
{
    $guzzleClass = 'GuzzleHttp\\Client';
    if (class_exists($guzzleClass)) {
        $guzzle = new $guzzleClass(['timeout' => 30]);
        if ($guzzle instanceof ClientInterface) {
            return $guzzle;
        }
    }

    return new CurlHttpClient(examplePsr17Factory());
}

function exampleConfig(): FurgonetkaConfig
{
    $companyId = exampleEnv('FURGONETKA_SANDBOX_COMPANY_ID') ?? exampleEnv('FURGONETKA_COMPANY_ID');

    return new FurgonetkaConfig(
        environment: exampleEnvironment(),
        accessToken: exampleEnv('FURGONETKA_ACCESS_TOKEN')
            ?? exampleEnv('FURGONETKA_SANDBOX_ACCESS_TOKEN'),
        applicationToken: exampleEnv('FURGONETKA_SANDBOX_APPLICATION_TOKEN')
            ?? exampleEnv('FURGONETKA_APPLICATION_TOKEN'),
        companyId: $companyId !== null && ctype_digit($companyId) ? (int) $companyId : $companyId,
        language: Language::tryFrom(exampleEnv('FURGONETKA_LANGUAGE') ?? 'pl_PL') ?? Language::PlPl,
        baseUriOverride: exampleEnv('FURGONETKA_SANDBOX_BASE_URL'),
    );
}

function exampleClient(): FurgonetkaClient
{
    $psr17 = examplePsr17Factory();

    return new FurgonetkaClient(
        httpClient: exampleHttpClient(),
        requestFactory: $psr17,
        streamFactory: $psr17,
        config: exampleConfig(),
    );
}

function exampleOAuthClient(): OAuthClient
{
    $psr17 = examplePsr17Factory();
    $baseUri = exampleEnv('FURGONETKA_SANDBOX_OAUTH_BASE_URL') ?? exampleEnvironment();

    return new OAuthClient(
        clientId: exampleRequireEnv('FURGONETKA_SANDBOX_CLIENT_ID'),
        clientSecret: exampleRequireEnv('FURGONETKA_SANDBOX_CLIENT_SECRET'),
        httpClient: exampleHttpClient(),
        requestFactory: $psr17,
        streamFactory: $psr17,
        baseUri: $baseUri,
    );
}

function exampleUuid(): string
{
    $bytes = random_bytes(16);
    $bytes[6] = chr((ord($bytes[6]) & 0x0F) | 0x40);
    $bytes[8] = chr((ord($bytes[8]) & 0x3F) | 0x80);

    return vsprintf('%s%s-%s-%s-%s-%s%s%s', str_split(bin2hex($bytes), 4));
}

/**
 * @param callable(): ApiResponse $poll
 * @return array<int|string, mixed>
 */
function examplePollCommand(callable $poll, string $label = 'command', int $maxAttempts = 30): array
{
    $response = $poll();
    for ($attempt = 1; $attempt < $maxAttempts; $attempt++) {
        $data = $response->toArray();
        $rawStatus = isset($data['status']) && is_string($data['status']) ? $data['status'] : null;
        $status = $rawStatus !== null ? CommandStatus::tryFrom($rawStatus) : null;
        if ($status !== CommandStatus::Queueing && $status !== CommandStatus::Running) {
            exampleSay(
                "{$label}: finished with status "
                . ($rawStatus ?? ('HTTP ' . $response->statusCode)),
            );

            return $data;
        }
        usleep(500_000);
        $response = $poll();
    }

    exampleSay("{$label}: still not finished after {$maxAttempts} attempts");

    return $response->toArray();
}

function exampleFailed(Throwable $e): never
{
    if ($e instanceof ApiException) {
        fwrite(STDERR, sprintf(
            "API error HTTP %d: %s%s\n",
            $e->statusCode,
            $e->getMessage(),
            $e->rawBody !== '' ? ' | body: ' . $e->rawBody : '',
        ));
    } else {
        fwrite(STDERR, $e::class . ': ' . $e->getMessage() . PHP_EOL);
    }

    exit(1);
}
