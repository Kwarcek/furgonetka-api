# kwarcek/furgonetka-api

[![Latest Version on Packagist](https://img.shields.io/packagist/v/kwarcek/furgonetka-api.svg?style=flat-square)](https://packagist.org/packages/kwarcek/furgonetka-api)
[![CI](https://img.shields.io/github/actions/workflow/status/kwarcek/furgonetka-api/ci.yml?label=CI&style=flat-square)](https://github.com/kwarcek/furgonetka-api/actions/workflows/ci.yml)
[![PHP Version Require](https://img.shields.io/packagist/dependency-v/kwarcek/furgonetka-api/php?style=flat-square)](https://packagist.org/packages/kwarcek/furgonetka-api)
[![Total Downloads](https://img.shields.io/packagist/dt/kwarcek/furgonetka-api.svg?style=flat-square)](https://packagist.org/packages/kwarcek/furgonetka-api)
[![License](https://img.shields.io/packagist/l/kwarcek/furgonetka-api.svg?style=flat-square)](LICENSE)

**PHP 8.4+** SDK for **Furgonetka.pl** — built strictly from the official OpenAPI 3.0 specifications and OAuth2.

## Requirements

- PHP **8.4** or higher
- Any PSR-18 HTTP client & PSR-17 HTTP factories (e.g. `guzzlehttp/guzzle` + `nyholm/psr7`, `symfony/http-client` + `nyholm/psr7`, `laminas/laminas-diactoros`, etc.)

## Installation

```bash
composer require kwarcek/furgonetka-api
```

If your project does not already ship a PSR-18 client and PSR-17 factory, install e.g. Guzzle or Symfony HttpClient + Nyholm PSR-7:

```bash
composer require guzzlehttp/guzzle nyholm/psr7
```

## Usage Examples

### 1. OAuth2 Authorization Code & Automatic Token Refresh

```php
<?php

declare(strict_types=1);

use GuzzleHttp\Client as GuzzleClient;
use Kwarcek\FurgonetkaApi\Auth\CallbackTokenProvider;
use Kwarcek\FurgonetkaApi\Config\Environment;
use Kwarcek\FurgonetkaApi\Config\FurgonetkaConfig;
use Kwarcek\FurgonetkaApi\Enum\Language;
use Kwarcek\FurgonetkaApi\FurgonetkaClient;
use Kwarcek\FurgonetkaApi\OAuth\OAuthClient;
use Nyholm\Psr7\Factory\Psr17Factory;

$httpClient = new GuzzleClient();
$psr17 = new Psr17Factory();

$oauth = new OAuthClient(
    clientId: 'YOUR_CLIENT_ID',
    clientSecret: 'YOUR_CLIENT_SECRET',
    httpClient: $httpClient,
    requestFactory: $psr17,
    streamFactory: $psr17,
);

// 1a. Redirect user to Furgonetka consent screen:
$authUrl = $oauth->buildAuthorizationUrl(
    redirectUri: 'https://your-app.example.com/oauth/callback',
    state: bin2hex(random_bytes(16)),
    scope: 'api',
);

// 1b. Exchange one-time authorization code (valid 30s) for JWT access & refresh tokens:
$token = $oauth->exchangeAuthorizationCode(
    code: $_GET['code'],
    redirectUri: 'https://your-app.example.com/oauth/callback',
);

// 1c. Configure FurgonetkaClient with auto-refreshing token provider:
$tokenProvider = new CallbackTokenProvider(function () use (&$token, $oauth): string {
    if ($token->isExpired(leewaySeconds: 60) && $token->refreshToken !== null) {
        $token = $oauth->refreshToken($token->refreshToken);
        // Persist rotated $token->accessToken and $token->refreshToken
    }

    return $token->accessToken;
});

$client = new FurgonetkaClient(
    httpClient: $httpClient,
    requestFactory: $psr17,
    streamFactory: $psr17,
    config: new FurgonetkaConfig(
        environment: Environment::Sandbox,
        tokenProvider: $tokenProvider,
        companyId: 12345,          // Optional X-Company-Id header
        language: Language::PlPl,  // Optional X-Language header (pl_PL or en_GB)
    ),
);
```

### 2. OAuth2 Password Grant with Two-Factor Authentication (2FA)

```php
<?php

declare(strict_types=1);

use Kwarcek\FurgonetkaApi\Exception\TwoFactorRequiredException;

try {
    $token = $oauth->passwordGrant('user@example.com', 'secret-password');
} catch (TwoFactorRequiredException $twoFactor) {
    // User has 2FA enabled; complete login within 5 minutes via /oauth/2fa:
    $token = $oauth->verifyTwoFactor(
        uuid: $twoFactor->uuid,
        identifier: 'user@example.com',
        twoFactorCode: '123456',
    );
}
```

### 3. Calculating Price, Creating & Ordering a Package, and Downloading PDF Label

```php
<?php

declare(strict_types=1);

use Kwarcek\FurgonetkaApi\Dto\Package\CreatePackageRequest;
use Kwarcek\FurgonetkaApi\Dto\Package\LabelOptions;
use Kwarcek\FurgonetkaApi\Dto\Package\OrderCommandRequest;
use Kwarcek\FurgonetkaApi\Dto\Package\PackageAddress;
use Kwarcek\FurgonetkaApi\Dto\Package\PackageReference;
use Kwarcek\FurgonetkaApi\Dto\Package\Parcel;
use Kwarcek\FurgonetkaApi\Enum\ApiVersion;
use Kwarcek\FurgonetkaApi\Enum\CommandStatus;
use Kwarcek\FurgonetkaApi\Enum\LabelFileFormat;
use Kwarcek\FurgonetkaApi\Enum\LabelPageFormat;
use Kwarcek\FurgonetkaApi\Enum\PackageType;
use Kwarcek\FurgonetkaApi\Exception\RateLimitException;
use Kwarcek\FurgonetkaApi\Exception\ValidationException;

try {
    // Calculate shipping prices across available carriers
    $pricing = $client->packages()->calculatePrice([
        'package' => [
            'pickup' => ['postcode' => '00-001', 'city' => 'Warszawa', 'country_code' => 'PL'],
            'receiver' => ['postcode' => '80-300', 'city' => 'Gdańsk', 'country_code' => 'PL'],
            'parcels' => [
                ['width' => 20, 'depth' => 30, 'height' => 15, 'weight' => 2.5],
            ],
            'type' => 'package',
        ],
    ], ApiVersion::V1);

    // Create package in waiting list.
    // Typed DTOs (src/Dto) give IDE/PHPStan safety; plain arrays and any
    // JsonSerializable payload are still accepted by every resource method.
    $created = $client->packages()->createPackage(new CreatePackageRequest(
        serviceId: 1,
        pickup: new PackageAddress(
            street: 'Marszałkowska 1',
            postcode: '00-001',
            city: 'Warszawa',
            name: 'Jan Nadawca',
            countryCode: 'PL',
            phone: '500100200',
            email: 'nadawca@example.com',
        ),
        receiver: new PackageAddress(
            street: 'Długa 10',
            postcode: '80-300',
            city: 'Gdańsk',
            name: 'Anna Odbiorca',
            countryCode: 'PL',
            phone: '600200300',
            email: 'odbiorca@example.com',
        ),
        parcels: [new Parcel(width: 20, depth: 30, height: 15, weight: 2.5, description: 'Książki')],
        type: PackageType::Package,
    ))->toArray();

    $packageId = $created['package_id'];

    // Trigger asynchronous order command
    $commandUuid = '550e8400-e29b-41d4-a716-446655440000';
    $client->packages()->putOrderCommand($commandUuid, new OrderCommandRequest(
        packages: [new PackageReference(id: $packageId)],
        label: new LabelOptions(pageFormat: LabelPageFormat::A6, fileFormat: LabelFileFormat::Pdf),
    ));

    // Check command status
    $command = $client->packages()->getOrderCommand($commandUuid)->toArray();
    if (CommandStatus::tryFrom((string) ($command['status'] ?? '')) === CommandStatus::Successful) {
        $labelResponse = $client->packages()->getLabel($packageId, LabelPageFormat::A6);
        file_put_contents(__DIR__ . "/label-{$packageId}.pdf", $labelResponse->rawBody);
    }

    // Inspect rate limit headers on any response
    $remaining = $pricing->rateLimit->remaining;
} catch (ValidationException $e) {
    foreach ($e->errors as $error) {
        echo "{$error->path}: {$error->message} ({$error->code})\n";
    }
} catch (RateLimitException $e) {
    // Wait $e->retryAfter() seconds before retrying
}
```

### 4. File Uploads & Pickup Point Map Search

```php
<?php

declare(strict_types=1);

use Kwarcek\FurgonetkaApi\Http\MultipartFile;

// Upload commercial invoice / package photo via multipart/form-data
$uploadUuid = '48077643-b087-43eb-8013-1c188eb0453a';
$client->files()->uploadFile(
    uuid: $uploadUuid,
    file: new MultipartFile(
        filename: 'commercial-invoice.pdf',
        contents: (string) file_get_contents('/path/to/invoice.pdf'),
        contentType: 'application/pdf',
    ),
    type: 'dutyCommercialInvoice',
);

// Search nearby pickup points / parcel lockers
$points = $client->points()->getPointsMap([
    'location' => [
        'coordinates' => ['latitude' => 52.2297, 'longitude' => 21.0122],
    ],
    'filters' => [
        'services' => ['inpost', 'dpd', 'orlen'],
        'type' => 'parcel_machine',
    ],
])->toArray();
```

### 5. Universal E-commerce Integration (Shop Webhook / PSR-7 Endpoint)

Implement `UniversalIntegrationHandlerInterface` in any framework (Symfony, Laravel, Laminas, Slim) and pass the incoming PSR-7 `ServerRequestInterface` to `UniversalIntegrationRouter`:

```php
<?php

declare(strict_types=1);

use Kwarcek\FurgonetkaApi\UniversalIntegration\Dto\AddOrderIn;
use Kwarcek\FurgonetkaApi\UniversalIntegration\Dto\AddPaymentIn;
use Kwarcek\FurgonetkaApi\UniversalIntegration\Dto\OrderOut;
use Kwarcek\FurgonetkaApi\UniversalIntegration\Dto\TrackingNumberIn;
use Kwarcek\FurgonetkaApi\UniversalIntegration\UniversalIntegrationHandlerInterface;
use Kwarcek\FurgonetkaApi\UniversalIntegration\UniversalIntegrationRouter;
use Nyholm\Psr7\Factory\Psr17Factory;

final class ShopFurgonetkaHandler implements UniversalIntegrationHandlerInterface
{
    public function getOrders(?string $datetime = null, ?int $limit = null): array
    {
        // Return list<OrderOut> modified after $datetime
        return [];
    }

    public function addOrder(AddOrderIn $order): OrderOut
    {
        // Create fast-checkout (Portmonetka) order and return OrderOut
        throw new RuntimeException('Implement shop order creation');
    }

    public function addPayment(string $sourceOrderId, AddPaymentIn $payment): void
    {
        // Record payment status & paidAmount (throw UniversalIntegrationOrderNotFoundException for 404)
    }

    public function addTrackingNumber(string $id, TrackingNumberIn $trackingNumber): void
    {
        // Attach $trackingNumber->tracking->number & courierService to shop order
    }
}

$psr17 = new Psr17Factory();
$router = new UniversalIntegrationRouter(
    handler: new ShopFurgonetkaHandler(),
    authorizationToken: 'YOUR_INTEGRATION_SECRET_TOKEN',
    responseFactory: $psr17,
    streamFactory: $psr17,
    basePath: '/api/furgonetka',
);

// $psr7Response = $router->handle($psr7Request);
```

## Available REST API Resources (`FurgonetkaClient`)

| Accessor | Resource Class | Official OpenAPI Tag | Operations |
| --- | --- | --- | --- |
| `$client->account()` | `AccountResource` | Informacje o użytkowniku | 42 |
| `$client->partner()` | `PartnerResource` | Franczyza - Partner | 2 |
| `$client->carriers()` | `CarriersResource` | Przewoźnicy | 34 |
| `$client->packages()` | `PackagesResource` | Przesyłki | 55 |
| `$client->configuration()` | `ConfigurationResource` | Konfiguracja | 4 |
| `$client->auctions()` | `AuctionsResource` | Giełda | 7 |
| `$client->pudo()` | `PudoResource` | PUDO | 21 |
| `$client->parcelLockers()` | `ParcelLockersResource` | Automaty | 1 |
| `$client->queue()` | `QueueResource` | Kolejka zadań | 1 |
| `$client->ecommerceMap()` | `EcommerceMapResource` | Mapa punktów (e-commerce) | 5 |
| `$client->ecommerceReturns()` | `EcommerceReturnsResource` | Zwroty (e-commerce) | 1 |
| `$client->files()` | `FilesResource` | Operacje na plikach | 2 |
| `$client->points()` | `PointsResource` | Punkty odbioru/nadania | 1 |
| `$client->printing()` | `PrintingResource` | Drukowanie | 3 |
| `$client->regulations()` | `RegulationsResource` | Regulaminy | 2 |
| `$client->payments()` | `PaymentsResource` | Płatności | 4 |
| **Total** | | | **185** |

## Quality, Static Analysis & Docker

Run everything via Docker (PHP 8.4 + PCOV + Composer):

```bash
# Build image & install dependencies
docker compose build
docker compose run --rm php composer install

# Run unit & integration tests
docker compose run --rm php composer test

# Run tests with code coverage report (PCOV)
docker compose run --rm php composer test:coverage

# Run PHPStan (level: max)
docker compose run --rm php composer analyse

# Check & fix code style with PHP-CS-Fixer
docker compose run --rm php composer format:test
docker compose run --rm php composer format

# Check & fix coding standard with PHP_CodeSniffer (PSR-12)
docker compose run --rm php composer cs:check
docker compose run --rm php composer cs:fix

# Run Rector (dry-run or apply)
docker compose run --rm php composer rector:test
docker compose run --rm php composer rector

# Run the entire quality suite
docker compose run --rm php composer check
```

### Local Practical Sandbox Tests (`tests/Sandbox`)

Practical live tests against `https://api.sandbox.furgonetka.pl` are located in `tests/Sandbox/` and are **excluded from default `composer test` and CI** so they run strictly locally with your own Sandbox secrets. The suite (45 tests) covers happy-path lifecycles plus an endpoint sweep that touches **all 185 REST operations** live (write endpoints probed with invalid identifiers/payloads expecting typed 4xx responses, so nothing real is mutated), all OAuth flows against the live Sandbox, and the Universal Integration endpoints over real HTTP. Full ordering requires `FURGONETKA_SANDBOX_ENABLE_ORDERING=true` plus an active courier service, and the three account-destructive endpoints require the explicit `FURGONETKA_SANDBOX_ENABLE_DESTRUCTIVE=true` opt-in on a throwaway Sandbox account:

1. Copy `.env.sandbox.example` to `.env.sandbox` (ignored by Git via `.gitignore`):
   ```bash
   cp .env.sandbox.example .env.sandbox
   ```
2. Fill in `FURGONETKA_SANDBOX_ACCESS_TOKEN` (or `FURGONETKA_SANDBOX_CLIENT_ID`, `FURGONETKA_SANDBOX_CLIENT_SECRET`, and `FURGONETKA_SANDBOX_USERNAME` / `FURGONETKA_SANDBOX_PASSWORD` or `FURGONETKA_SANDBOX_REFRESH_TOKEN`).
3. Run the live Sandbox suite locally via Docker:
   ```bash
   docker compose run --rm php composer test:sandbox
   ```

## Examples

Runnable examples covering every public SDK function (all 185 REST operations, OAuth2 flows, and the Universal Integration) live in [`examples/`](examples/README.md), with a shared `bootstrap.php` (environment-based secrets, Sandbox by default), best-practice patterns (DTO payloads, async command polling, cleanup in `finally`, typed error handling), and safety guards for destructive calls.

## Documentation

Official Furgonetka.pl API documentation (online):
- REST API: https://furgonetka.pl/api/rest
- OAuth2: https://furgonetka.pl/api/oauth
- Universal E-commerce Integration: https://furgonetka.pl/api/universal-integration-example
- OAuth application management: https://furgonetka.pl/api/aplikacje-oauth

## Changelog

Please see [CHANGELOG](CHANGELOG.md) for more information on what has changed recently.

## License

The MIT License (MIT). Please see [License File](LICENSE) for more information.
