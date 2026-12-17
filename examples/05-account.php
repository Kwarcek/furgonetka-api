<?php

declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';

use Kwarcek\FurgonetkaApi\Enum\ApiVersion;
use Kwarcek\FurgonetkaApi\Enum\BalanceEffect;
use Kwarcek\FurgonetkaApi\Enum\BalanceProduct;
use Kwarcek\FurgonetkaApi\Enum\StatementPlace;
use Kwarcek\FurgonetkaApi\Exception\ApiException;
use Kwarcek\FurgonetkaApi\Http\ApiResponse;

try {
    $client = exampleClient();
    $account = $client->account();

    exampleSay('Companies: HTTP ' . $account->getCompanies()->statusCode);
    exampleSay('Services: HTTP ' . $account->getServices()->statusCode);
    exampleSay('Services agreements: HTTP ' . $account->getServicesAgreements()->statusCode);
    exampleSay('Notifications: HTTP ' . $account->getNotifications()->statusCode);
    exampleSay('Planned pricelist changes: HTTP ' . $account->getPlannedPricelistChanges()->statusCode);

    exampleSay('getDictionary: HTTP ' . $client->configuration()->getDictionary()->statusCode);
    exampleSay(
        'getServicesStatements: HTTP '
        . $client->configuration()->getServicesStatements(['country_relation' => 'national'])->statusCode,
    );
    $v2Statements = $client->configuration()->getServicesStatements(
        ['country_relation' => 'national'],
        ApiVersion::V2,
    );
    exampleSay('getServicesStatements V2: HTTP ' . $v2Statements->statusCode);
    exampleSay(
        'getStatements(order summary): HTTP '
        . $client->configuration()->getStatements(StatementPlace::OrderSummary)->statusCode,
    );
    exampleSay('Email blacklist check: HTTP ' . $account->checkEmailBlacklist('sandbox@example.com')->statusCode);

    $balance = $account->getBalance(
        page: 1,
        items: 20,
        balanceEffect: BalanceEffect::Minus,
        product: BalanceProduct::CourierServices,
    );
    exampleSay('Balance (courier services, debits): HTTP ' . $balance->statusCode);

    foreach ([ApiVersion::V1, ApiVersion::V2] as $version) {
        $current = $account->getAdvancedSettings($version)->toArray();
        exampleSay('Advanced settings ' . $version->value . ': keys=' . implode(',', array_keys($current)));
    }
    $account->saveAdvancedSettings(['auto_order' => false]);
    exampleSay('saveAdvancedSettings: OK');

    exampleSay('General notification settings: HTTP ' . $account->getGeneralNotificationSettings()->statusCode);
    exampleSay('Shipping notification settings: HTTP ' . $account->getShippingNotificationSettings()->statusCode);
    exampleSay('Webhook notification settings: HTTP ' . $account->getWebhookNotificationSettings()->statusCode);
    exampleSay('Webhook logs: HTTP ' . $account->getWebhookLogs()->statusCode);

    $account->saveNotificationSettings([
        'orderNotifications' => [],
        'trackingNotifications' => [],
    ]);
    exampleSay('saveNotificationSettings: OK');

    $webhookUuid = exampleUuid();
    $webhookCalls = [
        'getWebhookResendCommand' => fn (): ApiResponse => $account->getWebhookResendCommand($webhookUuid),
        'resendWebhookCommand' => fn (): ApiResponse => $account->resendWebhookCommand($webhookUuid, []),
        'getWebhookCheckCommand' => fn (): ApiResponse => $account->getWebhookCheckCommand($webhookUuid),
        'checkWebhookCommand' => fn (): ApiResponse => $account->checkWebhookCommand($webhookUuid, [
            'webhookUrl' => 'https://example.com/webhook99',
            'webhookToken' => 'example-token',
            'webhookFormat' => 'json',
        ]),
    ];
    foreach ($webhookCalls as $label => $call) {
        try {
            $call();
            exampleSay($label . ': OK');
        } catch (ApiException $e) {
            exampleSay($label . ': HTTP ' . $e->statusCode . ' (expected for an unknown delivery UUID)');
        }
    }

    $account->savePrintingSettings(['page_format' => 'A6', 'file_format' => 'pdf']);
    exampleSay('savePrintingSettings: OK');

    exampleSay('Members: HTTP ' . $account->getMembers()->statusCode);

    $inviteEmail = exampleEnv('EXAMPLE_MEMBER_EMAIL')
        ?? 'sandbox-invite-' . substr(bin2hex(random_bytes(3)), 0, 6) . '@example.com';
    try {
        $account->inviteMember(['emails' => [$inviteEmail]]);
        exampleSay('inviteMember: OK for ' . $inviteEmail);
    } catch (ApiException $e) {
        exampleSay('inviteMember: HTTP ' . $e->statusCode . ' (invites may be disabled on this account)');
    } finally {
        try {
            $account->cancelMemberInvite(['emails' => [$inviteEmail]]);
        } catch (ApiException) {
        }
    }

    try {
        $account->updateMembersPermissions([
            'emails' => [$inviteEmail],
            'operationType' => 'add',
        ]);
        exampleSay('updateMembersPermissions: OK');
    } catch (ApiException $e) {
        exampleSay('updateMembersPermissions: HTTP ' . $e->statusCode . ' (requires valid account member email)');
    }

    $targetCompanyId = exampleEnv('EXAMPLE_COMPANY_ID');
    if ($targetCompanyId !== null) {
        $account->switchCompany(['company_id' => (int) $targetCompanyId]);
        exampleSay('switchCompany: OK');
    } else {
        exampleSay('switchCompany: skipped (set EXAMPLE_COMPANY_ID)');
    }

    $subaccountEmail = exampleEnv('EXAMPLE_PARTNER_SUBACCOUNT_EMAIL');
    if ($subaccountEmail !== null) {
        try {
            $account->registerPartnerSubaccount([
                'email' => $subaccountEmail,
                'partner' => exampleEnv('EXAMPLE_PARTNER_NAME') ?? 'sandbox',
            ]);
            exampleSay('registerPartnerSubaccount: OK');
        } catch (ApiException $e) {
            exampleSay('registerPartnerSubaccount: HTTP ' . $e->statusCode);
        }
    }

    $ssoUuid = exampleUuid();
    $ssoCalls = [
        'getRegisterSsoSalesbarCommand' => fn (): ApiResponse => $account->getRegisterSsoSalesbarCommand($ssoUuid),
        'registerSsoSalesbarCommand' => fn (): ApiResponse => $account->registerSsoSalesbarCommand($ssoUuid, [
            'id' => '1',
            'access_token' => 'example-token',
        ]),
        'registerSsoWzaCommand' => fn (): ApiResponse => $account->registerSsoWzaCommand($ssoUuid, [
            'id' => 1,
            'access_token' => 'example-token',
            'expires' => '2026-12-31T00:00:00+00:00',
            'refresh_token' => 'example-refresh',
        ]),
    ];
    foreach ($ssoCalls as $label => $call) {
        try {
            $call();
            exampleSay($label . ': OK');
        } catch (ApiException $e) {
            exampleSay($label . ': HTTP ' . $e->statusCode . ' (expected for an unknown SSO command UUID)');
        }
    }

    if ((exampleEnv('EXAMPLE_ALLOW_DESTRUCTIVE') ?? 'false') === 'true') {
        $account->deleteSessions(['mode' => 'all_without_current']);
        exampleSay('deleteSessions: other sessions revoked');

        $account->logout();
        exampleSay('logout: current session revoked');

        $account->deleteAccount();
        exampleSay('deleteAccount: account deleted');
    } else {
        exampleSay('Destructive account endpoints skipped (EXAMPLE_ALLOW_DESTRUCTIVE=true to enable).');
    }

    exampleSay('05-account.php finished');
} catch (Throwable $e) {
    exampleFailed($e);
}
