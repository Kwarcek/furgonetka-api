<?php

declare(strict_types=1);

namespace Kwarcek\FurgonetkaApi\Resource;

use JsonSerializable;
use Kwarcek\FurgonetkaApi\Http\ApiResponse;
use Kwarcek\FurgonetkaApi\Http\MultipartFile;

final readonly class ParcelLockersResource extends AbstractResource
{
    /**
     * @param array<string, mixed>|JsonSerializable $userData
     * @param array<string, mixed>|JsonSerializable $parcelLockerData
     * @param array<string, mixed>|JsonSerializable $agreements
     * @param list<MultipartFile> $files
     */
    public function submitApplication(
        array|JsonSerializable $userData,
        array|JsonSerializable $parcelLockerData,
        array|JsonSerializable $agreements,
        array $files,
    ): ApiResponse {
        return $this->transport->multipart(
            method: 'POST',
            path: '/parcel-locker-application',
            fields: [
                'user_data' => $userData,
                'parcel_locker_data' => $parcelLockerData,
                'agreements' => $agreements,
            ],
            files: [
                'files' => $files,
            ],
            accept: 'text/plain; charset=utf-8',
        );
    }
}
