<?php

declare(strict_types=1);

namespace Kwarcek\FurgonetkaApi\Tests\Sandbox;

use Kwarcek\FurgonetkaApi\Http\ApiResponse;
use PHPUnit\Framework\Attributes\IgnoreDeprecations;

final class SandboxAccountSweepTest extends SandboxTestCase
{
    public function testSettingsAndCompanyWriteEndpointsProbe(): void
    {
        $client = $this->requireUserClient();

        /** @var list<array{0: string, 1: callable(): ApiResponse}> $probes */
        $probes = [
            ['POST /account/settings/advanced', static fn (): ApiResponse => $client->account()->saveAdvancedSettings([])],
            ['POST /account/settings/notification', static fn (): ApiResponse => $client->account()->saveNotificationSettings([])],
            ['PUT /account/settings/printing', static fn (): ApiResponse => $client->account()->savePrintingSettings([])],
            ['POST /account/members/permissions', static fn (): ApiResponse => $client->account()->updateMembersPermissions([])],
            ['POST /account/switch-company', static fn (): ApiResponse => $client->account()->switchCompany(['company_id' => 999999999])],
            ['POST /account/register-partner-subaccount', static fn (): ApiResponse => $client->account()->registerPartnerSubaccount([])],
        ];
        foreach ($probes as [$label, $call]) {
            $this->probeEndpoint($label, $call);
        }
    }

    public function testMemberInviteLifecycleWithCleanup(): void
    {
        $client = $this->requireUserClient();
        $email = 'sandbox-probe-' . substr(bin2hex(random_bytes(4)), 0, 8) . '@example.com';

        try {
            $this->probeEndpoint(
                'POST /account/members/invite',
                static fn (): ApiResponse => $client->account()->inviteMember(['email' => $email]),
            );
        } finally {
            $this->probeEndpoint(
                'DELETE /account/members/invite',
                static fn (): ApiResponse => $client->account()->cancelMemberInvite(['email' => $email]),
            );
        }
    }

    public function testWebhookCommandEndpointsProbe(): void
    {
        $client = $this->requireUserClient();

        /** @var list<array{0: string, 1: callable(): ApiResponse}> $probes */
        $probes = [
            ['GET webhook resend-command', fn (): ApiResponse => $client->account()->getWebhookResendCommand($this->generateUuidV4())],
            ['PUT webhook resend-command', fn (): ApiResponse => $client->account()->resendWebhookCommand($this->generateUuidV4(), [])],
            ['GET webhook check-command', fn (): ApiResponse => $client->account()->getWebhookCheckCommand($this->generateUuidV4())],
            ['PUT webhook check-command', fn (): ApiResponse => $client->account()->checkWebhookCommand($this->generateUuidV4(), [])],
        ];
        foreach ($probes as [$label, $call]) {
            $this->probeEndpoint($label, $call);
        }
    }

    #[IgnoreDeprecations]
    public function testPackageTemplatesLifecycleWithCleanup(): void
    {
        $client = $this->requireUserClient();
        $tag = substr(bin2hex(random_bytes(4)), 0, 8);

        $this->probeEndpoint(
            'GET /account/package-templates',
            static fn (): ApiResponse => $client->account()->getPackageTemplates(),
        );

        $created = null;
        try {
            $response = $client->account()->addPackageTemplate([
                'name' => 'Sandbox probe ' . $tag,
                'type' => 'package',
                'parcels' => [['width' => 10, 'depth' => 10, 'height' => 10, 'weight' => 1.0]],
            ]);
            self::assertContains($response->statusCode, [200, 201, 202]);
            $created = $this->extractTemplateId($response->toArray());
        } catch (\Kwarcek\FurgonetkaApi\Exception\ApiException) {
        }

        $templateId = $created ?? 999999999;
        $this->probeEndpoint(
            'PUT /account/package-templates/{template_id}',
            fn (): ApiResponse => $client->account()->updatePackageTemplate($templateId, ['name' => 'Sandbox probe updated ' . $tag]),
        );

        try {
            if ($created !== null) {
                $this->probeEndpoint(
                    'DELETE /account/package-templates/{template_id}',
                    fn (): ApiResponse => $client->account()->deletePackageTemplate($templateId),
                );
            }
        } finally {
            $this->probeEndpoint(
                'DELETE /account/mass-packages-templates',
                static fn (): ApiResponse => $client->account()->deleteMassPackageTemplates(['ids' => [999999999]]),
            );
        }
    }

    public function testSsoCommandEndpointsProbe(): void
    {
        $client = $this->requireUserClient();

        /** @var list<array{0: string, 1: callable(): ApiResponse}> $probes */
        $probes = [
            ['GET register-sso/salesbar', fn (): ApiResponse => $client->account()->getRegisterSsoSalesbarCommand($this->generateUuidV4())],
            ['PUT register-sso/salesbar', fn (): ApiResponse => $client->account()->registerSsoSalesbarCommand($this->generateUuidV4(), ['token' => 'sandbox-probe'])],
            ['PUT register-sso/wza', fn (): ApiResponse => $client->account()->registerSsoWzaCommand($this->generateUuidV4(), ['token' => 'sandbox-probe'])],
        ];
        foreach ($probes as [$label, $call]) {
            $this->probeEndpoint($label, $call);
        }
    }

    public function testRemainingPrintingEndpointsProbe(): void
    {
        $client = $this->requireUserClient();

        $this->probeEndpoint(
            'PUT /packages/print-documents-using-application/{uuid}',
            fn (): ApiResponse => $client->printing()->printDocumentsUsingApplication($this->generateUuidV4(), []),
        );
        $this->probeEndpoint(
            'DELETE /account/printers',
            static fn (): ApiResponse => $client->printing()->deletePrinters(),
        );
    }

    public function testDestructiveAccountEndpointsRequireOptIn(): void
    {
        if (!$this->credentials()->enableDestructive) {
            self::markTestSkipped(
                'Pominięto destrukcyjne endpointy konta (sessions/logout/delete account): '
                . 'ustaw FURGONETKA_SANDBOX_ENABLE_DESTRUCTIVE=true w .env.sandbox '
                . 'tylko na jednorazowym koncie Sandbox.',
            );
        }

        $client = $this->requireUserClient();

        $this->probeEndpoint(
            'DELETE /account/sessions',
            static fn (): ApiResponse => $client->account()->deleteSessions(['mode' => 'all_without_current']),
        );
        $this->probeEndpoint(
            'POST /account/logout',
            static fn (): ApiResponse => $client->account()->logout(),
        );
        $this->probeEndpoint(
            'DELETE /account',
            static fn (): ApiResponse => $client->account()->deleteAccount(),
        );
    }

    /**
     * @param array<int|string, mixed> $data
     */
    private function extractTemplateId(array $data): ?int
    {
        foreach (['id', 'template_id', 'package_template_id'] as $key) {
            if (isset($data[$key]) && is_int($data[$key])) {
                return $data[$key];
            }
            if (isset($data[$key]) && is_string($data[$key]) && ctype_digit($data[$key])) {
                return (int) $data[$key];
            }
        }

        if (isset($data['template']) && is_array($data['template'])) {
            /** @var array<string, mixed> $data */
            $data = $data['template'];

            return $this->extractTemplateId($data);
        }

        return null;
    }
}
