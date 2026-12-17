<?php

declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';

use Kwarcek\FurgonetkaApi\Enum\RegulationsType;
use Kwarcek\FurgonetkaApi\Exception\ApiException;
use Kwarcek\FurgonetkaApi\Http\ApiResponse;

try {
    $client = exampleClient();

    exampleSay('getChannels (default amount): HTTP ' . $client->payments()->getChannels()->statusCode);
    exampleSay('getChannels (100.00): HTTP ' . $client->payments()->getChannels(100.0)->statusCode);

    $paymentId = null;
    try {
        $created = $client->payments()->createPayment([
            'amount' => 100.0,
            'channel' => 1,
            'return_url' => 'https://example.com/payment-return',
        ])->toArray();
        foreach (['payment_id', 'id'] as $key) {
            if (isset($created[$key]) && is_numeric($created[$key])) {
                $paymentId = (int) $created[$key];
                break;
            }
        }
        exampleSay('createPayment: ' . ($paymentId !== null ? 'id=' . $paymentId : 'created'));
    } catch (ApiException $e) {
        exampleSay('createPayment: HTTP ' . $e->statusCode . ' (payload depends on the chosen channel — see schema)');
    }

    if ($paymentId !== null) {
        $status = $client->payments()->getPaymentStatus($paymentId);
        exampleSay('getPaymentStatus: HTTP ' . $status->statusCode . ' body=' . $status->rawBody);
    }

    $channelsData = $client->payments()->getChannels()->toArray();
    $channelsList = isset($channelsData['channels']) && is_array($channelsData['channels'])
        ? $channelsData['channels']
        : [];
    $firstChannel = $channelsList[0] ?? null;
    $channelId = is_array($firstChannel) && isset($firstChannel['id']) && is_int($firstChannel['id'])
        ? $firstChannel['id']
        : 1;
    $unaccepted = $client->payments()->getUnacceptedPaymentRegulations($channelId)->toArray();
    exampleSay('getUnacceptedPaymentRegulations: ' . count($unaccepted) . ' entries');

    $regulations = $client->regulations()->getRegulations(RegulationsType::Settings)->toArray();
    exampleSay('getRegulations: ' . json_encode(array_keys($regulations)) . '');

    if ((exampleEnv('EXAMPLE_ACCEPT_REGULATIONS') ?? 'false') !== 'true') {
        exampleSay(
            'acceptRegulations skipped (show changes to the user first; '
            . 'set EXAMPLE_ACCEPT_REGULATIONS=true to run)',
        );
    } else {
        $client->regulations()->acceptRegulations([
            'regulations' => $unaccepted['regulations'] ?? $unaccepted,
        ]);
        exampleSay('acceptRegulations: OK');
    }

    $partner = exampleEnv('EXAMPLE_PARTNER_NAME') ?? 'sandbox';
    $commandUuid = exampleUuid();
    try {
        $client->partner()->registerPartnerCommand($partner, $commandUuid, [
            'email' => exampleEnv('EXAMPLE_PARTNER_EMAIL') ?? 'partner+nodata@example.com',
            'identifier' => exampleEnv('EXAMPLE_PARTNER_IDENTIFIER') ?? 'example-partner',
        ]);
        examplePollCommand(
            static fn (): ApiResponse => $client->partner()->getRegisterPartnerCommand($partner, $commandUuid),
            'partner registration',
        );
    } catch (ApiException $e) {
        exampleSay('Partner registration command: HTTP ' . $e->statusCode . ' (requires partner programme access)');
    }

    exampleSay('12-payments-regulations-partner.php finished');
} catch (Throwable $e) {
    exampleFailed($e);
}
