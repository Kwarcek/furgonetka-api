<?php

declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';

use Kwarcek\FurgonetkaApi\Exception\ApiException;
use Kwarcek\FurgonetkaApi\Http\ApiResponse;
use Kwarcek\FurgonetkaApi\Http\MultipartFile;

try {
    $client = exampleClient();

    $fileUuid = exampleUuid();
    $tinyPng = base64_decode(
        'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==',
        true,
    );
    if ($tinyPng !== '') {
        $client->files()->uploadFile(
            uuid: $fileUuid,
            file: new MultipartFile(
                filename: 'example-photo.png',
                contents: $tinyPng,
                contentType: 'image/png',
            ),
            type: 'packagePhoto',
        );
        exampleSay('uploadFile: accepted');

        examplePollCommand(
            static fn (): ApiResponse => $client->files()->getFileCommands([$fileUuid]),
            'file upload',
        );
    }

    $summary = $client->packages()->getFileImportSummary();
    exampleSay('getFileImportSummary: HTTP ' . $summary->statusCode);

    try {
        $client->packages()->importPackagesFromFile(['files_uuids' => [$fileUuid]]);
        exampleSay('importPackagesFromFile: accepted');
    } catch (ApiException $e) {
        exampleSay(
            'importPackagesFromFile: HTTP '
            . $e->statusCode
            . ' (the uploaded PNG is not a valid import file — expected)',
        );
    }

    $client->packages()->deleteFileImportErrors(['rows_ids' => [999999999]]);
    exampleSay('deleteFileImportErrors: OK');

    exampleSay('getPrinters: HTTP ' . $client->printing()->getPrinters()->statusCode);

    try {
        $client->printing()->printDocumentsUsingApplication(exampleUuid(), [
            'packages_ids' => [1],
            'documents_type' => 'all',
            'documents_format' => 'pdfa6',
            'printer' => 'default',
            'ignore_packages_without_documents' => true,
        ]);
        exampleSay('printDocumentsUsingApplication: accepted');
    } catch (ApiException $e) {
        exampleSay(
            'printDocumentsUsingApplication: HTTP '
            . $e->statusCode
            . ' (requires a registered desktop printer app)',
        );
    }

    if ((exampleEnv('EXAMPLE_ALLOW_DESTRUCTIVE') ?? 'false') === 'true') {
        $client->printing()->deletePrinters();
        exampleSay('deletePrinters: OK');
    } else {
        exampleSay('deletePrinters skipped (EXAMPLE_ALLOW_DESTRUCTIVE=true to enable)');
    }

    exampleSay('10-files-printing.php finished');
} catch (Throwable $e) {
    exampleFailed($e);
}
