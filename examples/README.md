# Examples

Runnable, best-practice examples covering **every public function** of the SDK
(all 185 REST operations, OAuth2, and the Universal E-commerce Integration).

## Prerequisites

```bash
composer install   # installs dev dependencies used by the examples (nyholm/psr7)
cp .env.sandbox.example .env.sandbox   # then fill in your Sandbox credentials
```

Secrets are read from the environment only (`.env.sandbox` locally — it is
gitignored — or real environment variables in production). Examples default to
the **Sandbox** environment; set `FURGONETKA_ENVIRONMENT=production` only
deliberately.

An optional PSR-18 client such as Guzzle is used when installed
(`composer require guzzlehttp/guzzle`); otherwise the examples fall back to the
minimal cURL client in `examples/support/`.

## Environment variables

Credentials and account context are loaded by `bootstrap.php` from
`.env.sandbox` / `.env.sandbox.local` (real environment variables take
precedence):

- `FURGONETKA_SANDBOX_ACCESS_TOKEN`, `FURGONETKA_SANDBOX_CLIENT_ID`,
  `FURGONETKA_SANDBOX_CLIENT_SECRET`, `FURGONETKA_SANDBOX_REDIRECT_URI`,
  `FURGONETKA_SANDBOX_USERNAME`, `FURGONETKA_SANDBOX_PASSWORD`,
  `FURGONETKA_SANDBOX_REFRESH_TOKEN`,
  `FURGONETKA_SANDBOX_COMPANY_ID`, `FURGONETKA_SANDBOX_APPLICATION_TOKEN`,
  `FURGONETKA_SANDBOX_BASE_URL`, `FURGONETKA_SANDBOX_OAUTH_BASE_URL` — see
  [`.env.sandbox.example`](../.env.sandbox.example) for descriptions.
- Bootstrap alternatives: `FURGONETKA_ACCESS_TOKEN`,
  `FURGONETKA_APPLICATION_TOKEN`, `FURGONETKA_COMPANY_ID`,
  `FURGONETKA_LANGUAGE` (`pl_PL`/`en_GB`), `FURGONETKA_ENVIRONMENT`
  (`sandbox` by default, or `production`).

Example-specific variables (all optional unless noted):

| Variable | Used by | Purpose |
|---|---|---|
| `EXAMPLE_AUTH_CODE` | 01 | one-time authorization code (valid 30 seconds) |
| `EXAMPLE_2FA_CODE` | 01 | TOTP code when the account answers a 2FA challenge |
| `EXAMPLE_PACKAGE_ID` | 04 | **required** — package created by `03-packages.php` |
| `EXAMPLE_SERVICE_ID` | 03, 04 | overrides the resolved courier service id |
| `EXAMPLE_TRACKING_NUMBER` | 04 | tracking number for add-to-tracking command |
| `EXAMPLE_COMPANY_ID` | 05 | target company for `switchCompany` |
| `EXAMPLE_MEMBER_EMAIL` | 05 | member invite e-mail (generated when unset) |
| `EXAMPLE_PARTNER_SUBACCOUNT_EMAIL` | 05 | partner subaccount registration e-mail |
| `EXAMPLE_DPD_FID` | 07 | DPD agreement payload value |
| `EXAMPLE_INPOST_AGREEMENT_ID` | 07 | InPost agreement id (dispatch points) |
| `EXAMPLE_POCZTA_AGREEMENT_ID` | 07 | Poczta agreement id (services/commands) |
| `EXAMPLE_SERVICE_ID_TO_DELETE` | 07 | disposable service agreement to delete (destructive) |
| `EXAMPLE_PUDO_PACKAGE_NO`, `EXAMPLE_PUDO_ACCESS_CODE` | 08 | PUDO package/access probes |
| `EXAMPLE_AUCTION_PACKAGES_ID`, `EXAMPLE_AUCTION_ROOM_ID`, `EXAMPLE_OFFER_ID` | 09 | real auction ids |
| `EXAMPLE_SHOP_DOMAIN` | 11 | shop domain for map clients / return routes |
| `EXAMPLE_ECOMMERCE_CLIENT_UUID` | 11 | existing map client UUID fallback |
| `EXAMPLE_ACCEPT_REGULATIONS` | 12 | must be `true` to actually accept regulations |
| `EXAMPLE_PARTNER_NAME`, `EXAMPLE_PARTNER_EMAIL` | 12 | partner registration command parameters |
| `EXAMPLE_UNIVERSAL_TOKEN` | 13 | shared token for the demo shop (in-process default) |
| `EXAMPLE_UNIVERSAL_BASE_URI` | 13 | real shop base URI for the client demo |
| `EXAMPLE_ALLOW_DESTRUCTIVE` | 05, 10 | must be `true` for destructive calls (logout/account deletion, printer deletion) |

## Running

```bash
php examples/02-client-configuration.php
php examples/15-full-lifecycle.php
```

## Index

| File | Covers |
|---|---|
| `01-oauth.php` | `buildAuthorizationUrl`, `exchangeAuthorizationCode`, `refreshToken`, `passwordGrant`, `verifyTwoFactor`, `clientCredentials` |
| `02-client-configuration.php` | client/config wiring, token providers, immutable `with*` config, resource accessors, `config()`/`transport()` |
| `03-packages.php` | Packages CRUD, pricing, labels, tracking, readdressing/returns, send-to-me, simulation |
| `04-package-commands.php` | all asynchronous `*-command/{uuid}` triplets (order, create, cancel, CSV, documents, pickup, revalidate, tracking, HS codes) |
| `05-account.php` | account reads/writes, members, notifications/webhooks, SSO, company switching (destructive calls are env-guarded) |
| `06-address-book.php` | address-book DTO lifecycle, package templates lifecycle |
| `07-carriers.php` | carrier agreements (all 12 save + 12 get), service commands, InPost dispatch points, Poczta services |
| `08-points-pudo.php` | points map, PUDO inventory/access and all PUDO commands |
| `09-auctions.php` | auction details, discussion, offers, ratings, opinions |
| `10-files-printing.php` | multipart uploads, file import, printers |
| `11-ecommerce.php` | ecommerce map clients, return routes, parcel-locker applications |
| `12-payments-regulations-partner.php` | payment channels/create/status, regulations, partner registration |
| `13-universal-integration.php` | shop-side handler + PSR-7 router, and the integration client |
| `14-errors-and-rate-limits.php` | typed exceptions, validation errors, rate-limit handling, `ApiResponse` helpers |
| `15-full-lifecycle.php` | recommended end-to-end flow: price → create → order → label → tracking → cleanup |

## Safety notes

- Examples mutate the Sandbox account (address book, templates, package
  commands, settings probes). Use a throwaway Sandbox account only.
- Destructive account endpoints (`deleteSessions`, `logout`, `deleteAccount`)
  run only with `EXAMPLE_ALLOW_DESTRUCTIVE=true`.
- Never commit `.env.sandbox` — it is covered by `.gitignore`.
