<?php

declare(strict_types=1);

namespace Kwarcek\FurgonetkaApi\Tests\Integration;

use Kwarcek\FurgonetkaApi\Config\Environment;
use Kwarcek\FurgonetkaApi\Config\FurgonetkaConfig;
use Kwarcek\FurgonetkaApi\Enum\ApiVersion;
use Kwarcek\FurgonetkaApi\Enum\AuctionOpinionType;
use Kwarcek\FurgonetkaApi\Enum\BalanceEffect;
use Kwarcek\FurgonetkaApi\Enum\BalanceProduct;
use Kwarcek\FurgonetkaApi\Enum\LabelPageFormat;
use Kwarcek\FurgonetkaApi\Enum\PackageDetailsType;
use Kwarcek\FurgonetkaApi\Enum\PackageListType;
use Kwarcek\FurgonetkaApi\Enum\RegulationsType;
use Kwarcek\FurgonetkaApi\Enum\StatementPlace;
use Kwarcek\FurgonetkaApi\FurgonetkaClient;
use Kwarcek\FurgonetkaApi\Http\MultipartFile;
use Kwarcek\FurgonetkaApi\Tests\Support\MockHttpClient;
use Nyholm\Psr7\Factory\Psr17Factory;
use PHPUnit\Framework\Attributes\IgnoreDeprecations;
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\RequestInterface;
use ReflectionClass;
use ReflectionMethod;

