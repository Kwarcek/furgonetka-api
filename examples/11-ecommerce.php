<?php

declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';

use Kwarcek\FurgonetkaApi\Exception\ApiException;
use Kwarcek\FurgonetkaApi\Http\MultipartFile;

try {
    $client = exampleClient();

    $domain = exampleEnv('EXAMPLE_SHOP_DOMAIN') ?? 'sandbox-probe.example';
    $clientUuid = null;

    try {
        $registered = $client->ecommerceMap()->registerClient([
            'domains' => [$domain],
        ])->toArray();
        foreach (['uuid', 'client_uuid', 'id'] as $key) {
            if (isset($registered[$key]) && is_string($registered[$key])) {
                $clientUuid = $registered[$key];
                break;
            }
        }
        exampleSay('registerClient: ' . ($clientUuid !== null ? 'uuid=' . $clientUuid : 'created'));
    } catch (ApiException $e) {
        exampleSay('registerClient: HTTP ' . $e->statusCode . ' (domain may already be registered)');
        $clientUuid = exampleEnv('EXAMPLE_ECOMMERCE_CLIENT_UUID');
    }

    exampleSay('listClients: HTTP ' . $client->ecommerceMap()->listClients()->statusCode);

    if ($clientUuid !== null) {
        try {
            $client->ecommerceMap()->regenerateClientKey($clientUuid);
            exampleSay('regenerateClientKey: OK (distribute the new key to the shop)');

            $client->ecommerceMap()->updateClientDomains($clientUuid, [
                'domains' => [$domain, 'www.' . $domain],
            ]);
            exampleSay('updateClientDomains: OK');
        } catch (ApiException $e) {
            exampleSay('Client key/domain update: HTTP ' . $e->statusCode);
        } finally {
            $client->ecommerceMap()->deactivateClient($clientUuid);
            exampleSay('deactivateClient (cleanup): OK');
        }
    } else {
        exampleSay('Key rotation/domain update skipped (no client UUID)');
    }

    $shopDomain = exampleEnv('EXAMPLE_SHOP_DOMAIN') ?? 'example.com';
    $returnUrl = $client->ecommerceReturns()->buildReturnFormUrl(
        shopDomain: $shopDomain,
        userEmail: 'klient@example.com',
        orderNumber: 'EXAMPLE-100',
    );
    exampleSay('buildReturnFormUrl: ' . $returnUrl);

    try {
        $response = $client->ecommerceReturns()->getReturnRoute(
            shopDomain: $shopDomain,
            userEmail: 'klient@example.com',
            orderNumber: 'EXAMPLE-100',
        );
        exampleSay('getReturnRoute: HTTP ' . $response->statusCode);
    } catch (ApiException $e) {
        exampleSay('getReturnRoute: HTTP ' . $e->statusCode . ' (expected for unregistered domains)');
    }

    try {
        $client->parcelLockers()->submitApplication(
            userData: [
                'email' => 'jan@example.com',
                'phone' => '500100200',
            ],
            parcelLockerData: [
                'street' => 'Polna 1',
                'postcode' => '00-001',
                'city' => 'Warszawa',
                'size' => 'medium',
            ],
            agreements: ['rodo' => true],
            files: [new MultipartFile(filename: 'location.jpg', contents: 'jpeg-bytes', contentType: 'image/jpeg')],
        );
        exampleSay('submitApplication (parcel locker): accepted');
    } catch (ApiException $e) {
        exampleSay('submitApplication: HTTP ' . $e->statusCode . ' (validation depends on current campaign rules)');
    }

    exampleSay('11-ecommerce.php finished');
} catch (Throwable $e) {
    exampleFailed($e);
}
