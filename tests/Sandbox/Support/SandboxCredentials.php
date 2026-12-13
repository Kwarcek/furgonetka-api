<?php

declare(strict_types=1);

namespace Kwarcek\FurgonetkaApi\Tests\Sandbox\Support;

use SensitiveParameter;

final readonly class SandboxCredentials
{
    public function __construct(
        #[SensitiveParameter]
        public ?string $accessToken,
        public ?string $clientId,
        #[SensitiveParameter]
        public ?string $clientSecret,
        public string $redirectUri,
        #[SensitiveParameter]
        public ?string $refreshToken,
        public ?string $username,
        #[SensitiveParameter]
        public ?string $password,
        public ?string $companyId,
        #[SensitiveParameter]
        public ?string $applicationToken,
        public string $shopDomain,
        public bool $enableOrdering,
        public bool $enableDestructive,
        public string $baseUrl,
        public string $oauthBaseUrl,
    ) {
    }

    public static function fromEnvironment(?string $projectRoot = null): self
    {
        $root = $projectRoot ?? dirname(__DIR__, 3);
        $fileVars = array_merge(
            self::parseEnvFile($root . '/.env.sandbox'),
            self::parseEnvFile($root . '/.env.sandbox.local'),
        );

        $read = static function (string $key, ?string $default = null) use ($fileVars): ?string {
            $envVal = getenv($key);
            if (is_string($envVal) && trim($envVal) !== '') {
                return trim($envVal);
            }

            if (isset($_ENV[$key]) && is_string($_ENV[$key]) && trim($_ENV[$key]) !== '') {
                return trim($_ENV[$key]);
            }

            if (isset($fileVars[$key]) && $fileVars[$key] !== '') {
                return $fileVars[$key];
            }

            return $default;
        };

        $orderingRaw = strtolower($read('FURGONETKA_SANDBOX_ENABLE_ORDERING', 'false') ?? 'false');
        $destructiveRaw = strtolower($read('FURGONETKA_SANDBOX_ENABLE_DESTRUCTIVE', 'false') ?? 'false');

        return new self(
            accessToken: $read('FURGONETKA_SANDBOX_ACCESS_TOKEN'),
            clientId: $read('FURGONETKA_SANDBOX_CLIENT_ID'),
            clientSecret: $read('FURGONETKA_SANDBOX_CLIENT_SECRET'),
            redirectUri: $read('FURGONETKA_SANDBOX_REDIRECT_URI', 'https://localhost/oauth/callback')
                ?? 'https://localhost/oauth/callback',
            refreshToken: $read('FURGONETKA_SANDBOX_REFRESH_TOKEN'),
            username: $read('FURGONETKA_SANDBOX_USERNAME'),
            password: $read('FURGONETKA_SANDBOX_PASSWORD'),
            companyId: $read('FURGONETKA_SANDBOX_COMPANY_ID'),
            applicationToken: $read('FURGONETKA_SANDBOX_APPLICATION_TOKEN'),
            shopDomain: $read('FURGONETKA_SANDBOX_SHOP_DOMAIN', 'example.com') ?? 'example.com',
            enableOrdering: in_array($orderingRaw, ['1', 'true', 'yes', 'on'], true),
            enableDestructive: in_array($destructiveRaw, ['1', 'true', 'yes', 'on'], true),
            baseUrl: $read('FURGONETKA_SANDBOX_BASE_URL', 'https://api.sandbox.furgonetka.pl')
                ?? 'https://api.sandbox.furgonetka.pl',
            oauthBaseUrl: $read('FURGONETKA_SANDBOX_OAUTH_BASE_URL', 'https://api.sandbox.furgonetka.pl')
                ?? 'https://api.sandbox.furgonetka.pl',
        );
    }

    public function hasOAuthClientCredentials(): bool
    {
        return $this->clientId !== null && $this->clientSecret !== null;
    }

    public function hasPasswordCredentials(): bool
    {
        return $this->hasOAuthClientCredentials()
            && $this->username !== null
            && $this->password !== null;
    }

    public function hasRefreshTokenCredentials(): bool
    {
        return $this->hasOAuthClientCredentials() && $this->refreshToken !== null;
    }

    public function canAuthenticateUser(): bool
    {
        return $this->accessToken !== null
            || $this->hasPasswordCredentials()
            || $this->hasRefreshTokenCredentials();
    }

    /**
     * @return array<string, string>
     */
    private static function parseEnvFile(string $filePath): array
    {
        if (!is_file($filePath) || !is_readable($filePath)) {
            return [];
        }

        $lines = file($filePath, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        if ($lines === false) {
            return [];
        }

        $parsed = [];
        foreach ($lines as $line) {
            $trimmed = trim($line);
            if ($trimmed === '' || str_starts_with($trimmed, '#')) {
                continue;
            }

            $eqPos = strpos($trimmed, '=');
            if ($eqPos === false) {
                continue;
            }

            $name = trim(substr($trimmed, 0, $eqPos));
            $value = trim(substr($trimmed, $eqPos + 1));

            if (
                strlen($value) >= 2
                && (($value[0] === '"' && str_ends_with($value, '"'))
                    || ($value[0] === "'" && str_ends_with($value, "'")))
            ) {
                $value = substr($value, 1, -1);
            }

            if ($name !== '' && $value !== '') {
                $parsed[$name] = $value;
            }
        }

        return $parsed;
    }
}
