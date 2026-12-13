# Changelog

All notable changes to `kwarcek/furgonetka-api` will be documented in this file.

## [Unreleased]

### Added
- Runnable `examples/` directory covering every public SDK function (185 REST operations, OAuth2, Universal Integration) with a shared bootstrap, endpoint index, and best-practice patterns.
- Live Sandbox endpoint sweep (`tests/Sandbox`, 37 tests) that touches all 185 REST operations against `https://api.sandbox.furgonetka.pl`, with destructive account endpoints behind an explicit opt-in flag.
- Typed REST request DTOs under `src/Dto/` mirroring the official OpenAPI request schemas: `CreatePackageRequest`, `UpdatePackageRequest`, `CalculatePriceRequest`, `OrderCommandRequest`, `PackageAddress`, `Parcel`, `PackageReference`, `LabelOptions`, `AddressBookEntryRequest`, `Coordinates`, `PointsLocation`, `PointsFilter`, `PointsMapRequest`, plus the `PackageType` enum.
- All REST resource methods now accept `array|JsonSerializable` payloads (plain arrays remain fully supported), including nested serialization in query strings and multipart fields.
- Framework-agnostic PHP 8.4+ SDK built on PSR-7, PSR-17, and PSR-18 interfaces.
- Complete implementation of all **185 official Furgonetka.pl REST API operations** across all 16 active API resource groups (`AccountResource`, `PartnerResource`, `CarriersResource`, `PackagesResource`, `ConfigurationResource`, `AuctionsResource`, `PudoResource`, `ParcelLockersResource`, `QueueResource`, `EcommerceMapResource`, `EcommerceReturnsResource`, `FilesResource`, `PointsResource`, `PrintingResource`, `RegulationsResource`, `PaymentsResource`).
- Complete OAuth2 client (`OAuthClient`) supporting `authorization_code`, `refresh_token`, `password` (including `/oauth/2fa` two-factor authentication challenge), and `client_credentials` grants.
- Complete Universal E-commerce Integration module (`UniversalIntegrationClient`, `UniversalIntegrationRouter`, `UniversalIntegrationHandlerInterface`, and all 11 official OpenAPI 1.0.0 DTOs).
- Support for `application/vnd.furgonetka.v1+json`, `application/vnd.furgonetka.v2+json`, `multipart/form-data`, binary PDF/PNG/ZPL/EPL responses, `X-Company-Id`, `X-Language`, `x-application-token`, `ReturnsSummarySignature` HMAC-SHA256, rate-limit headers (`RateLimitInfo`), and typed exceptions.
- Docker PHP 8.4 + PCOV setup and full QA suite (`friendsofphp/php-cs-fixer`, `squizlabs/php_codesniffer`, `rector/rector`, `phpstan/phpstan` level `max`, `phpunit/phpunit` Unit & Integration test suites).
