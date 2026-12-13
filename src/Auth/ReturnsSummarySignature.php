<?php

declare(strict_types=1);

namespace Kwarcek\FurgonetkaApi\Auth;

use SensitiveParameter;

final readonly class ReturnsSummarySignature
{
    public static function generate(
        int|string $companyId,
        string $returnUuid,
        string $configurationUuid,
        #[SensitiveParameter]
        string $secretKey,
    ): string {
        $payload = $companyId . $returnUuid . $configurationUuid;

        return hash_hmac('sha256', $payload, $secretKey);
    }

    public static function authorizationHeader(
        int|string $companyId,
        string $returnUuid,
        string $configurationUuid,
        #[SensitiveParameter]
        string $secretKey,
    ): string {
        return 'Bearer ' . self::generate($companyId, $returnUuid, $configurationUuid, $secretKey);
    }

    public static function verify(
        string $signature,
        int|string $companyId,
        string $returnUuid,
        string $configurationUuid,
        #[SensitiveParameter]
        string $secretKey,
    ): bool {
        $expected = self::generate($companyId, $returnUuid, $configurationUuid, $secretKey);

        return hash_equals($expected, $signature);
    }
}
