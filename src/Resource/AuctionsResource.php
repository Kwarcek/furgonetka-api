<?php

declare(strict_types=1);

namespace Kwarcek\FurgonetkaApi\Resource;

use JsonSerializable;
use Kwarcek\FurgonetkaApi\Enum\AuctionOpinionType;
use Kwarcek\FurgonetkaApi\Http\ApiResponse;

final readonly class AuctionsResource extends AbstractResource
{
    /**
     * @param array<string, mixed>|JsonSerializable $payload
     */
    public function addDiscussionEntry(int $packagesId, int $roomId, array|JsonSerializable $payload): ApiResponse
    {
        $path = '/auctions/' . $this->encodePath($packagesId)
            . '/discussions/' . $this->encodePath($roomId) . '/entry';

        return $this->transport->request(
            method: 'POST',
            path: $path,
            body: $payload,
        );
    }

    public function getAuctionDetails(int $packagesId): ApiResponse
    {
        return $this->transport->request('GET', '/auctions/' . $this->encodePath($packagesId));
    }

    public function getDiscussion(int $packagesId, int $roomId, ?int $lastEntryId = null): ApiResponse
    {
        return $this->transport->request(
            method: 'GET',
            path: '/auctions/' . $this->encodePath($packagesId) . '/discussions/' . $this->encodePath($roomId),
            query: ['last_entry_id' => $lastEntryId],
        );
    }

    public function extendAuction(int $packagesId): ApiResponse
    {
        return $this->transport->request('POST', '/auctions/extend/' . $this->encodePath($packagesId));
    }

    /**
     * @param array<string, mixed>|JsonSerializable $payload
     */
    public function decideOffer(int $offerId, array|JsonSerializable $payload): ApiResponse
    {
        return $this->transport->request(
            method: 'PUT',
            path: '/auctions/offers/' . $this->encodePath($offerId),
            body: $payload,
        );
    }

    /**
     * @param array<string, mixed>|JsonSerializable $payload
     */
    public function rateCompany(int $packagesId, array|JsonSerializable $payload): ApiResponse
    {
        return $this->transport->request(
            method: 'POST',
            path: '/auctions/' . $this->encodePath($packagesId) . '/rate',
            body: $payload,
        );
    }

    public function getUserOpinions(
        int $companyId,
        ?int $limit = null,
        AuctionOpinionType|string|null $type = null,
        ?int $lastId = null,
    ): ApiResponse {
        return $this->transport->request(
            method: 'GET',
            path: '/auctions/user-opinions/' . $this->encodePath($companyId),
            query: [
                'limit' => $limit,
                'type' => $type,
                'last_id' => $lastId,
            ],
        );
    }
}
