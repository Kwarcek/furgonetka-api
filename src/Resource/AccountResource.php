<?php

declare(strict_types=1);

namespace Kwarcek\FurgonetkaApi\Resource;

use Deprecated;
use JsonSerializable;
use Kwarcek\FurgonetkaApi\Dto\Account\AddressBookEntryRequest;
use Kwarcek\FurgonetkaApi\Enum\ApiVersion;
use Kwarcek\FurgonetkaApi\Enum\BalanceEffect;
use Kwarcek\FurgonetkaApi\Enum\BalanceProduct;
use Kwarcek\FurgonetkaApi\Http\ApiResponse;
use Kwarcek\FurgonetkaApi\Http\AuthMode;

final readonly class AccountResource extends AbstractResource
{
    public function deleteAccount(): ApiResponse
    {
        return $this->transport->request('DELETE', '/account');
    }

    public function getNotifications(): ApiResponse
    {
        return $this->transport->request('GET', '/account/notifications');
    }

    /**
     * @param array<string, mixed>|JsonSerializable|null $payload
     */
    public function deleteSessions(array|JsonSerializable|null $payload = null): ApiResponse
    {
        return $this->transport->request(
            method: 'DELETE',
            path: '/account/sessions',
            body: $payload,
            accept: 'text/plain; charset=utf-8',
        );
    }

    /**
     * @param list<int>|null $ids
     */
    public function getAddressBook(
        ?int $page = null,
        ?string $search = null,
        ?array $ids = null,
        ?bool $onlyDefaultPickup = null,
    ): ApiResponse {
        return $this->transport->request('GET', '/account/address-book', query: [
            'page' => $page,
            'search' => $search,
            'ids' => $ids,
            'onlyDefaultPickup' => $onlyDefaultPickup,
        ]);
    }

    /**
     * @param array<string, mixed>|AddressBookEntryRequest|JsonSerializable $payload
     */
    public function addAddressBookEntry(array|JsonSerializable $payload): ApiResponse
    {
        return $this->transport->request('POST', '/account/address-book', body: $payload);
    }

    /**
     * @param array<string, mixed>|JsonSerializable $payload
     */
    public function deleteAddressBookEntries(array|JsonSerializable $payload): ApiResponse
    {
        return $this->transport->request(
            method: 'DELETE',
            path: '/account/address-book',
            body: $payload,
            accept: 'text/plain; charset=utf-8',
        );
    }

    public function getAddressBookEntry(int $id): ApiResponse
    {
        return $this->transport->request('GET', '/account/address-book/' . $this->encodePath($id));
    }

    /**
     * @param array<string, mixed>|AddressBookEntryRequest|JsonSerializable $payload
     */
    public function updateAddressBookEntry(int $id, array|JsonSerializable $payload): ApiResponse
    {
        return $this->transport->request('PUT', '/account/address-book/' . $this->encodePath($id), body: $payload);
    }

    /**
     * @param array<string, mixed>|AddressBookEntryRequest|JsonSerializable $payload
     */
    public function validateAddressBookEntry(array|JsonSerializable $payload): ApiResponse
    {
        return $this->transport->request(
            method: 'POST',
            path: '/account/address-book/validate',
            body: $payload,
            accept: 'text/plain; charset=utf-8',
        );
    }

    public function getAdvancedSettings(ApiVersion $version = ApiVersion::V1): ApiResponse
    {
        return $this->transport->request('GET', '/account/settings/advanced', accept: $version->value);
    }

    /**
     * @param array<string, mixed>|JsonSerializable $payload
     */
    public function saveAdvancedSettings(array|JsonSerializable $payload): ApiResponse
    {
        return $this->transport->request('POST', '/account/settings/advanced', body: $payload);
    }

    public function getBalance(
        ?int $page = null,
        ?int $lastId = null,
        ?int $items = null,
        BalanceEffect|string|null $balanceEffect = null,
        ?string $dateStart = null,
        ?string $dateEnd = null,
        BalanceProduct|string|null $product = null,
    ): ApiResponse {
        return $this->transport->request('GET', '/account/balance', query: [
            'page' => $page,
            'last_id' => $lastId,
            'items' => $items,
            'balance_effect' => $balanceEffect,
            'date_start' => $dateStart,
            'date_end' => $dateEnd,
            'product' => $product,
        ]);
    }

    public function getCompanies(): ApiResponse
    {
        return $this->transport->request('GET', '/account/companies', accept: 'application/json');
    }

    public function checkEmailBlacklist(string $email): ApiResponse
    {
        return $this->transport->request('GET', '/account/email-check-blacklist/' . $this->encodePath($email));
    }

    public function logout(): ApiResponse
    {
        return $this->transport->request('POST', '/account/logout', authMode: AuthMode::None);
    }

    /**
     * @param array<string, mixed>|JsonSerializable $payload
     */
    public function updateMembersPermissions(array|JsonSerializable $payload): ApiResponse
    {
        return $this->transport->request('POST', '/account/members/permissions', body: $payload);
    }

    /**
     * @param array<string, mixed>|JsonSerializable $payload
     */
    public function inviteMember(array|JsonSerializable $payload): ApiResponse
    {
        return $this->transport->request(
            method: 'POST',
            path: '/account/members/invite',
            body: $payload,
            accept: 'text/plain; charset=utf-8',
        );
    }

    /**
     * @param array<string, mixed>|JsonSerializable $payload
     */
    public function cancelMemberInvite(array|JsonSerializable $payload): ApiResponse
    {
        return $this->transport->request(
            method: 'DELETE',
            path: '/account/members/invite',
            body: $payload,
            accept: 'text/plain; charset=utf-8',
        );
    }

    public function getMembers(): ApiResponse
    {
        return $this->transport->request('GET', '/account/members');
    }

    public function getGeneralNotificationSettings(): ApiResponse
    {
        return $this->transport->request('GET', '/account/settings/notification/general');
    }

    /**
     * @param array<string, mixed>|JsonSerializable $payload
     */
    public function saveNotificationSettings(array|JsonSerializable $payload): ApiResponse
    {
        return $this->transport->request(
            method: 'POST',
            path: '/account/settings/notification',
            body: $payload,
            accept: 'text/plain; charset=utf-8',
        );
    }

    public function getShippingNotificationSettings(): ApiResponse
    {
        return $this->transport->request('GET', '/account/settings/notification/shipping');
    }

    public function getWebhookNotificationSettings(): ApiResponse
    {
        return $this->transport->request('GET', '/account/settings/notification/webhook');
    }

    public function getWebhookLogs(?int $lastId = null, ?string $lastDatetimeSend = null): ApiResponse
    {
        return $this->transport->request('GET', '/account/settings/notification/webhook/logs', query: [
            'lastId' => $lastId,
            'lastDatetimeSend' => $lastDatetimeSend,
        ]);
    }

    public function getWebhookResendCommand(string $uuid): ApiResponse
    {
        return $this->transport->request(
            'GET',
            '/account/settings/notification/webhook/resend-command/' . $this->encodePath($uuid),
        );
    }

    /**
     * @param array<string, mixed>|JsonSerializable $payload
     */
    public function resendWebhookCommand(string $uuid, array|JsonSerializable $payload): ApiResponse
    {
        return $this->transport->request(
            method: 'PUT',
            path: '/account/settings/notification/webhook/resend-command/' . $this->encodePath($uuid),
            body: $payload,
        );
    }

    public function getWebhookCheckCommand(string $uuid): ApiResponse
    {
        return $this->transport->request(
            'GET',
            '/account/settings/notification/webhook/check-command/' . $this->encodePath($uuid),
        );
    }

    /**
     * @param array<string, mixed>|JsonSerializable $payload
     */
    public function checkWebhookCommand(string $uuid, array|JsonSerializable $payload): ApiResponse
    {
        return $this->transport->request(
            method: 'PUT',
            path: '/account/settings/notification/webhook/check-command/' . $this->encodePath($uuid),
            body: $payload,
        );
    }

    /**
     * @param list<int>|null $templatesIds
     */
    #[Deprecated(message: 'Marked deprecated in official Furgonetka OpenAPI specification.')]
    public function getPackageTemplates(
        ?int $page = null,
        ?string $search = null,
        ?array $templatesIds = null,
        ApiVersion $version = ApiVersion::V2,
    ): ApiResponse {
        return $this->transport->request(
            method: 'GET',
            path: '/account/package-templates',
            query: [
                'page' => $page,
                'search' => $search,
                'templates_ids' => $templatesIds,
            ],
            accept: $version->value,
        );
    }

    /**
     * @param array<string, mixed>|JsonSerializable $payload
     */
    #[Deprecated(message: 'Marked deprecated in official Furgonetka OpenAPI specification.')]
    public function addPackageTemplate(array|JsonSerializable $payload): ApiResponse
    {
        return $this->transport->request(
            method: 'POST',
            path: '/account/package-templates',
            body: $payload,
            contentType: ApiVersion::V2->value,
            accept: ApiVersion::V2->value,
        );
    }

    public function getPlannedPricelistChanges(): ApiResponse
    {
        return $this->transport->request('GET', '/account/planned-pricelist-changes');
    }

    /**
     * @param array<string, mixed>|JsonSerializable $payload
     */
    public function savePrintingSettings(array|JsonSerializable $payload): ApiResponse
    {
        return $this->transport->request(
            method: 'PUT',
            path: '/account/settings/printing',
            body: $payload,
            accept: 'text/plain; charset=utf-8',
        );
    }

    /**
     * @param array<string, mixed>|JsonSerializable $payload
     */
    public function registerPartnerSubaccount(array|JsonSerializable $payload): ApiResponse
    {
        return $this->transport->request('POST', '/account/register-partner-subaccount', body: $payload);
    }

    public function getRegisterSsoSalesbarCommand(string $uuid): ApiResponse
    {
        return $this->transport->request('GET', '/account/register-sso/salesbar/' . $this->encodePath($uuid));
    }

    /**
     * @param array<string, mixed>|JsonSerializable $payload
     */
    public function registerSsoSalesbarCommand(string $uuid, array|JsonSerializable $payload): ApiResponse
    {
        return $this->transport->request(
            method: 'PUT',
            path: '/account/register-sso/salesbar/' . $this->encodePath($uuid),
            body: $payload,
        );
    }

    /**
     * @param array<string, mixed>|JsonSerializable $payload
     */
    public function registerSsoWzaCommand(string $uuid, array|JsonSerializable $payload): ApiResponse
    {
        return $this->transport->request(
            method: 'PUT',
            path: '/account/register-sso/wza/' . $this->encodePath($uuid),
            body: $payload,
        );
    }

    public function getServicesAgreements(): ApiResponse
    {
        return $this->transport->request('GET', '/account/services-agreements');
    }

    public function getServices(): ApiResponse
    {
        return $this->transport->request('GET', '/account/services');
    }

    /**
     * @param array<string, mixed>|JsonSerializable $payload
     */
    public function switchCompany(array|JsonSerializable $payload): ApiResponse
    {
        return $this->transport->request(
            method: 'POST',
            path: '/account/switch-company',
            body: $payload,
            contentType: 'application/json',
            authMode: AuthMode::ApplicationToken,
        );
    }

    /**
     * @param array<string, mixed>|JsonSerializable $payload
     */
    #[Deprecated(message: 'Marked deprecated in official Furgonetka OpenAPI specification.')]
    public function updatePackageTemplate(int|string $templateId, array|JsonSerializable $payload): ApiResponse
    {
        return $this->transport->request(
            method: 'PUT',
            path: '/account/package-templates/' . $this->encodePath($templateId),
            body: $payload,
            contentType: ApiVersion::V2->value,
            accept: ApiVersion::V2->value,
        );
    }

    #[Deprecated(message: 'Marked deprecated in official Furgonetka OpenAPI specification.')]
    public function deletePackageTemplate(int|string $templateId): ApiResponse
    {
        return $this->transport->request(
            'DELETE',
            '/account/package-templates/' . $this->encodePath($templateId),
        );
    }

    /**
     * @param array<string, mixed>|JsonSerializable $payload
     */
    #[Deprecated(message: 'Marked deprecated in official Furgonetka OpenAPI specification.')]
    public function deleteMassPackageTemplates(array|JsonSerializable $payload): ApiResponse
    {
        return $this->transport->request(
            method: 'DELETE',
            path: '/account/mass-packages-templates',
            body: $payload,
            accept: 'text/plain; charset=utf-8',
        );
    }
}
