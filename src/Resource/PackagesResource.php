<?php

declare(strict_types=1);

namespace Kwarcek\FurgonetkaApi\Resource;

use JsonSerializable;
use Kwarcek\FurgonetkaApi\Dto\Package\CalculatePriceRequest;
use Kwarcek\FurgonetkaApi\Dto\Package\CreatePackageRequest;
use Kwarcek\FurgonetkaApi\Dto\Package\OrderCommandRequest;
use Kwarcek\FurgonetkaApi\Dto\Package\UpdatePackageRequest;
use Kwarcek\FurgonetkaApi\Enum\ApiVersion;
use Kwarcek\FurgonetkaApi\Enum\LabelPageFormat;
use Kwarcek\FurgonetkaApi\Enum\PackageDetailsType;
use Kwarcek\FurgonetkaApi\Enum\PackageListType;
use Kwarcek\FurgonetkaApi\Http\ApiResponse;

final readonly class PackagesResource extends AbstractResource
{
    public function getOrderCommand(string $uuid): ApiResponse
    {
        return $this->transport->request('GET', '/order-commands/' . $this->encodePath($uuid));
    }

    /**
     * @param array<string, mixed>|OrderCommandRequest|JsonSerializable $payload
     */
    public function putOrderCommand(string $uuid, array|JsonSerializable $payload): ApiResponse
    {
        return $this->transport->request('PUT', '/order-commands/' . $this->encodePath($uuid), body: $payload);
    }

    public function cancelOrderCommand(string $uuid): ApiResponse
    {
        return $this->transport->request('DELETE', '/order-commands/' . $this->encodePath($uuid));
    }

    public function getAddPackageToTrackingCommand(string $uuid): ApiResponse
    {
        return $this->transport->request('GET', '/add-package-to-tracking-command/' . $this->encodePath($uuid));
    }

    /**
     * @param array<string, mixed>|JsonSerializable $payload
     */
    public function putAddPackageToTrackingCommand(string $uuid, array|JsonSerializable $payload): ApiResponse
    {
        return $this->transport->request(
            'PUT',
            '/add-package-to-tracking-command/' . $this->encodePath($uuid),
            body: $payload,
        );
    }

    public function cancelAddPackageToTrackingCommand(string $uuid): ApiResponse
    {
        return $this->transport->request('DELETE', '/add-package-to-tracking-command/' . $this->encodePath($uuid));
    }

    public function getCancelCommand(string $uuid): ApiResponse
    {
        return $this->transport->request('GET', '/cancel-command/' . $this->encodePath($uuid));
    }

    /**
     * @param array<string, mixed>|JsonSerializable $payload
     */
    public function putCancelCommand(string $uuid, array|JsonSerializable $payload): ApiResponse
    {
        return $this->transport->request('PUT', '/cancel-command/' . $this->encodePath($uuid), body: $payload);
    }

    public function cancelCancelCommand(string $uuid): ApiResponse
    {
        return $this->transport->request('DELETE', '/cancel-command/' . $this->encodePath($uuid));
    }

    public function getCreatePackageCommand(string $uuid): ApiResponse
    {
        return $this->transport->request('GET', '/create-package-command/' . $this->encodePath($uuid));
    }

    /**
     * @param array<string, mixed>|CreatePackageRequest|JsonSerializable $payload
     */
    public function putCreatePackageCommand(
        string $uuid,
        array|JsonSerializable $payload,
        ApiVersion $version = ApiVersion::V1,
    ): ApiResponse {
        return $this->transport->request(
            method: 'PUT',
            path: '/create-package-command/' . $this->encodePath($uuid),
            body: $payload,
            contentType: $version->value,
        );
    }

    public function cancelCreatePackageCommand(string $uuid): ApiResponse
    {
        return $this->transport->request('DELETE', '/create-package-command/' . $this->encodePath($uuid));
    }

    public function getCsvCommand(string $uuid): ApiResponse
    {
        return $this->transport->request('GET', '/csv-command/' . $this->encodePath($uuid));
    }

    /**
     * @param array<string, mixed>|JsonSerializable $payload
     */
    public function putCsvCommand(string $uuid, array|JsonSerializable $payload): ApiResponse
    {
        return $this->transport->request('PUT', '/csv-command/' . $this->encodePath($uuid), body: $payload);
    }

    public function cancelCsvCommand(string $uuid): ApiResponse
    {
        return $this->transport->request('DELETE', '/csv-command/' . $this->encodePath($uuid));
    }

    public function getDocumentsCommand(string $uuid): ApiResponse
    {
        return $this->transport->request('GET', '/documents-command/' . $this->encodePath($uuid));
    }

    /**
     * @param array<string, mixed>|JsonSerializable $payload
     */
    public function putDocumentsCommand(string $uuid, array|JsonSerializable $payload): ApiResponse
    {
        return $this->transport->request('PUT', '/documents-command/' . $this->encodePath($uuid), body: $payload);
    }

    public function cancelDocumentsCommand(string $uuid): ApiResponse
    {
        return $this->transport->request('DELETE', '/documents-command/' . $this->encodePath($uuid));
    }

    public function getPickupCommand(string $uuid): ApiResponse
    {
        return $this->transport->request('GET', '/pickup-commands/' . $this->encodePath($uuid));
    }

    /**
     * @param array<string, mixed>|JsonSerializable $payload
     */
    public function putPickupCommand(string $uuid, array|JsonSerializable $payload): ApiResponse
    {
        return $this->transport->request('PUT', '/pickup-commands/' . $this->encodePath($uuid), body: $payload);
    }

    public function cancelPickupCommand(string $uuid): ApiResponse
    {
        return $this->transport->request('DELETE', '/pickup-commands/' . $this->encodePath($uuid));
    }

    public function getReaddressingCommand(string $uuid): ApiResponse
    {
        return $this->transport->request('GET', '/packages/readdressing/' . $this->encodePath($uuid));
    }

    /**
     * @param array<string, mixed>|JsonSerializable $payload
     */
    public function putReaddressingCommand(string $uuid, array|JsonSerializable $payload): ApiResponse
    {
        return $this->transport->request('PUT', '/packages/readdressing/' . $this->encodePath($uuid), body: $payload);
    }

    public function cancelReaddressingCommand(string $uuid): ApiResponse
    {
        return $this->transport->request('DELETE', '/packages/readdressing/' . $this->encodePath($uuid));
    }

    public function getRevalidateCommand(string $uuid): ApiResponse
    {
        return $this->transport->request('GET', '/revalidate-command/' . $this->encodePath($uuid));
    }

    /**
     * @param array<string, mixed>|JsonSerializable $payload
     */
    public function putRevalidateCommand(string $uuid, array|JsonSerializable $payload): ApiResponse
    {
        return $this->transport->request('PUT', '/revalidate-command/' . $this->encodePath($uuid), body: $payload);
    }

    public function cancelRevalidateCommand(string $uuid): ApiResponse
    {
        return $this->transport->request('DELETE', '/revalidate-command/' . $this->encodePath($uuid));
    }

    /**
     * @param array<string, mixed>|JsonSerializable|null $filters
     */
    public function listPackages(
        ?int $limit = null,
        ?int $lastPackageId = null,
        PackageListType|string|null $listType = null,
        ?string $query = null,
        array|JsonSerializable|null $filters = null,
        ApiVersion $version = ApiVersion::V1,
    ): ApiResponse {
        return $this->transport->request(
            method: 'GET',
            path: '/packages',
            query: [
                'limit' => $limit,
                'last_package_id' => $lastPackageId,
                'list_type' => $listType,
                'query' => $query,
                'filters' => $filters,
            ],
            accept: $version->value,
        );
    }

    /**
     * @param array<string, mixed>|CreatePackageRequest|JsonSerializable $payload
     */
    public function createPackage(array|JsonSerializable $payload, ApiVersion $version = ApiVersion::V1): ApiResponse
    {
        return $this->transport->request(
            method: 'POST',
            path: '/packages',
            body: $payload,
            contentType: $version->value,
            accept: $version->value,
        );
    }

    /**
     * @param array<string, mixed>|JsonSerializable $payload
     */
    public function deletePackages(array|JsonSerializable $payload): ApiResponse
    {
        return $this->transport->request(
            method: 'DELETE',
            path: '/packages',
            body: $payload,
            accept: 'text/plain; charset=utf-8',
        );
    }

    /**
     * @param array<string, mixed>|JsonSerializable $payload
     */
    public function addPackageToTracking(array|JsonSerializable $payload): ApiResponse
    {
        return $this->transport->request('POST', '/packages/add-to-tracking', body: $payload);
    }

    /**
     * @param array<string, mixed>|CalculatePriceRequest|JsonSerializable $payload
     */
    public function calculatePrice(array|JsonSerializable $payload, ApiVersion $version = ApiVersion::V1): ApiResponse
    {
        return $this->transport->request(
            method: 'POST',
            path: '/packages/calculate-price',
            body: $payload,
            contentType: $version->value,
            accept: $version->value,
        );
    }

    /**
     * @param array<string, mixed>|UpdatePackageRequest|CreatePackageRequest|JsonSerializable $payload
     */
    public function updatePackage(
        int|string $id,
        array|JsonSerializable $payload,
        ApiVersion $version = ApiVersion::V1,
    ): ApiResponse {
        return $this->transport->request(
            method: 'PUT',
            path: '/packages/' . $this->encodePath($id),
            body: $payload,
            contentType: $version->value,
            accept: $version->value,
        );
    }

    /**
     * @param array<string, mixed>|JsonSerializable $payload
     */
    public function editTrackedPackage(int $packageId, array|JsonSerializable $payload): ApiResponse
    {
        return $this->transport->request(
            method: 'PUT',
            path: '/packages/edit-tracked-package/' . $this->encodePath($packageId),
            body: $payload,
        );
    }

    public function getHsCodesAutocompleteCommand(string $uuid): ApiResponse
    {
        return $this->transport->request(
            'GET',
            '/packages/duty/hs-codes-autocomplete-command/' . $this->encodePath($uuid),
        );
    }

    /**
     * @param array<string, mixed>|JsonSerializable $payload
     */
    public function putHsCodesAutocompleteCommand(string $uuid, array|JsonSerializable $payload): ApiResponse
    {
        return $this->transport->request(
            method: 'PUT',
            path: '/packages/duty/hs-codes-autocomplete-command/' . $this->encodePath($uuid),
            body: $payload,
        );
    }

    /**
     * @param array<string, mixed>|JsonSerializable $payload
     */
    public function markAsCancelled(array|JsonSerializable $payload): ApiResponse
    {
        return $this->transport->request(
            method: 'POST',
            path: '/packages/mark-as-cancelled',
            body: $payload,
            accept: 'text/plain; charset=utf-8',
        );
    }

    public function getPackage(
        int|string $packageId,
        ?bool $originalServices = null,
        PackageDetailsType|string|null $type = null,
        ApiVersion $version = ApiVersion::V1,
    ): ApiResponse {
        return $this->transport->request(
            method: 'GET',
            path: '/packages/' . $this->encodePath($packageId),
            query: [
                'original_services' => $originalServices,
                'type' => $type,
            ],
            accept: $version->value,
        );
    }

    public function deletePackage(int $packageId): ApiResponse
    {
        return $this->transport->request('DELETE', '/packages/' . $this->encodePath($packageId));
    }

    public function getLabel(
        int|string $packageId,
        LabelPageFormat|string|null $pageFormat = null,
        string $accept = 'application/pdf, text/plain; charset=utf-8',
    ): ApiResponse {
        $query = [];
        if ($pageFormat !== null) {
            $query['label'] = ['page_format' => $pageFormat];
        }

        return $this->transport->request(
            method: 'GET',
            path: '/packages/' . $this->encodePath($packageId) . '/label',
            query: $query,
            accept: $accept,
        );
    }

    public function getFileImportSummary(): ApiResponse
    {
        return $this->transport->request('GET', '/packages/file/import');
    }

    /**
     * @param array<string, mixed>|JsonSerializable $payload
     */
    public function importPackagesFromFile(array|JsonSerializable $payload): ApiResponse
    {
        return $this->transport->request(
            method: 'PUT',
            path: '/packages/file/import',
            body: $payload,
            accept: 'text/plain; charset=utf-8',
        );
    }

    /**
     * @param array<string, mixed>|JsonSerializable $payload
     */
    public function deleteFileImportErrors(array|JsonSerializable $payload): ApiResponse
    {
        return $this->transport->request('DELETE', '/packages/file/import', body: $payload);
    }

    /**
     * @param array<string, mixed>|JsonSerializable $payload
     */
    public function generateProtocol(array|JsonSerializable $payload): ApiResponse
    {
        return $this->transport->request(
            method: 'POST',
            path: '/packages/protocol',
            body: $payload,
            accept: 'application/pdf',
        );
    }

    /**
     * @param array<string, mixed>|JsonSerializable $payload
     */
    public function sendEmail(array|JsonSerializable $payload): ApiResponse
    {
        return $this->transport->request(
            method: 'POST',
            path: '/packages/send-email',
            body: $payload,
            accept: 'text/plain; charset=utf-8',
        );
    }

    /**
     * @param array<string, mixed>|JsonSerializable $payload
     */
    public function getPickupDateProposals(array|JsonSerializable $payload): ApiResponse
    {
        return $this->transport->request('POST', '/packages/pickup-date-proposals', body: $payload);
    }

    /**
     * @param array<string, mixed>|JsonSerializable $payload
     */
    public function calculateReaddressingPrice(array|JsonSerializable $payload): ApiResponse
    {
        return $this->transport->request('POST', '/packages/readdressing/calculate-price', body: $payload);
    }

    /**
     * @param list<int> $packagesIds
     */
    public function getRegulationsForPackages(array $packagesIds): ApiResponse
    {
        return $this->transport->request('GET', '/packages/regulations', query: [
            'packagesIds' => $packagesIds,
        ]);
    }

    /**
     * @param array<string, mixed>|JsonSerializable $payload
     */
    public function calculateReturnPrice(array|JsonSerializable $payload): ApiResponse
    {
        return $this->transport->request('POST', '/packages/return/calculate-price', body: $payload);
    }

    /**
     * @param array<string, mixed>|JsonSerializable $payload
     */
    public function returnPackageCommand(string $uuid, array|JsonSerializable $payload): ApiResponse
    {
        return $this->transport->request('PUT', '/packages/return/' . $this->encodePath($uuid), body: $payload);
    }

    /**
     * @param array<string, mixed>|JsonSerializable $payload
     */
    public function createSendToMeLink(array|JsonSerializable $payload): ApiResponse
    {
        return $this->transport->request('POST', '/packages/send-to-me-link', body: $payload);
    }

    public function getSendToMeQrCode(string $sendToMeData): ApiResponse
    {
        return $this->transport->request(
            method: 'GET',
            path: '/packages/send-to-me-link/qr/' . $this->encodePath($sendToMeData),
            accept: 'image/png',
        );
    }

    /**
     * @param array<string, mixed>|JsonSerializable $payload
     */
    public function simulateTracking(array|JsonSerializable $payload): ApiResponse
    {
        return $this->transport->request('PUT', '/packages/tracking/simulate', body: $payload);
    }

    public function getTracking(int|string $packageId, ApiVersion $version = ApiVersion::V1): ApiResponse
    {
        return $this->transport->request(
            method: 'GET',
            path: '/packages/' . $this->encodePath($packageId) . '/tracking',
            accept: $version->value,
        );
    }

    /**
     * @param array<string, mixed>|CreatePackageRequest|JsonSerializable $payload
     */
    public function validatePackage(array|JsonSerializable $payload, ApiVersion $version = ApiVersion::V1): ApiResponse
    {
        return $this->transport->request(
            method: 'POST',
            path: '/packages/validate',
            body: $payload,
            contentType: $version->value,
            accept: 'text/plain; charset=utf-8',
        );
    }
}