final class RestOpenApiContractTest extends TestCase
{
    /** @var list<string> */
    private const array OFFICIAL_OPERATIONS = [
        'DELETE /account',
        'DELETE /account/address-book',
        'DELETE /account/mass-packages-templates',
        'DELETE /account/members/invite',
        'DELETE /account/package-templates/{template_id}',
        'DELETE /account/printers',
        'DELETE /account/service-delete/{service_id}',
        'DELETE /account/sessions',
        'DELETE /add-package-to-tracking-command/{uuid}',
        'DELETE /box/point/packages/dispatch/{uuid}',
        'DELETE /cancel-command/{uuid}',
        'DELETE /create-package-command/{uuid}',
        'DELETE /csv-command/{uuid}',
        'DELETE /documents-command/{uuid}',
        'DELETE /generic-command/{uuid}',
        'DELETE /order-commands/{uuid}',
        'DELETE /packages',
        'DELETE /packages/file/import',
        'DELETE /packages/readdressing/{uuid}',
        'DELETE /packages/{package_id}',
        'DELETE /pickup-commands/{uuid}',
        'DELETE /revalidate-command/{uuid}',
        'GET /account/address-book',
        'GET /account/address-book/{id}',
        'GET /account/balance',
        'GET /account/companies',
        'GET /account/email-check-blacklist/{email}',
        'GET /account/members',
        'GET /account/notifications',
        'GET /account/package-templates',
        'GET /account/planned-pricelist-changes',
        'GET /account/printers',
        'GET /account/register-sso/salesbar/{uuid}',
        'GET /account/register/{partner}/{uuid}',
        'GET /account/service-command/{uuid}',
        'GET /account/service/ambro-express/{service_id}',
        'GET /account/service/dhl/{service_id}',
        'GET /account/service/dpd/{service_id}',
        'GET /account/service/fedex/{service_id}',
        'GET /account/service/gls/{service_id}',
        'GET /account/service/inpost/{service_id}',
        'GET /account/service/orlen/{service_id}',
        'GET /account/service/poczta/{service_id}',
        'GET /account/service/spx/{service_id}',
        'GET /account/service/swiatprzesylek/{service_id}',
        'GET /account/service/ups/{service_id}',
        'GET /account/service/wza/{service_id}',
        'GET /account/services',
        'GET /account/services-agreements',
        'GET /account/services-agreements/inpost/dispatch-points-sync/{uuid}',
        'GET /account/services-agreements/inpost/{agreementId}/dispatch-points',
        'GET /account/services-agreements/poczta/post-offices-command/{uuid}',
        'GET /account/services-agreements/poczta/refresh-services-command/{uuid}',
        'GET /account/services-agreements/poczta/{agreementId}/services',
        'GET /account/settings/advanced',
        'GET /account/settings/notification/general',
        'GET /account/settings/notification/shipping',
        'GET /account/settings/notification/webhook',
        'GET /account/settings/notification/webhook/check-command/{uuid}',
        'GET /account/settings/notification/webhook/logs',
        'GET /account/settings/notification/webhook/resend-command/{uuid}',
        'GET /add-package-to-tracking-command/{uuid}',
        'GET /auctions/user-opinions/{company_id}',
        'GET /auctions/{packages_id}',
        'GET /auctions/{packages_id}/discussions/{room_id}',
        'GET /box/point/inventory/list',
        'GET /box/point/packages/access-code/{accessCode}',
        'GET /box/point/packages/dispatch/{uuid}',
        'GET /box/point/packages/{package_no}/client-reject/{uuid}',
        'GET /box/point/packages/{package_no}/collection/{uuid}',
        'GET /box/point/packages/{package_no}/resend-dispatch-access-code/{uuid}',
        'GET /box/point/packages/{package_no}/return/{uuid}',
        'GET /box/point/packages/{uuid}',
        'GET /box/point/training-mode/{uuid}',
        'GET /box/print-documents/{uuid}',
        'GET /cancel-command/{uuid}',
        'GET /configuration/allowed-countries',
        'GET /configuration/dictionary',
        'GET /configuration/services-statements',
        'GET /configuration/statements',
        'GET /create-package-command/{uuid}',
        'GET /csv-command/{uuid}',
        'GET /documents-command/{uuid}',
        'GET /ecommerce/map/clients',
        'GET /file-command',
        'GET /order-commands/{uuid}',
        'GET /packages',
        'GET /packages/duty/hs-codes-autocomplete-command/{uuid}',
        'GET /packages/file/import',
        'GET /packages/readdressing/{uuid}',
        'GET /packages/regulations',
        'GET /packages/send-to-me-link/qr/{sendToMeData}',
        'GET /packages/{package_id}',
        'GET /packages/{package_id}/label',
        'GET /packages/{package_id}/tracking',
        'GET /payments/channels',
        'GET /payments/{payment_id}/status',
        'GET /pickup-commands/{uuid}',
        'GET /regulations',
        'GET /regulations/payments',
        'GET /revalidate-command/{uuid}',
        'GET /zwrot-zakupow/{shopDomain}',
        'PATCH /ecommerce/map/clients/{uuid}',
        'POST /account/address-book',
        'POST /account/address-book/validate',
        'POST /account/logout',
        'POST /account/members/invite',
        'POST /account/members/permissions',
        'POST /account/package-templates',
        'POST /account/register-partner-subaccount',
        'POST /account/settings/advanced',
        'POST /account/settings/notification',
        'POST /account/switch-company',
        'POST /auctions/extend/{packages_id}',
        'POST /auctions/{packages_id}/discussions/{room_id}/entry',
        'POST /auctions/{packages_id}/rate',
        'POST /ecommerce/map/clients',
        'POST /ecommerce/map/clients/{uuid}/action/deactivate',
        'POST /ecommerce/map/clients/{uuid}/action/regenerate-key',
        'POST /file-command/{uuid}',
        'POST /packages',
        'POST /packages/add-to-tracking',
        'POST /packages/calculate-price',
        'POST /packages/mark-as-cancelled',
        'POST /packages/pickup-date-proposals',
        'POST /packages/protocol',
        'POST /packages/readdressing/calculate-price',
        'POST /packages/return/calculate-price',
        'POST /packages/send-email',
        'POST /packages/send-to-me-link',
        'POST /packages/validate',
        'POST /parcel-locker-application',
        'POST /points/map',
        'POST /regulations',
        'PUT /account/address-book/{id}',
        'PUT /account/package-templates/{template_id}',
        'PUT /account/register-sso/salesbar/{uuid}',
        'PUT /account/register-sso/wza/{uuid}',
        'PUT /account/register/{partner}/{uuid}',
        'PUT /account/service-command/ambro-express/{uuid}',
        'PUT /account/service-command/dhl/{uuid}',
        'PUT /account/service-command/dpd/{uuid}',
        'PUT /account/service-command/fedex/{uuid}',
        'PUT /account/service-command/gls/{uuid}',
        'PUT /account/service-command/inpost/{uuid}',
        'PUT /account/service-command/orlen/{uuid}',
        'PUT /account/service-command/poczta/{uuid}',
        'PUT /account/service-command/spx/{uuid}',
        'PUT /account/service-command/swiatprzesylek/{uuid}',
        'PUT /account/service-command/ups/{uuid}',
        'PUT /account/service-command/wza/{uuid}',
        'PUT /account/services-agreements/inpost/dispatch-points-sync/{uuid}',
        'PUT /account/services-agreements/poczta/post-offices-command/{uuid}',
        'PUT /account/services-agreements/poczta/refresh-services-command/{uuid}',
        'PUT /account/settings/notification/webhook/check-command/{uuid}',
        'PUT /account/settings/notification/webhook/resend-command/{uuid}',
        'PUT /account/settings/printing',
        'PUT /add-package-to-tracking-command/{uuid}',
        'PUT /auctions/offers/{offer_id}',
        'PUT /box/point/packages/dispatch/{uuid}',
        'PUT /box/point/packages/reasons/add',
        'PUT /box/point/packages/{package_no}/archive',
        'PUT /box/point/packages/{package_no}/client-reject/{uuid}',
        'PUT /box/point/packages/{package_no}/collection/{uuid}',
        'PUT /box/point/packages/{package_no}/resend-dispatch-access-code/{uuid}',
        'PUT /box/point/packages/{package_no}/return/{uuid}',
        'PUT /box/point/packages/{uuid}',
        'PUT /box/point/training-mode/{uuid}',
        'PUT /box/print-documents/{uuid}',
        'PUT /cancel-command/{uuid}',
        'PUT /create-package-command/{uuid}',
        'PUT /csv-command/{uuid}',
        'PUT /documents-command/{uuid}',
        'PUT /order-commands/{uuid}',
        'PUT /packages/duty/hs-codes-autocomplete-command/{uuid}',
        'PUT /packages/edit-tracked-package/{package_id}',
        'PUT /packages/file/import',
        'PUT /packages/print-documents-using-application/{uuid}',
        'PUT /packages/readdressing/{uuid}',
        'PUT /packages/return/{uuid}',
        'PUT /packages/tracking/simulate',
        'PUT /packages/{id}',
        'PUT /payments/create',
        'PUT /pickup-commands/{uuid}',
        'PUT /revalidate-command/{uuid}',
    ];
    #[IgnoreDeprecations]
    public function testEverySingleOfficialRestEndpointIsImplementedAndVerifiedAgainstOpenApiSpec(): void
    {
        $officialOperationKeys = self::OFFICIAL_OPERATIONS;

        self::assertCount(185, $officialOperationKeys);

        $mock = new MockHttpClient();
        $psr17 = new Psr17Factory();
        $config = new FurgonetkaConfig(
            environment: Environment::Sandbox,
            accessToken: 'user-jwt-token',
            applicationToken: 'app-x-token',
            companyId: 321,
        );
        $client = new FurgonetkaClient($mock, $psr17, $psr17, $config);

        self::assertSame($config, $client->config());
        self::assertSame($config, $client->transport()->config());
        $reconfigured = $client->withConfig($config->withCompanyId(654));
        self::assertSame('654', $reconfigured->config()->companyIdHeader());

        $uuid = '11111111-2222-3333-4444-555555555555';

        /**
         * @var list<array{0: string, 1: callable(): mixed}> $calls
         */
        $calls = [
            ['DELETE /account', static fn (): \Kwarcek\FurgonetkaApi\Http\ApiResponse => $client->account()->deleteAccount()],
            ['GET /account/notifications', static fn (): \Kwarcek\FurgonetkaApi\Http\ApiResponse => $client->account()->getNotifications()],
            ['DELETE /account/sessions', static fn (): \Kwarcek\FurgonetkaApi\Http\ApiResponse => $client->account()->deleteSessions(['mode' => 'all_without_current'])],
            ['GET /account/address-book', static fn (): \Kwarcek\FurgonetkaApi\Http\ApiResponse => $client->account()->getAddressBook(1, 'Jan', [1, 2], false)],
            ['POST /account/address-book', static fn (): \Kwarcek\FurgonetkaApi\Http\ApiResponse => $client->account()->addAddressBookEntry(['name' => 'Jan'])],
            ['DELETE /account/address-book', static fn (): \Kwarcek\FurgonetkaApi\Http\ApiResponse => $client->account()->deleteAddressBookEntries(['ids' => [1]])],
            ['GET /account/address-book/{id}', static fn (): \Kwarcek\FurgonetkaApi\Http\ApiResponse => $client->account()->getAddressBookEntry(10)],
            ['PUT /account/address-book/{id}', static fn (): \Kwarcek\FurgonetkaApi\Http\ApiResponse => $client->account()->updateAddressBookEntry(10, ['name' => 'Anna'])],
            ['POST /account/address-book/validate', static fn (): \Kwarcek\FurgonetkaApi\Http\ApiResponse => $client->account()->validateAddressBookEntry(['postcode' => '80-300'])],
            ['GET /account/settings/advanced', static fn (): \Kwarcek\FurgonetkaApi\Http\ApiResponse => $client->account()->getAdvancedSettings(ApiVersion::V2)],
            ['POST /account/settings/advanced', static fn (): \Kwarcek\FurgonetkaApi\Http\ApiResponse => $client->account()->saveAdvancedSettings(['auto_order' => false])],
            ['GET /account/balance', static fn (): \Kwarcek\FurgonetkaApi\Http\ApiResponse => $client->account()->getBalance(1, 50, 20, BalanceEffect::Minus, '2026-01-01', '2026-12-01', BalanceProduct::CourierServices)],
            ['GET /account/companies', static fn (): \Kwarcek\FurgonetkaApi\Http\ApiResponse => $client->account()->getCompanies()],
            ['GET /account/email-check-blacklist/{email}', static fn (): \Kwarcek\FurgonetkaApi\Http\ApiResponse => $client->account()->checkEmailBlacklist('test+1@example.com')],
            ['POST /account/logout', static fn (): \Kwarcek\FurgonetkaApi\Http\ApiResponse => $client->account()->logout()],
            ['POST /account/members/permissions', static fn (): \Kwarcek\FurgonetkaApi\Http\ApiResponse => $client->account()->updateMembersPermissions(['emails' => ['member@example.com'], 'operationType' => 'add'])],
            ['POST /account/members/invite', static fn (): \Kwarcek\FurgonetkaApi\Http\ApiResponse => $client->account()->inviteMember(['emails' => ['member@example.com']])],
            ['DELETE /account/members/invite', static fn (): \Kwarcek\FurgonetkaApi\Http\ApiResponse => $client->account()->cancelMemberInvite(['emails' => ['member@example.com']])],
            ['GET /account/members', static fn (): \Kwarcek\FurgonetkaApi\Http\ApiResponse => $client->account()->getMembers()],
            ['GET /account/settings/notification/general', static fn (): \Kwarcek\FurgonetkaApi\Http\ApiResponse => $client->account()->getGeneralNotificationSettings()],
            ['POST /account/settings/notification', static fn (): \Kwarcek\FurgonetkaApi\Http\ApiResponse => $client->account()->saveNotificationSettings(['orderNotifications' => [], 'trackingNotifications' => []])],
            ['GET /account/settings/notification/shipping', static fn (): \Kwarcek\FurgonetkaApi\Http\ApiResponse => $client->account()->getShippingNotificationSettings()],
            ['GET /account/settings/notification/webhook', static fn (): \Kwarcek\FurgonetkaApi\Http\ApiResponse => $client->account()->getWebhookNotificationSettings()],
            ['GET /account/settings/notification/webhook/logs', static fn (): \Kwarcek\FurgonetkaApi\Http\ApiResponse => $client->account()->getWebhookLogs(100, '2026-12-01T10:00:00')],
            ['GET /account/settings/notification/webhook/resend-command/{uuid}', static fn (): \Kwarcek\FurgonetkaApi\Http\ApiResponse => $client->account()->getWebhookResendCommand($uuid)],
            ['PUT /account/settings/notification/webhook/resend-command/{uuid}', static fn (): \Kwarcek\FurgonetkaApi\Http\ApiResponse => $client->account()->resendWebhookCommand($uuid, ['id' => 1])],
            ['GET /account/settings/notification/webhook/check-command/{uuid}', static fn (): \Kwarcek\FurgonetkaApi\Http\ApiResponse => $client->account()->getWebhookCheckCommand($uuid)],
            ['PUT /account/settings/notification/webhook/check-command/{uuid}', static fn (): \Kwarcek\FurgonetkaApi\Http\ApiResponse => $client->account()->checkWebhookCommand($uuid, ['webhookUrl' => 'https://shop.pl/hook', 'webhookToken' => 'probe', 'webhookFormat' => 'json'])],
            ['GET /account/package-templates', static fn (): \Kwarcek\FurgonetkaApi\Http\ApiResponse => $client->account()->getPackageTemplates(1, 'box', [1, 2])],
            ['POST /account/package-templates', static fn (): \Kwarcek\FurgonetkaApi\Http\ApiResponse => $client->account()->addPackageTemplate(['name' => 'Box S'])],
            ['GET /account/planned-pricelist-changes', static fn (): \Kwarcek\FurgonetkaApi\Http\ApiResponse => $client->account()->getPlannedPricelistChanges()],
            ['PUT /account/settings/printing', static fn (): \Kwarcek\FurgonetkaApi\Http\ApiResponse => $client->account()->savePrintingSettings(['page_format' => 'A6', 'file_format' => 'pdf'])],
            ['POST /account/register-partner-subaccount', static fn (): \Kwarcek\FurgonetkaApi\Http\ApiResponse => $client->account()->registerPartnerSubaccount(['email' => 'sub@example.com', 'partner' => 'sandbox'])],
            ['GET /account/register-sso/salesbar/{uuid}', static fn (): \Kwarcek\FurgonetkaApi\Http\ApiResponse => $client->account()->getRegisterSsoSalesbarCommand($uuid)],
            ['PUT /account/register-sso/salesbar/{uuid}', static fn (): \Kwarcek\FurgonetkaApi\Http\ApiResponse => $client->account()->registerSsoSalesbarCommand($uuid, ['id' => '1', 'access_token' => 't'])],
            ['PUT /account/register-sso/wza/{uuid}', static fn (): \Kwarcek\FurgonetkaApi\Http\ApiResponse => $client->account()->registerSsoWzaCommand($uuid, ['id' => 1, 'access_token' => 't', 'expires' => '2026-12-31T00:00:00+00:00', 'refresh_token' => 'r'])],
            ['GET /account/services-agreements', static fn (): \Kwarcek\FurgonetkaApi\Http\ApiResponse => $client->account()->getServicesAgreements()],
            ['GET /account/services', static fn (): \Kwarcek\FurgonetkaApi\Http\ApiResponse => $client->account()->getServices()],
            ['POST /account/switch-company', static fn (): \Kwarcek\FurgonetkaApi\Http\ApiResponse => $client->account()->switchCompany(['company_id' => 99])],
            ['PUT /account/package-templates/{template_id}', static fn (): \Kwarcek\FurgonetkaApi\Http\ApiResponse => $client->account()->updatePackageTemplate(5, ['name' => 'Box M'])],
            ['DELETE /account/package-templates/{template_id}', static fn (): \Kwarcek\FurgonetkaApi\Http\ApiResponse => $client->account()->deletePackageTemplate(5)],
            ['DELETE /account/mass-packages-templates', static fn (): \Kwarcek\FurgonetkaApi\Http\ApiResponse => $client->account()->deleteMassPackageTemplates(['templates_ids' => [5]])],

            ['GET /account/register/{partner}/{uuid}', static fn (): \Kwarcek\FurgonetkaApi\Http\ApiResponse => $client->partner()->getRegisterPartnerCommand('partner-x', $uuid)],
            ['PUT /account/register/{partner}/{uuid}', static fn (): \Kwarcek\FurgonetkaApi\Http\ApiResponse => $client->partner()->registerPartnerCommand('partner-x', $uuid, ['email' => 'p@example.com', 'identifier' => 'id-1'])],

            ['PUT /account/service-command/ambro-express/{uuid}', static fn (): \Kwarcek\FurgonetkaApi\Http\ApiResponse => $client->carriers()->saveAmbroExpressAgreement($uuid, ['login' => 'a'])],
            ['PUT /account/service-command/dhl/{uuid}', static fn (): \Kwarcek\FurgonetkaApi\Http\ApiResponse => $client->carriers()->saveDhlAgreement($uuid, ['sap' => '1'])],
            ['PUT /account/service-command/dpd/{uuid}', static fn (): \Kwarcek\FurgonetkaApi\Http\ApiResponse => $client->carriers()->saveDpdAgreement($uuid, ['fid' => '1'])],
            ['PUT /account/service-command/fedex/{uuid}', static fn (): \Kwarcek\FurgonetkaApi\Http\ApiResponse => $client->carriers()->saveFedexAgreement($uuid, ['key' => '1'])],
            ['PUT /account/service-command/gls/{uuid}', static fn (): \Kwarcek\FurgonetkaApi\Http\ApiResponse => $client->carriers()->saveGlsAgreement($uuid, ['user' => '1'])],
            ['PUT /account/service-command/inpost/{uuid}', static fn (): \Kwarcek\FurgonetkaApi\Http\ApiResponse => $client->carriers()->saveInpostAgreement($uuid, ['org_id' => '1'])],
            ['PUT /account/service-command/orlen/{uuid}', static fn (): \Kwarcek\FurgonetkaApi\Http\ApiResponse => $client->carriers()->saveOrlenAgreement($uuid, ['id' => '1'])],
            ['PUT /account/service-command/poczta/{uuid}', static fn (): \Kwarcek\FurgonetkaApi\Http\ApiResponse => $client->carriers()->savePocztaAgreement($uuid, ['login' => '1'])],
            ['PUT /account/service-command/spx/{uuid}', static fn (): \Kwarcek\FurgonetkaApi\Http\ApiResponse => $client->carriers()->saveSpxAgreement($uuid, ['token' => '1'])],
            ['PUT /account/service-command/swiatprzesylek/{uuid}', static fn (): \Kwarcek\FurgonetkaApi\Http\ApiResponse => $client->carriers()->saveSwiatPrzesylekAgreement($uuid, ['key' => '1'])],
            ['PUT /account/service-command/ups/{uuid}', static fn (): \Kwarcek\FurgonetkaApi\Http\ApiResponse => $client->carriers()->saveUpsAgreement($uuid, ['account' => '1'])],
            ['PUT /account/service-command/wza/{uuid}', static fn (): \Kwarcek\FurgonetkaApi\Http\ApiResponse => $client->carriers()->saveWzaAgreement($uuid, ['name' => '1'])],
            ['GET /account/service-command/{uuid}', static fn (): \Kwarcek\FurgonetkaApi\Http\ApiResponse => $client->carriers()->getServiceCommand($uuid)],
            ['GET /account/services-agreements/inpost/{agreementId}/dispatch-points', static fn (): \Kwarcek\FurgonetkaApi\Http\ApiResponse => $client->carriers()->getInpostDispatchPoints(12)],
            ['GET /account/services-agreements/inpost/dispatch-points-sync/{uuid}', static fn (): \Kwarcek\FurgonetkaApi\Http\ApiResponse => $client->carriers()->getInpostDispatchPointsSyncCommand($uuid)],
            ['PUT /account/services-agreements/inpost/dispatch-points-sync/{uuid}', static fn (): \Kwarcek\FurgonetkaApi\Http\ApiResponse => $client->carriers()->syncInpostDispatchPointsCommand($uuid, ['agreementId' => 12])],
            ['GET /account/services-agreements/poczta/post-offices-command/{uuid}', static fn (): \Kwarcek\FurgonetkaApi\Http\ApiResponse => $client->carriers()->getPocztaPostOfficesCommand($uuid)],
            ['PUT /account/services-agreements/poczta/post-offices-command/{uuid}', static fn (): \Kwarcek\FurgonetkaApi\Http\ApiResponse => $client->carriers()->fetchPocztaPostOfficesCommand($uuid, ['email' => 'poczta@example.com', 'password' => 'secret'])],
            ['GET /account/services-agreements/poczta/refresh-services-command/{uuid}', static fn (): \Kwarcek\FurgonetkaApi\Http\ApiResponse => $client->carriers()->getPocztaRefreshServicesCommand($uuid)],
            ['PUT /account/services-agreements/poczta/refresh-services-command/{uuid}', static fn (): \Kwarcek\FurgonetkaApi\Http\ApiResponse => $client->carriers()->refreshPocztaServicesCommand($uuid, ['agreementId' => 14])],
            ['GET /account/services-agreements/poczta/{agreementId}/services', static fn (): \Kwarcek\FurgonetkaApi\Http\ApiResponse => $client->carriers()->getPocztaServices(14)],
            ['DELETE /account/service-delete/{service_id}', static fn (): \Kwarcek\FurgonetkaApi\Http\ApiResponse => $client->carriers()->deleteServiceAgreement(99)],
            ['GET /account/service/ambro-express/{service_id}', static fn (): \Kwarcek\FurgonetkaApi\Http\ApiResponse => $client->carriers()->getAmbroExpressAgreement(99)],
            ['GET /account/service/dhl/{service_id}', static fn (): \Kwarcek\FurgonetkaApi\Http\ApiResponse => $client->carriers()->getDhlAgreement(99)],
            ['GET /account/service/dpd/{service_id}', static fn (): \Kwarcek\FurgonetkaApi\Http\ApiResponse => $client->carriers()->getDpdAgreement(99)],
            ['GET /account/service/fedex/{service_id}', static fn (): \Kwarcek\FurgonetkaApi\Http\ApiResponse => $client->carriers()->getFedexAgreement(99)],
            ['GET /account/service/gls/{service_id}', static fn (): \Kwarcek\FurgonetkaApi\Http\ApiResponse => $client->carriers()->getGlsAgreement(99)],
            ['GET /account/service/inpost/{service_id}', static fn (): \Kwarcek\FurgonetkaApi\Http\ApiResponse => $client->carriers()->getInpostAgreement(99)],
            ['GET /account/service/orlen/{service_id}', static fn (): \Kwarcek\FurgonetkaApi\Http\ApiResponse => $client->carriers()->getOrlenAgreement(99)],
            ['GET /account/service/poczta/{service_id}', static fn (): \Kwarcek\FurgonetkaApi\Http\ApiResponse => $client->carriers()->getPocztaAgreement(99)],
            ['GET /account/service/spx/{service_id}', static fn (): \Kwarcek\FurgonetkaApi\Http\ApiResponse => $client->carriers()->getSpxAgreement(99)],
            ['GET /account/service/swiatprzesylek/{service_id}', static fn (): \Kwarcek\FurgonetkaApi\Http\ApiResponse => $client->carriers()->getSwiatPrzesylekAgreement(99)],
            ['GET /account/service/ups/{service_id}', static fn (): \Kwarcek\FurgonetkaApi\Http\ApiResponse => $client->carriers()->getUpsAgreement(99)],
            ['GET /account/service/wza/{service_id}', static fn (): \Kwarcek\FurgonetkaApi\Http\ApiResponse => $client->carriers()->getWzaAgreement(99)],

            ['GET /order-commands/{uuid}', static fn (): \Kwarcek\FurgonetkaApi\Http\ApiResponse => $client->packages()->getOrderCommand($uuid)],
            ['PUT /order-commands/{uuid}', static fn (): \Kwarcek\FurgonetkaApi\Http\ApiResponse => $client->packages()->putOrderCommand($uuid, ['packages' => [['id' => 1]]])],
            ['DELETE /order-commands/{uuid}', static fn (): \Kwarcek\FurgonetkaApi\Http\ApiResponse => $client->packages()->cancelOrderCommand($uuid)],
            ['GET /add-package-to-tracking-command/{uuid}', static fn (): \Kwarcek\FurgonetkaApi\Http\ApiResponse => $client->packages()->getAddPackageToTrackingCommand($uuid)],
            ['PUT /add-package-to-tracking-command/{uuid}', static fn (): \Kwarcek\FurgonetkaApi\Http\ApiResponse => $client->packages()->putAddPackageToTrackingCommand($uuid, ['package_no' => '123'])],
            ['DELETE /add-package-to-tracking-command/{uuid}', static fn (): \Kwarcek\FurgonetkaApi\Http\ApiResponse => $client->packages()->cancelAddPackageToTrackingCommand($uuid)],
            ['GET /cancel-command/{uuid}', static fn (): \Kwarcek\FurgonetkaApi\Http\ApiResponse => $client->packages()->getCancelCommand($uuid)],
            ['PUT /cancel-command/{uuid}', static fn (): \Kwarcek\FurgonetkaApi\Http\ApiResponse => $client->packages()->putCancelCommand($uuid, ['packages' => [['id' => 1]]])],
            ['DELETE /cancel-command/{uuid}', static fn (): \Kwarcek\FurgonetkaApi\Http\ApiResponse => $client->packages()->cancelCancelCommand($uuid)],
            ['GET /create-package-command/{uuid}', static fn (): \Kwarcek\FurgonetkaApi\Http\ApiResponse => $client->packages()->getCreatePackageCommand($uuid)],
            ['PUT /create-package-command/{uuid}', static fn (): \Kwarcek\FurgonetkaApi\Http\ApiResponse => $client->packages()->putCreatePackageCommand($uuid, ['service_id' => 1], ApiVersion::V2)],
            ['DELETE /create-package-command/{uuid}', static fn (): \Kwarcek\FurgonetkaApi\Http\ApiResponse => $client->packages()->cancelCreatePackageCommand($uuid)],
            ['GET /csv-command/{uuid}', static fn (): \Kwarcek\FurgonetkaApi\Http\ApiResponse => $client->packages()->getCsvCommand($uuid)],
            ['PUT /csv-command/{uuid}', static fn (): \Kwarcek\FurgonetkaApi\Http\ApiResponse => $client->packages()->putCsvCommand($uuid, ['range' => 'today'])],
            ['DELETE /csv-command/{uuid}', static fn (): \Kwarcek\FurgonetkaApi\Http\ApiResponse => $client->packages()->cancelCsvCommand($uuid)],
            ['GET /documents-command/{uuid}', static fn (): \Kwarcek\FurgonetkaApi\Http\ApiResponse => $client->packages()->getDocumentsCommand($uuid)],
            ['PUT /documents-command/{uuid}', static fn (): \Kwarcek\FurgonetkaApi\Http\ApiResponse => $client->packages()->putDocumentsCommand($uuid, ['packages' => [['id' => 1]], 'documents_types' => ['labels']])],
            ['DELETE /documents-command/{uuid}', static fn (): \Kwarcek\FurgonetkaApi\Http\ApiResponse => $client->packages()->cancelDocumentsCommand($uuid)],
            ['GET /pickup-commands/{uuid}', static fn (): \Kwarcek\FurgonetkaApi\Http\ApiResponse => $client->packages()->getPickupCommand($uuid)],
            ['PUT /pickup-commands/{uuid}', static fn (): \Kwarcek\FurgonetkaApi\Http\ApiResponse => $client->packages()->putPickupCommand($uuid, ['packages' => [['id' => 1]]])],
            ['DELETE /pickup-commands/{uuid}', static fn (): \Kwarcek\FurgonetkaApi\Http\ApiResponse => $client->packages()->cancelPickupCommand($uuid)],
            ['GET /packages/readdressing/{uuid}', static fn (): \Kwarcek\FurgonetkaApi\Http\ApiResponse => $client->packages()->getReaddressingCommand($uuid)],
            ['PUT /packages/readdressing/{uuid}', static fn (): \Kwarcek\FurgonetkaApi\Http\ApiResponse => $client->packages()->putReaddressingCommand($uuid, ['packageId' => '1', 'service' => 'dpd', 'receiver' => ['city' => 'Warszawa']])],
            ['DELETE /packages/readdressing/{uuid}', static fn (): \Kwarcek\FurgonetkaApi\Http\ApiResponse => $client->packages()->cancelReaddressingCommand($uuid)],
            ['GET /revalidate-command/{uuid}', static fn (): \Kwarcek\FurgonetkaApi\Http\ApiResponse => $client->packages()->getRevalidateCommand($uuid)],
            ['PUT /revalidate-command/{uuid}', static fn (): \Kwarcek\FurgonetkaApi\Http\ApiResponse => $client->packages()->putRevalidateCommand($uuid, ['packages' => [['id' => 1]]])],
            ['DELETE /revalidate-command/{uuid}', static fn (): \Kwarcek\FurgonetkaApi\Http\ApiResponse => $client->packages()->cancelRevalidateCommand($uuid)],
            ['GET /packages', static fn (): \Kwarcek\FurgonetkaApi\Http\ApiResponse => $client->packages()->listPackages(10, 100, PackageListType::Sent, 'DPD', ['interval' => 'today'])],
            ['POST /packages', static fn (): \Kwarcek\FurgonetkaApi\Http\ApiResponse => $client->packages()->createPackage(['service_id' => 1], ApiVersion::V2)],
            ['DELETE /packages', static fn (): \Kwarcek\FurgonetkaApi\Http\ApiResponse => $client->packages()->deletePackages(['packages' => [['id' => 1], ['id' => 2]]])],
            ['POST /packages/add-to-tracking', static fn (): \Kwarcek\FurgonetkaApi\Http\ApiResponse => $client->packages()->addPackageToTracking(['package_no' => '123', 'service' => 'dpd'])],
            ['POST /packages/calculate-price', static fn (): \Kwarcek\FurgonetkaApi\Http\ApiResponse => $client->packages()->calculatePrice(['package' => []], ApiVersion::V2)],
            ['PUT /packages/{id}', static fn (): \Kwarcek\FurgonetkaApi\Http\ApiResponse => $client->packages()->updatePackage(555, ['user_reference_number' => 'REF-1'], ApiVersion::V2)],
            ['PUT /packages/edit-tracked-package/{package_id}', static fn (): \Kwarcek\FurgonetkaApi\Http\ApiResponse => $client->packages()->editTrackedPackage(555, ['name' => 'Test'])],
            ['GET /packages/duty/hs-codes-autocomplete-command/{uuid}', static fn (): \Kwarcek\FurgonetkaApi\Http\ApiResponse => $client->packages()->getHsCodesAutocompleteCommand($uuid)],
            ['PUT /packages/duty/hs-codes-autocomplete-command/{uuid}', static fn (): \Kwarcek\FurgonetkaApi\Http\ApiResponse => $client->packages()->putHsCodesAutocompleteCommand($uuid, ['service' => 'meest'])],
            ['POST /packages/mark-as-cancelled', static fn (): \Kwarcek\FurgonetkaApi\Http\ApiResponse => $client->packages()->markAsCancelled(['packages' => [['id' => 555]]])],
            ['GET /packages/{package_id}', static fn (): \Kwarcek\FurgonetkaApi\Http\ApiResponse => $client->packages()->getPackage(555, true, PackageDetailsType::Sent)],
            ['DELETE /packages/{package_id}', static fn (): \Kwarcek\FurgonetkaApi\Http\ApiResponse => $client->packages()->deletePackage(555)],
            ['GET /packages/{package_id}/label', static fn (): \Kwarcek\FurgonetkaApi\Http\ApiResponse => $client->packages()->getLabel(555, LabelPageFormat::A6)],
            ['GET /packages/file/import', static fn (): \Kwarcek\FurgonetkaApi\Http\ApiResponse => $client->packages()->getFileImportSummary()],
            ['PUT /packages/file/import', static fn (): \Kwarcek\FurgonetkaApi\Http\ApiResponse => $client->packages()->importPackagesFromFile(['files_uuids' => [$uuid]])],
            ['DELETE /packages/file/import', static fn (): \Kwarcek\FurgonetkaApi\Http\ApiResponse => $client->packages()->deleteFileImportErrors(['rows_ids' => [1]])],
            ['POST /packages/protocol', static fn (): \Kwarcek\FurgonetkaApi\Http\ApiResponse => $client->packages()->generateProtocol(['packages' => [['id' => 555]]])],
            ['POST /packages/send-email', static fn (): \Kwarcek\FurgonetkaApi\Http\ApiResponse => $client->packages()->sendEmail(['packages' => [['id' => 555]]])],
            ['POST /packages/pickup-date-proposals', static fn (): \Kwarcek\FurgonetkaApi\Http\ApiResponse => $client->packages()->getPickupDateProposals(['packages' => [['id' => 555]]])],
            ['POST /packages/readdressing/calculate-price', static fn (): \Kwarcek\FurgonetkaApi\Http\ApiResponse => $client->packages()->calculateReaddressingPrice(['packageId' => '555', 'receiver' => ['city' => 'Warszawa']])],
            ['GET /packages/regulations', static fn (): \Kwarcek\FurgonetkaApi\Http\ApiResponse => $client->packages()->getRegulationsForPackages([555, 556])],
            ['POST /packages/return/calculate-price', static fn (): \Kwarcek\FurgonetkaApi\Http\ApiResponse => $client->packages()->calculateReturnPrice(['packageId' => 555])],
            ['PUT /packages/return/{uuid}', static fn (): \Kwarcek\FurgonetkaApi\Http\ApiResponse => $client->packages()->returnPackageCommand($uuid, ['packageId' => '555'])],
            ['POST /packages/send-to-me-link', static fn (): \Kwarcek\FurgonetkaApi\Http\ApiResponse => $client->packages()->createSendToMeLink(['receiver' => ['email' => 'jan@example.com', 'phone' => '500100200', 'country_code' => 'PL']])],
            ['GET /packages/send-to-me-link/qr/{sendToMeData}', static fn (): \Kwarcek\FurgonetkaApi\Http\ApiResponse => $client->packages()->getSendToMeQrCode('encoded-data')],
            ['PUT /packages/tracking/simulate', static fn (): \Kwarcek\FurgonetkaApi\Http\ApiResponse => $client->packages()->simulateTracking(['packages_id' => 555, 'tracking_state' => 'delivered'])],
            ['GET /packages/{package_id}/tracking', static fn (): \Kwarcek\FurgonetkaApi\Http\ApiResponse => $client->packages()->getTracking(555)],
            ['POST /packages/validate', static fn (): \Kwarcek\FurgonetkaApi\Http\ApiResponse => $client->packages()->validatePackage(['service_id' => 1], ApiVersion::V2)],

            ['POST /auctions/{packages_id}/discussions/{room_id}/entry', static fn (): \Kwarcek\FurgonetkaApi\Http\ApiResponse => $client->auctions()->addDiscussionEntry(10, 20, ['comment' => 'Hello'])],
            ['GET /auctions/{packages_id}', static fn (): \Kwarcek\FurgonetkaApi\Http\ApiResponse => $client->auctions()->getAuctionDetails(10)],
            ['GET /auctions/{packages_id}/discussions/{room_id}', static fn (): \Kwarcek\FurgonetkaApi\Http\ApiResponse => $client->auctions()->getDiscussion(10, 20, 5)],
            ['POST /auctions/extend/{packages_id}', static fn (): \Kwarcek\FurgonetkaApi\Http\ApiResponse => $client->auctions()->extendAuction(10)],
            ['PUT /auctions/offers/{offer_id}', static fn (): \Kwarcek\FurgonetkaApi\Http\ApiResponse => $client->auctions()->decideOffer(30, ['decision' => 'accept'])],
            ['POST /auctions/{packages_id}/rate', static fn (): \Kwarcek\FurgonetkaApi\Http\ApiResponse => $client->auctions()->rateCompany(10, ['rate' => 'positive'])],
            ['GET /auctions/user-opinions/{company_id}', static fn (): \Kwarcek\FurgonetkaApi\Http\ApiResponse => $client->auctions()->getUserOpinions(40, 10, AuctionOpinionType::Transport, 0)],

            ['PUT /box/point/packages/reasons/add', static fn (): \Kwarcek\FurgonetkaApi\Http\ApiResponse => $client->pudo()->addPackagesReasons(['packages_reasons' => []])],
            ['GET /box/point/packages/access-code/{accessCode}', static fn (): \Kwarcek\FurgonetkaApi\Http\ApiResponse => $client->pudo()->getPackageByAccessCode('PIN123')],
            ['PUT /box/point/packages/{package_no}/archive', static fn (): \Kwarcek\FurgonetkaApi\Http\ApiResponse => $client->pudo()->archivePackage('PKG001')],
            ['GET /box/point/packages/{package_no}/client-reject/{uuid}', static fn (): \Kwarcek\FurgonetkaApi\Http\ApiResponse => $client->pudo()->getClientRejectCommand('PKG001', $uuid)],
            ['PUT /box/point/packages/{package_no}/client-reject/{uuid}', static fn (): \Kwarcek\FurgonetkaApi\Http\ApiResponse => $client->pudo()->putClientRejectCommand('PKG001', $uuid, ['reason' => 'damaged'])],
            ['GET /box/point/packages/{package_no}/collection/{uuid}', static fn (): \Kwarcek\FurgonetkaApi\Http\ApiResponse => $client->pudo()->getCollectionCommand('PKG001', $uuid)],
            ['PUT /box/point/packages/{package_no}/collection/{uuid}', static fn (): \Kwarcek\FurgonetkaApi\Http\ApiResponse => $client->pudo()->putCollectionCommand('PKG001', $uuid, ['confirmation_type' => 'none'])],
            ['GET /box/point/packages/dispatch/{uuid}', static fn (): \Kwarcek\FurgonetkaApi\Http\ApiResponse => $client->pudo()->getDispatchCommand($uuid)],
            ['PUT /box/point/packages/dispatch/{uuid}', static fn (): \Kwarcek\FurgonetkaApi\Http\ApiResponse => $client->pudo()->putDispatchCommand($uuid, ['relation' => 'client'])],
            ['DELETE /box/point/packages/dispatch/{uuid}', static fn (): \Kwarcek\FurgonetkaApi\Http\ApiResponse => $client->pudo()->cancelDispatchCommand($uuid)],
            ['GET /box/point/inventory/list', static fn (): \Kwarcek\FurgonetkaApi\Http\ApiResponse => $client->pudo()->listInventory(['filters' => ['target' => 'all']], ApiVersion::V2)],
            ['GET /box/point/packages/{package_no}/resend-dispatch-access-code/{uuid}', static fn (): \Kwarcek\FurgonetkaApi\Http\ApiResponse => $client->pudo()->getResendDispatchAccessCodeCommand('PKG001', $uuid)],
            ['PUT /box/point/packages/{package_no}/resend-dispatch-access-code/{uuid}', static fn (): \Kwarcek\FurgonetkaApi\Http\ApiResponse => $client->pudo()->putResendDispatchAccessCodeCommand('PKG001', $uuid, ['package_no' => 'PKG001'], '500100200')],
            ['GET /box/point/packages/{package_no}/return/{uuid}', static fn (): \Kwarcek\FurgonetkaApi\Http\ApiResponse => $client->pudo()->getReturnCommand('PKG001', $uuid)],
            ['PUT /box/point/packages/{package_no}/return/{uuid}', static fn (): \Kwarcek\FurgonetkaApi\Http\ApiResponse => $client->pudo()->putReturnCommand('PKG001', $uuid)],
            ['GET /box/point/packages/{uuid}', static fn (): \Kwarcek\FurgonetkaApi\Http\ApiResponse => $client->pudo()->getPrepareStoragePackageCommand($uuid)],
            ['PUT /box/point/packages/{uuid}', static fn (): \Kwarcek\FurgonetkaApi\Http\ApiResponse => $client->pudo()->putPrepareStoragePackageCommand($uuid, ['provider' => 'dhl'])],
            ['GET /box/print-documents/{uuid}', static fn (): \Kwarcek\FurgonetkaApi\Http\ApiResponse => $client->pudo()->getPrintDocumentsCommand($uuid)],
            ['PUT /box/print-documents/{uuid}', static fn (): \Kwarcek\FurgonetkaApi\Http\ApiResponse => $client->pudo()->putPrintDocumentsCommand($uuid, ['documents_type' => 'labels'])],
            ['GET /box/point/training-mode/{uuid}', static fn (): \Kwarcek\FurgonetkaApi\Http\ApiResponse => $client->pudo()->getTrainingModeCommand($uuid)],
            ['PUT /box/point/training-mode/{uuid}', static fn (): \Kwarcek\FurgonetkaApi\Http\ApiResponse => $client->pudo()->putTrainingModeCommand($uuid, ['enable' => true])],

            ['DELETE /generic-command/{uuid}', static fn (): \Kwarcek\FurgonetkaApi\Http\ApiResponse => $client->queue()->cancelGenericCommand($uuid)],

            ['GET /configuration/allowed-countries', static fn (): \Kwarcek\FurgonetkaApi\Http\ApiResponse => $client->configuration()->getAllowedCountries()],
            ['GET /configuration/dictionary', static fn (): \Kwarcek\FurgonetkaApi\Http\ApiResponse => $client->configuration()->getDictionary()],
            ['GET /configuration/services-statements', static fn (): \Kwarcek\FurgonetkaApi\Http\ApiResponse => $client->configuration()->getServicesStatements(['country_relation' => 'national'])],
            ['GET /configuration/statements', static fn (): \Kwarcek\FurgonetkaApi\Http\ApiResponse => $client->configuration()->getStatements(StatementPlace::Dashboard)],

            ['POST /ecommerce/map/clients/{uuid}/action/deactivate', static fn (): \Kwarcek\FurgonetkaApi\Http\ApiResponse => $client->ecommerceMap()->deactivateClient($uuid)],
            ['PATCH /ecommerce/map/clients/{uuid}', static fn (): \Kwarcek\FurgonetkaApi\Http\ApiResponse => $client->ecommerceMap()->updateClientDomains($uuid, ['urls' => ['shop.pl']])],
            ['GET /ecommerce/map/clients', static fn (): \Kwarcek\FurgonetkaApi\Http\ApiResponse => $client->ecommerceMap()->listClients()],
            ['POST /ecommerce/map/clients', static fn (): \Kwarcek\FurgonetkaApi\Http\ApiResponse => $client->ecommerceMap()->registerClient(['urls' => ['shop.pl']])],
            ['POST /ecommerce/map/clients/{uuid}/action/regenerate-key', static fn (): \Kwarcek\FurgonetkaApi\Http\ApiResponse => $client->ecommerceMap()->regenerateClientKey($uuid)],

            ['GET /file-command', static fn (): \Kwarcek\FurgonetkaApi\Http\ApiResponse => $client->files()->getFileCommands([$uuid, '22222222-2222-2222-2222-222222222222'])],
            ['POST /file-command/{uuid}', static fn (): \Kwarcek\FurgonetkaApi\Http\ApiResponse => $client->files()->uploadFile($uuid, new MultipartFile('invoice.pdf', '%PDF', 'application/pdf'), 'dutyCommercialInvoice')],

            ['POST /points/map', static fn (): \Kwarcek\FurgonetkaApi\Http\ApiResponse => $client->points()->getPointsMap(['location' => ['coordinates' => ['latitude' => 52.23, 'longitude' => 21.01]]])],

            ['PUT /packages/print-documents-using-application/{uuid}', static fn (): \Kwarcek\FurgonetkaApi\Http\ApiResponse => $client->printing()->printDocumentsUsingApplication($uuid, ['packages_ids' => [1], 'documents_type' => 'all', 'documents_format' => 'pdfa6', 'printer' => 'default', 'ignore_packages_without_documents' => true])],
            ['GET /account/printers', static fn (): \Kwarcek\FurgonetkaApi\Http\ApiResponse => $client->printing()->getPrinters()],
            ['DELETE /account/printers', static fn (): \Kwarcek\FurgonetkaApi\Http\ApiResponse => $client->printing()->deletePrinters()],

            ['POST /parcel-locker-application', static fn (): \Kwarcek\FurgonetkaApi\Http\ApiResponse => $client->parcelLockers()->submitApplication(
                userData: ['email' => 'jan@example.com'],
                parcelLockerData: ['street' => 'Polna 1', 'postcode' => '00-001', 'city' => 'Warszawa', 'size' => 'medium'],
                agreements: ['rodo' => true],
                files: [new MultipartFile('photo.jpg', 'JPG', 'image/jpeg')],
            )],

            ['PUT /payments/create', static fn (): \Kwarcek\FurgonetkaApi\Http\ApiResponse => $client->payments()->createPayment(['channel' => 1, 'amount' => 100.0, 'return_url' => 'https://shop.pl/return'])],
            ['GET /payments/channels', static fn (): \Kwarcek\FurgonetkaApi\Http\ApiResponse => $client->payments()->getChannels(100.0)],
            ['GET /payments/{payment_id}/status', static fn (): \Kwarcek\FurgonetkaApi\Http\ApiResponse => $client->payments()->getPaymentStatus(77)],
            ['GET /regulations/payments', static fn (): \Kwarcek\FurgonetkaApi\Http\ApiResponse => $client->payments()->getUnacceptedPaymentRegulations(1)],

            ['GET /regulations', static fn (): \Kwarcek\FurgonetkaApi\Http\ApiResponse => $client->regulations()->getRegulations(RegulationsType::Settings, false)],
            ['POST /regulations', static fn (): \Kwarcek\FurgonetkaApi\Http\ApiResponse => $client->regulations()->acceptRegulations(['regulations' => []])],

            ['GET /zwrot-zakupow/{shopDomain}', static fn (): \Kwarcek\FurgonetkaApi\Http\ApiResponse => $client->ecommerceReturns()->getReturnRoute('sklep.pl', 'jan@sklep.pl', 'ORD-9', 'mail')],
        ];

        self::assertCount(185, $calls);

        $executedKeys = [];
        foreach ($calls as $idx => [$expectedKey, $callable]) {
            $callable();
            $req = $mock->requests()[$idx];
            $matchedKey = $this->matchOpenApiOperation($req, $officialOperationKeys);

            self::assertSame(
                $expectedKey,
                $matchedKey,
                sprintf('Call #%d (%s) produced %s %s', $idx, $expectedKey, $req->getMethod(), $req->getUri()->getPath()),
            );

            if ($expectedKey === 'GET /zwrot-zakupow/{shopDomain}') {
                self::assertSame('sandbox.furgonetka.pl', $req->getUri()->getHost());
            } else {
                self::assertSame('api.sandbox.furgonetka.pl', $req->getUri()->getHost());
            }

            if ($expectedKey === 'POST /account/switch-company') {
                self::assertSame('app-x-token', $req->getHeaderLine('x-application-token'));
                self::assertSame('application/json', $req->getHeaderLine('Content-Type'));
                self::assertFalse($req->hasHeader('Authorization'));
            } elseif ($expectedKey === 'POST /account/logout') {
                self::assertFalse($req->hasHeader('Authorization'));
            } else {
                self::assertSame('Bearer user-jwt-token', $req->getHeaderLine('Authorization'));
            }

            $executedKeys[] = $matchedKey;
        }

        $expectedAllKeys = $officialOperationKeys;
        sort($expectedAllKeys);
        $uniqueExecuted = array_values(array_unique($executedKeys));
        sort($uniqueExecuted);

        self::assertSame($expectedAllKeys, $uniqueExecuted, 'Every single one of the 185 OpenAPI operations must be covered 1:1.');

        self::assertSame(
            'https://sandbox.furgonetka.pl/zwrot-zakupow/sklep.pl?userEmail=jan%40sklep.pl&orderNumber=ORD-9',
            $client->ecommerceReturns()->buildReturnFormUrl('sklep.pl', 'jan@sklep.pl', 'ORD-9'),
        );

        $resourcePublicMethods = 0;
        foreach (glob(__DIR__ . '/../../src/Resource/*Resource.php') ?: [] as $file) {
            $shortName = basename($file, '.php');
            if ($shortName === 'AbstractResource') {
                continue;
            }
            /** @var class-string $fqcn */
            $fqcn = 'Kwarcek\\FurgonetkaApi\\Resource\\' . $shortName;
            $ref = new ReflectionClass($fqcn);
            foreach ($ref->getMethods(ReflectionMethod::IS_PUBLIC) as $method) {
                if (!$method->isConstructor()) {
                    ++$resourcePublicMethods;
                }
            }
        }
        self::assertSame(186, $resourcePublicMethods);
    }

