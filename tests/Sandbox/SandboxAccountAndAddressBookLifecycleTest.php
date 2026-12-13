<?php

declare(strict_types=1);

namespace Kwarcek\FurgonetkaApi\Tests\Sandbox;

use Kwarcek\FurgonetkaApi\Enum\ApiVersion;
use Kwarcek\FurgonetkaApi\Enum\BalanceEffect;
use Kwarcek\FurgonetkaApi\Enum\BalanceProduct;
use Kwarcek\FurgonetkaApi\Exception\ValidationException;

final class SandboxAccountAndAddressBookLifecycleTest extends SandboxTestCase
{
    public function testAccountAndPrintingReadActions(): void
    {
        $client = $this->requireUserClient();

        self::assertSame(200, $client->account()->getCompanies()->statusCode);
        self::assertSame(200, $client->account()->getServices()->statusCode);
        self::assertSame(200, $client->account()->getServicesAgreements()->statusCode);
        self::assertSame(200, $client->account()->getNotifications()->statusCode);
        self::assertSame(200, $client->account()->getAdvancedSettings(ApiVersion::V1)->statusCode);
        self::assertSame(200, $client->account()->getAdvancedSettings(ApiVersion::V2)->statusCode);

        $balance = $client->account()->getBalance(
            page: 1,
            items: 5,
            balanceEffect: BalanceEffect::Minus,
            product: BalanceProduct::CourierServices,
        );
        self::assertSame(200, $balance->statusCode);

        $blacklist = $client->account()->checkEmailBlacklist('sandbox-check@furgonetka.pl');
        self::assertSame(200, $blacklist->statusCode);

        self::assertSame(200, $client->account()->getMembers()->statusCode);
        self::assertSame(200, $client->account()->getGeneralNotificationSettings()->statusCode);
        self::assertSame(200, $client->account()->getShippingNotificationSettings()->statusCode);
        self::assertSame(200, $client->account()->getWebhookNotificationSettings()->statusCode);
        self::assertSame(200, $client->account()->getWebhookLogs()->statusCode);
        self::assertSame(200, $client->account()->getPlannedPricelistChanges()->statusCode);
        self::assertSame(200, $client->printing()->getPrinters()->statusCode);
    }

    public function testAddressBookValidateCreateReadSearchUpdateAndDeleteLifecycle(): void
    {
        $client = $this->requireUserClient();

        try {
            $client->account()->validateAddressBookEntry([]);
            self::fail('Oczekiwano wyjątku ValidationException dla pustych danych adresu.');
        } catch (ValidationException $e) {
            self::assertSame(400, $e->statusCode);
            self::assertNotEmpty($e->errors);
        }

        $uniqueTag = substr(bin2hex(random_bytes(4)), 0, 8);
        $entryPayload = [
            'company' => 'Sandbox SDK ' . $uniqueTag,
            'name' => 'Jan Testowy',
            'street' => 'Marszałkowska 10',
            'postcode' => '00-001',
            'city' => 'Warszawa',
            'country_code' => 'PL',
            'phone' => '500100200',
            'email' => 'sandbox.' . $uniqueTag . '@example.com',
        ];

        $validateRes = $client->account()->validateAddressBookEntry($entryPayload);
        self::assertContains($validateRes->statusCode, [200, 204]);

        $created = $client->account()->addAddressBookEntry($entryPayload)->toArray();
        $entryId = $this->extractAddressId($created);
        self::assertGreaterThan(0, $entryId);

        try {
            $fetched = $client->account()->getAddressBookEntry($entryId);
            self::assertSame(200, $fetched->statusCode);

            $searched = $client->account()->getAddressBook(
                page: 1,
                search: $uniqueTag,
                ids: [$entryId],
                onlyDefaultPickup: false,
            );
            self::assertSame(200, $searched->statusCode);

            $updatedPayload = $entryPayload;
            $updatedPayload['street'] = 'Marszałkowska 12';
            $updateRes = $client->account()->updateAddressBookEntry($entryId, $updatedPayload);
            self::assertContains($updateRes->statusCode, [200, 204]);
        } finally {
            $deleteRes = $client->account()->deleteAddressBookEntries([
                'entries' => [
                    ['id' => $entryId],
                ],
            ]);
            self::assertContains($deleteRes->statusCode, [200, 204]);
        }
    }

    /**
     * @param array<mixed> $data
     */
    private function extractAddressId(array $data): int
    {
        if (isset($data['id']) && is_int($data['id'])) {
            return $data['id'];
        }

        if (isset($data['address_id']) && is_int($data['address_id'])) {
            return $data['address_id'];
        }

        if (isset($data['entry']) && is_array($data['entry']) && isset($data['entry']['id']) && is_int($data['entry']['id'])) {
            return $data['entry']['id'];
        }

        return 0;
    }
}
