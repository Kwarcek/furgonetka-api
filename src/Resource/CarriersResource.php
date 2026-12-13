<?php

declare(strict_types=1);

namespace Kwarcek\FurgonetkaApi\Resource;

use Deprecated;
use JsonSerializable;
use Kwarcek\FurgonetkaApi\Http\ApiResponse;

final readonly class CarriersResource extends AbstractResource
{
    /**
     * @param array<string, mixed>|JsonSerializable $payload
     */
    public function saveAmbroExpressAgreement(string $uuid, array|JsonSerializable $payload): ApiResponse
    {
        return $this->transport->request(
            'PUT',
            '/account/service-command/ambro-express/' . $this->encodePath($uuid),
            body: $payload,
        );
    }

    /**
     * @param array<string, mixed>|JsonSerializable $payload
     */
    public function saveDhlAgreement(string $uuid, array|JsonSerializable $payload): ApiResponse
    {
        return $this->transport->request(
            'PUT',
            '/account/service-command/dhl/' . $this->encodePath($uuid),
            body: $payload,
        );
    }

    /**
     * @param array<string, mixed>|JsonSerializable $payload
     */
    public function saveDpdAgreement(string $uuid, array|JsonSerializable $payload): ApiResponse
    {
        return $this->transport->request(
            'PUT',
            '/account/service-command/dpd/' . $this->encodePath($uuid),
            body: $payload,
        );
    }

    /**
     * @param array<string, mixed>|JsonSerializable $payload
     */
    #[Deprecated(message: 'Marked deprecated in official Furgonetka OpenAPI specification.')]
    public function saveFedexAgreement(string $uuid, array|JsonSerializable $payload): ApiResponse
    {
        return $this->transport->request(
            'PUT',
            '/account/service-command/fedex/' . $this->encodePath($uuid),
            body: $payload,
        );
    }

    /**
     * @param array<string, mixed>|JsonSerializable $payload
     */
    public function saveGlsAgreement(string $uuid, array|JsonSerializable $payload): ApiResponse
    {
        return $this->transport->request(
            'PUT',
            '/account/service-command/gls/' . $this->encodePath($uuid),
            body: $payload,
        );
    }

    /**
     * @param array<string, mixed>|JsonSerializable $payload
     */
    public function saveInpostAgreement(string $uuid, array|JsonSerializable $payload): ApiResponse
    {
        return $this->transport->request(
            'PUT',
            '/account/service-command/inpost/' . $this->encodePath($uuid),
            body: $payload,
        );
    }

    /**
     * @param array<string, mixed>|JsonSerializable $payload
     */
    public function saveOrlenAgreement(string $uuid, array|JsonSerializable $payload): ApiResponse
    {
        return $this->transport->request(
            'PUT',
            '/account/service-command/orlen/' . $this->encodePath($uuid),
            body: $payload,
        );
    }

    /**
     * @param array<string, mixed>|JsonSerializable $payload
     */
    public function savePocztaAgreement(string $uuid, array|JsonSerializable $payload): ApiResponse
    {
        return $this->transport->request(
            'PUT',
            '/account/service-command/poczta/' . $this->encodePath($uuid),
            body: $payload,
        );
    }

    /**
     * @param array<string, mixed>|JsonSerializable $payload
     */
    public function saveSpxAgreement(string $uuid, array|JsonSerializable $payload): ApiResponse
    {
        return $this->transport->request(
            'PUT',
            '/account/service-command/spx/' . $this->encodePath($uuid),
            body: $payload,
        );
    }

    /**
     * @param array<string, mixed>|JsonSerializable $payload
     */
    #[Deprecated(message: 'Marked deprecated in official Furgonetka OpenAPI specification.')]
    public function saveSwiatPrzesylekAgreement(string $uuid, array|JsonSerializable $payload): ApiResponse
    {
        return $this->transport->request(
            'PUT',
            '/account/service-command/swiatprzesylek/' . $this->encodePath($uuid),
            body: $payload,
        );
    }

    /**
     * @param array<string, mixed>|JsonSerializable $payload
     */
    public function saveUpsAgreement(string $uuid, array|JsonSerializable $payload): ApiResponse
    {
        return $this->transport->request(
            'PUT',
            '/account/service-command/ups/' . $this->encodePath($uuid),
            body: $payload,
        );
    }

    /**
     * @param array<string, mixed>|JsonSerializable $payload
     */
    public function saveWzaAgreement(string $uuid, array|JsonSerializable $payload): ApiResponse
    {
        return $this->transport->request(
            'PUT',
            '/account/service-command/wza/' . $this->encodePath($uuid),
            body: $payload,
        );
    }

    public function getServiceCommand(string $uuid): ApiResponse
    {
        return $this->transport->request('GET', '/account/service-command/' . $this->encodePath($uuid));
    }

    public function getInpostDispatchPoints(int $agreementId): ApiResponse
    {
        return $this->transport->request(
            'GET',
            '/account/services-agreements/inpost/' . $this->encodePath($agreementId) . '/dispatch-points',
        );
    }

    public function getInpostDispatchPointsSyncCommand(string $uuid): ApiResponse
    {
        return $this->transport->request(
            'GET',
            '/account/services-agreements/inpost/dispatch-points-sync/' . $this->encodePath($uuid),
        );
    }

    /**
     * @param array<string, mixed>|JsonSerializable $payload
     */
    public function syncInpostDispatchPointsCommand(string $uuid, array|JsonSerializable $payload): ApiResponse
    {
        return $this->transport->request(
            method: 'PUT',
            path: '/account/services-agreements/inpost/dispatch-points-sync/' . $this->encodePath($uuid),
            body: $payload,
        );
    }

    public function getPocztaPostOfficesCommand(string $uuid): ApiResponse
    {
        return $this->transport->request(
            'GET',
            '/account/services-agreements/poczta/post-offices-command/' . $this->encodePath($uuid),
        );
    }

    /**
     * @param array<string, mixed>|JsonSerializable $payload
     */
    public function fetchPocztaPostOfficesCommand(string $uuid, array|JsonSerializable $payload): ApiResponse
    {
        return $this->transport->request(
            method: 'PUT',
            path: '/account/services-agreements/poczta/post-offices-command/' . $this->encodePath($uuid),
            body: $payload,
        );
    }

    public function getPocztaRefreshServicesCommand(string $uuid): ApiResponse
    {
        return $this->transport->request(
            'GET',
            '/account/services-agreements/poczta/refresh-services-command/' . $this->encodePath($uuid),
        );
    }

    /**
     * @param array<string, mixed>|JsonSerializable $payload
     */
    public function refreshPocztaServicesCommand(string $uuid, array|JsonSerializable $payload): ApiResponse
    {
        return $this->transport->request(
            method: 'PUT',
            path: '/account/services-agreements/poczta/refresh-services-command/' . $this->encodePath($uuid),
            body: $payload,
        );
    }

    public function getPocztaServices(int $agreementId): ApiResponse
    {
        return $this->transport->request(
            'GET',
            '/account/services-agreements/poczta/' . $this->encodePath($agreementId) . '/services',
        );
    }

    public function deleteServiceAgreement(int|string $serviceId): ApiResponse
    {
        return $this->transport->request(
            method: 'DELETE',
            path: '/account/service-delete/' . $this->encodePath($serviceId),
            accept: 'text/plain; charset=utf-8',
        );
    }

    public function getAmbroExpressAgreement(int|string $serviceId): ApiResponse
    {
        return $this->transport->request('GET', '/account/service/ambro-express/' . $this->encodePath($serviceId));
    }

    public function getDhlAgreement(int|string $serviceId): ApiResponse
    {
        return $this->transport->request('GET', '/account/service/dhl/' . $this->encodePath($serviceId));
    }

    public function getDpdAgreement(int|string $serviceId): ApiResponse
    {
        return $this->transport->request('GET', '/account/service/dpd/' . $this->encodePath($serviceId));
    }

    public function getFedexAgreement(int|string $serviceId): ApiResponse
    {
        return $this->transport->request('GET', '/account/service/fedex/' . $this->encodePath($serviceId));
    }

    public function getGlsAgreement(int|string $serviceId): ApiResponse
    {
        return $this->transport->request('GET', '/account/service/gls/' . $this->encodePath($serviceId));
    }

    public function getInpostAgreement(int|string $serviceId): ApiResponse
    {
        return $this->transport->request('GET', '/account/service/inpost/' . $this->encodePath($serviceId));
    }

    public function getOrlenAgreement(int|string $serviceId): ApiResponse
    {
        return $this->transport->request('GET', '/account/service/orlen/' . $this->encodePath($serviceId));
    }

    public function getPocztaAgreement(int|string $serviceId): ApiResponse
    {
        return $this->transport->request('GET', '/account/service/poczta/' . $this->encodePath($serviceId));
    }

    public function getSpxAgreement(int|string $serviceId): ApiResponse
    {
        return $this->transport->request('GET', '/account/service/spx/' . $this->encodePath($serviceId));
    }

    #[Deprecated(message: 'Marked deprecated in official Furgonetka OpenAPI specification.')]
    public function getSwiatPrzesylekAgreement(int|string $serviceId): ApiResponse
    {
        return $this->transport->request('GET', '/account/service/swiatprzesylek/' . $this->encodePath($serviceId));
    }

    public function getUpsAgreement(int|string $serviceId): ApiResponse
    {
        return $this->transport->request('GET', '/account/service/ups/' . $this->encodePath($serviceId));
    }

    public function getWzaAgreement(int|string $serviceId): ApiResponse
    {
        return $this->transport->request('GET', '/account/service/wza/' . $this->encodePath($serviceId));
    }
}
