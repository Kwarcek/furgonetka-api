<?php

declare(strict_types=1);

namespace Kwarcek\FurgonetkaApi\Tests\Unit;

use Kwarcek\FurgonetkaApi\Tests\Sandbox\Support\SandboxCredentials;
use PHPUnit\Framework\TestCase;

final class SandboxCredentialsTest extends TestCase
{
    /** @var list<string> */
    private const array ENV_KEYS = [
        'FURGONETKA_SANDBOX_ACCESS_TOKEN',
        'FURGONETKA_SANDBOX_CLIENT_ID',
        'FURGONETKA_SANDBOX_CLIENT_SECRET',
        'FURGONETKA_SANDBOX_REDIRECT_URI',
        'FURGONETKA_SANDBOX_REFRESH_TOKEN',
        'FURGONETKA_SANDBOX_USERNAME',
        'FURGONETKA_SANDBOX_PASSWORD',
        'FURGONETKA_SANDBOX_COMPANY_ID',
        'FURGONETKA_SANDBOX_APPLICATION_TOKEN',
        'FURGONETKA_SANDBOX_SHOP_DOMAIN',
        'FURGONETKA_SANDBOX_ENABLE_ORDERING',
        'FURGONETKA_SANDBOX_ENABLE_DESTRUCTIVE',
        'FURGONETKA_SANDBOX_BASE_URL',
        'FURGONETKA_SANDBOX_OAUTH_BASE_URL',
    ];

    /** @var array<string, string|false> */
    private array $previousEnv = [];

    protected function setUp(): void
    {
        foreach (self::ENV_KEYS as $key) {
            $this->previousEnv[$key] = getenv($key);
            putenv($key);
            unset($_ENV[$key]);
        }
    }

    protected function tearDown(): void
    {
        foreach (self::ENV_KEYS as $key) {
            $previous = $this->previousEnv[$key] ?? false;
            if (is_string($previous)) {
                putenv($key . '=' . $previous);
                $_ENV[$key] = $previous;
            } else {
                putenv($key);
                unset($_ENV[$key]);
            }
        }
    }
    public function testParsesEnvSandboxFileCommentsQuotesAndFlags(): void
    {
        $tmpDir = sys_get_temp_dir() . '/furgonetka-sandbox-test-' . bin2hex(random_bytes(6));
        mkdir($tmpDir, 0777, true);

        file_put_contents(
            $tmpDir . '/.env.sandbox',
            implode("\n", [
                '# Comment line',
                'FURGONETKA_SANDBOX_CLIENT_ID="my-client-id"',
                "FURGONETKA_SANDBOX_CLIENT_SECRET='my-client-secret'",
                'FURGONETKA_SANDBOX_USERNAME=sandbox@example.com',
                'FURGONETKA_SANDBOX_PASSWORD=top-secret',
                'FURGONETKA_SANDBOX_COMPANY_ID=555',
                'FURGONETKA_SANDBOX_ENABLE_ORDERING=true',
                'FURGONETKA_SANDBOX_ENABLE_DESTRUCTIVE=true',
                'EMPTY_KEY=',
            ]),
        );

        try {
            $creds = SandboxCredentials::fromEnvironment($tmpDir);

            self::assertSame('my-client-id', $creds->clientId);
            self::assertSame('my-client-secret', $creds->clientSecret);
            self::assertSame('sandbox@example.com', $creds->username);
            self::assertSame('top-secret', $creds->password);
            self::assertSame('555', $creds->companyId);
            self::assertTrue($creds->enableOrdering);
            self::assertTrue($creds->enableDestructive);
            self::assertTrue($creds->hasOAuthClientCredentials());
            self::assertTrue($creds->hasPasswordCredentials());
            self::assertFalse($creds->hasRefreshTokenCredentials());
            self::assertTrue($creds->canAuthenticateUser());
        } finally {
            @unlink($tmpDir . '/.env.sandbox');
            @rmdir($tmpDir);
        }
    }
}