    /**
     * @param list<string> $officialKeys
     */
    private function matchOpenApiOperation(RequestInterface $request, array $officialKeys): string
    {
        $method = strtoupper($request->getMethod());
        $actualPath = $request->getUri()->getPath();

        $exactCandidate = $method . ' ' . $actualPath;
        if (in_array($exactCandidate, $officialKeys, true)) {
            return $exactCandidate;
        }

        $candidates = [];
        foreach ($officialKeys as $key) {
            [$opMethod, $template] = explode(' ', $key, 2);
            if ($opMethod !== $method) {
                continue;
            }

            $parts = preg_split('/(\{[^}]+\})/', $template, -1, PREG_SPLIT_DELIM_CAPTURE);
            $regex = '';
            foreach ($parts !== false ? $parts : [] as $part) {
                $regex .= preg_match('/^\{[^}]+\}$/', $part) === 1
                    ? '([^/]+)'
                    : preg_quote($part, '#');
            }
            $pattern = '#^' . $regex . '$#';

            if (preg_match($pattern, $actualPath) === 1) {
                $literalCount = substr_count($template, '/') - substr_count($template, '{');
                $candidates[$key] = $literalCount;
            }
        }

        arsort($candidates);
        $best = array_key_first($candidates);

        return $best ?? ($method . ' ' . $actualPath);
    }
}
