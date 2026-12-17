<?php

declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';

use Kwarcek\FurgonetkaApi\Dto\Account\AddressBookEntryRequest;
use Kwarcek\FurgonetkaApi\Exception\ApiException;
use Kwarcek\FurgonetkaApi\Exception\ValidationException;

try {
    $client = exampleClient();
    $tag = substr(bin2hex(random_bytes(4)), 0, 8);

    $entry = new AddressBookEntryRequest(
        company: 'Example ' . $tag,
        name: 'Jan Example',
        email: 'jan.' . $tag . '@example.com',
        street: 'Marszałkowska 10',
        buildingNumber: '10',
        flatNumber: '5',
        postcode: '00-001',
        city: 'Warszawa',
        countryCode: 'PL',
        phone: '500100200',
    );

    try {
        $client->account()->validateAddressBookEntry([
            'company' => 'Example',
            'postcode' => 'INVALID',
            'city' => 'Warszawa',
        ]);
        exampleSay('validateAddressBookEntry (invalid): unexpectedly accepted');
    } catch (ValidationException $e) {
        foreach ($e->errors as $error) {
            exampleSay('  validation error: ' . ($error->path ?? '') . ' — ' . ($error->message ?? ''));
        }
    }

    $client->account()->validateAddressBookEntry($entry);
    exampleSay('validateAddressBookEntry (DTO): OK');

    $created = $client->account()->addAddressBookEntry($entry)->toArray();
    $rawEntryId = $created['id'] ?? $created['address_id'] ?? null;
    $entryId = is_int($rawEntryId)
        ? $rawEntryId
        : (is_string($rawEntryId) && ctype_digit($rawEntryId) ? (int) $rawEntryId : 0);
    if ($entryId === 0) {
        throw new RuntimeException('No address-book id in create response: ' . json_encode($created));
    }
    exampleSay('addAddressBookEntry: id=' . $entryId);

    try {
        exampleSay('getAddressBookEntry: HTTP ' . $client->account()->getAddressBookEntry($entryId)->statusCode);

        $list = $client->account()->getAddressBook(page: 1, search: $tag, ids: [$entryId]);
        exampleSay('getAddressBook (search by tag): HTTP ' . $list->statusCode);

        $client->account()->updateAddressBookEntry($entryId, new AddressBookEntryRequest(
            company: 'Example updated ' . $tag,
            street: 'Marszałkowska 12',
            postcode: '00-001',
            city: 'Warszawa',
            countryCode: 'PL',
        ));
        exampleSay('updateAddressBookEntry (DTO): OK');
    } finally {
        $client->account()->deleteAddressBookEntries(['entries' => [['id' => $entryId]]]);
        exampleSay('deleteAddressBookEntries (cleanup): OK');
    }

    $templates = $client->account()->getPackageTemplates()->toArray();
    exampleSay('getPackageTemplates: ' . count($templates) . ' top-level entries');

    $templateId = null;
    try {
        $createdTemplate = $client->account()->addPackageTemplate([
            'name' => 'Example box ' . $tag,
            'type' => 'package',
            'parcels' => [['width' => 20, 'depth' => 30, 'height' => 15, 'weight' => 2.5]],
        ])->toArray();
        foreach (['id', 'template_id', 'package_template_id'] as $key) {
            if (isset($createdTemplate[$key]) && is_numeric($createdTemplate[$key])) {
                $templateId = (int) $createdTemplate[$key];
                break;
            }
        }
        exampleSay('addPackageTemplate: ' . ($templateId !== null ? 'id=' . $templateId : 'created (id key differs)'));

        if ($templateId !== null) {
            $client->account()->updatePackageTemplate($templateId, ['name' => 'Example box updated ' . $tag]);
            exampleSay('updatePackageTemplate: OK');
        }
    } catch (ApiException $e) {
        exampleSay('Package templates: HTTP ' . $e->statusCode . ' (feature may be disabled on this account)');
    } finally {
        if ($templateId !== null) {
            $client->account()->deletePackageTemplate($templateId);
            exampleSay('deletePackageTemplate (cleanup): OK');
        }
    }

    try {
        $client->account()->deleteMassPackageTemplates(['templates_ids' => [999999999]]);
        exampleSay('deleteMassPackageTemplates: OK');
    } catch (ApiException $e) {
        exampleSay('deleteMassPackageTemplates: HTTP ' . $e->statusCode . ' (expected for unknown ids)');
    }

    exampleSay('06-address-book.php finished');
} catch (Throwable $e) {
    exampleFailed($e);
}
