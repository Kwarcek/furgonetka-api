<?php

declare(strict_types=1);

namespace Kwarcek\FurgonetkaApi\Resource;

use JsonSerializable;
use Kwarcek\FurgonetkaApi\Enum\ApiVersion;
use Kwarcek\FurgonetkaApi\Http\ApiResponse;

final readonly class PudoResource extends AbstractResource
{
    /**
     * @param array<string, mixed>|JsonSerializable $payload
     */
    public function addPackagesReasons(array|JsonSerializable $payload): ApiResponse
    {
        return $this->transport->request('PUT', '/box/point/packages/reasons/add', body: $payload);
    }

    public function getPackageByAccessCode(string $accessCode): ApiResponse
    {
        return $this->transport->request('GET', '/box/point/packages/access-code/' . $this->encodePath($accessCode));
    }

    public function archivePackage(string $packageNo): ApiResponse
    {
        return $this->transport->request('PUT', '/box/point/packages/' . $this->encodePath($packageNo) . '/archive');
    }

    public function getClientRejectCommand(string $packageNo, string $uuid): ApiResponse
    {
        return $this->transport->request(
            'GET',
            '/box/point/packages/' . $this->encodePath($packageNo) . '/client-reject/' . $this->encodePath($uuid),
        );
    }

    /**
     * @param array<string, mixed>|JsonSerializable $payload
     */
    public function putClientRejectCommand(
        string $packageNo,
        string $uuid,
        array|JsonSerializable $payload,
    ): ApiResponse {
        return $this->transport->request(
            method: 'PUT',
            path: '/box/point/packages/' . $this->encodePath($packageNo) . '/client-reject/' . $this->encodePath($uuid),
            body: $payload,
        );
    }

    public function getCollectionCommand(string $packageNo, string $uuid): ApiResponse
    {
        return $this->transport->request(
            'GET',
            '/box/point/packages/' . $this->encodePath($packageNo) . '/collection/' . $this->encodePath($uuid),
        );
    }

    /**
     * @param array<string, mixed>|JsonSerializable $payload
     */
    public function putCollectionCommand(string $packageNo, string $uuid, array|JsonSerializable $payload): ApiResponse
    {
        return $this->transport->request(
            method: 'PUT',
            path: '/box/point/packages/' . $this->encodePath($packageNo) . '/collection/' . $this->encodePath($uuid),
            body: $payload,
        );
    }

    public function getDispatchCommand(string $uuid): ApiResponse
    {
        return $this->transport->request('GET', '/box/point/packages/dispatch/' . $this->encodePath($uuid));
    }

    /**
     * @param array<string, mixed>|JsonSerializable $payload
     */
    public function putDispatchCommand(string $uuid, array|JsonSerializable $payload): ApiResponse
    {
        return $this->transport->request(
            method: 'PUT',
            path: '/box/point/packages/dispatch/' . $this->encodePath($uuid),
            body: $payload,
        );
    }

    public function cancelDispatchCommand(string $uuid): ApiResponse
    {
        return $this->transport->request('DELETE', '/box/point/packages/dispatch/' . $this->encodePath($uuid));
    }

    /**
     * @param array<string, mixed>|JsonSerializable|null $payload
     */
    public function listInventory(
        array|JsonSerializable|null $payload = null,
        ApiVersion $version = ApiVersion::V1,
    ): ApiResponse {
        return $this->transport->request(
            method: 'GET',
            path: '/box/point/inventory/list',
            body: $payload,
            contentType: $version->value,
            accept: $version->value,
        );
    }

    public function getResendDispatchAccessCodeCommand(string $packageNo, string $uuid): ApiResponse
    {
        $path = '/box/point/packages/' . $this->encodePath($packageNo)
            . '/resend-dispatch-access-code/' . $this->encodePath($uuid);

        return $this->transport->request('GET', $path);
    }

    /**
     * @param array<string, mixed>|JsonSerializable $payload
     */
    public function putResendDispatchAccessCodeCommand(
        string $packageNo,
        string $uuid,
        array|JsonSerializable $payload,
        ?string $phoneNumber = null,
    ): ApiResponse {
        $path = '/box/point/packages/' . $this->encodePath($packageNo)
            . '/resend-dispatch-access-code/' . $this->encodePath($uuid);

        return $this->transport->request(
            method: 'PUT',
            path: $path,
            query: ['phone_number' => $phoneNumber],
            body: $payload,
        );
    }

    public function getReturnCommand(string $packageNo, string $uuid): ApiResponse
    {
        return $this->transport->request(
            'GET',
            '/box/point/packages/' . $this->encodePath($packageNo) . '/return/' . $this->encodePath($uuid),
        );
    }

    public function putReturnCommand(string $packageNo, string $uuid): ApiResponse
    {
        return $this->transport->request(
            'PUT',
            '/box/point/packages/' . $this->encodePath($packageNo) . '/return/' . $this->encodePath($uuid),
        );
    }

    public function getPrepareStoragePackageCommand(string $uuid): ApiResponse
    {
        return $this->transport->request('GET', '/box/point/packages/' . $this->encodePath($uuid));
    }

    /**
     * @param array<string, mixed>|JsonSerializable $payload
     */
    public function putPrepareStoragePackageCommand(string $uuid, array|JsonSerializable $payload): ApiResponse
    {
        return $this->transport->request(
            method: 'PUT',
            path: '/box/point/packages/' . $this->encodePath($uuid),
            body: $payload,
        );
    }

    public function getPrintDocumentsCommand(string $uuid): ApiResponse
    {
        return $this->transport->request('GET', '/box/print-documents/' . $this->encodePath($uuid));
    }

    /**
     * @param array<string, mixed>|JsonSerializable $payload
     */
    public function putPrintDocumentsCommand(string $uuid, array|JsonSerializable $payload): ApiResponse
    {
        return $this->transport->request(
            method: 'PUT',
            path: '/box/print-documents/' . $this->encodePath($uuid),
            body: $payload,
        );
    }

    public function getTrainingModeCommand(string $uuid): ApiResponse
    {
        return $this->transport->request('GET', '/box/point/training-mode/' . $this->encodePath($uuid));
    }

    /**
     * @param array<string, mixed>|JsonSerializable $payload
     */
    public function putTrainingModeCommand(string $uuid, array|JsonSerializable $payload): ApiResponse
    {
        return $this->transport->request(
            method: 'PUT',
            path: '/box/point/training-mode/' . $this->encodePath($uuid),
            body: $payload,
        );
    }
}
