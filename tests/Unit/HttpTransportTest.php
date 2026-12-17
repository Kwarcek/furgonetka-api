<?php

declare(strict_types=1);

namespace Kwarcek\FurgonetkaApi\Tests\Unit;

use Kwarcek\FurgonetkaApi\Config\Environment;
use Kwarcek\FurgonetkaApi\Config\FurgonetkaConfig;
use Kwarcek\FurgonetkaApi\Enum\ApiVersion;
use Kwarcek\FurgonetkaApi\Enum\Language;
use Kwarcek\FurgonetkaApi\Exception\ApiException;
use Kwarcek\FurgonetkaApi\Exception\AuthenticationException;
use Kwarcek\FurgonetkaApi\Exception\GoneException;
use Kwarcek\FurgonetkaApi\Exception\NotFoundException;
use Kwarcek\FurgonetkaApi\Exception\RateLimitException;
use Kwarcek\FurgonetkaApi\Exception\TransportException;
use Kwarcek\FurgonetkaApi\Exception\ValidationException;
use Kwarcek\FurgonetkaApi\Http\AuthMode;
use Kwarcek\FurgonetkaApi\Http\HttpTransport;
use Kwarcek\FurgonetkaApi\Http\MultipartFile;
use Kwarcek\FurgonetkaApi\Http\QueryString;
use Kwarcek\FurgonetkaApi\Tests\Support\MockHttpClient;
use Kwarcek\FurgonetkaApi\Tests\Support\MockNetworkException;
use Kwarcek\FurgonetkaApi\UniversalIntegration\Dto\Payment;
use Nyholm\Psr7\Factory\Psr17Factory;
use PHPUnit\Framework\TestCase;

final class HttpTransportTest extends TestCase
{
    public function testQueryStringSerializesScalarsBooleansEnumsBracketArraysAndNestedFilters(): void
    {
        $qs = QueryString::build([
            'limit' => 10,
            'onlyDefaultPickup' => false,
            'original_services' => true,
            'empty' => null,
            'lang' => Language::EnGb,
            'uuid[]' => ['u-1', 'u-2'],
            'ids' => [5, 7],
            'filters' => [
                'interval' => 'today',
                'services' => ['dpd', 'inpost'],
                'unused' => null,
            ],
        ]);

        self::assertSame(
            'limit=10'
            . '&onlyDefaultPickup=false'
            . '&original_services=true'
            . '&lang=en_GB'
            . '&uuid%5B%5D=u-1'
            . '&uuid%5B%5D=u-2'
            . '&ids%5B%5D=5'
            . '&ids%5B%5D=7'
            . '&filters%5Binterval%5D=today'
            . '&filters%5Bservices%5D%5B%5D=dpd'
            . '&filters%5Bservices%5D%5B%5D=inpost',
            $qs,
        );
        self::assertSame('', QueryString::build(['a' => null]));
    }

    public function testJsonRequestAttachesBearerCompanyLanguageAndParsesRateLimitHeaders(): void
    {
        $mock = new MockHttpClient()->pushJson(
            ['items' => [['id' => 1]]],
            200,
            [
                'Content-Type' => 'application/vnd.furgonetka.v1+json',
                'X-RateLimit-Limit' => '5000',
                'X-RateLimit-Remaining' => '4999',
                'X-RateLimit-Retry-After' => '0',
            ],
        );

        $psr17 = new Psr17Factory();
        $config = new FurgonetkaConfig(
            environment: Environment::Production,
            accessToken: 'token-xyz',
            companyId: 777,
            language: Language::EnGb,
        );
        $transport = new HttpTransport($mock, $psr17, $psr17, $config);

        $res = $transport->request(
            method: 'POST',
            path: '/packages/calculate-price',
            body: ['package' => ['weight' => 1.5]],
            contentType: ApiVersion::V2->value,
            accept: ApiVersion::V2->value,
        );

        $req = $mock->lastRequest();
        self::assertSame('POST', $req->getMethod());
        self::assertSame('https://api.furgonetka.pl/packages/calculate-price', (string) $req->getUri());
        self::assertSame('Bearer token-xyz', $req->getHeaderLine('Authorization'));
        self::assertSame('777', $req->getHeaderLine('X-Company-Id'));
        self::assertSame('en_GB', $req->getHeaderLine('X-Language'));
        self::assertSame('application/vnd.furgonetka.v2+json', $req->getHeaderLine('Content-Type'));
        self::assertSame('application/vnd.furgonetka.v2+json', $req->getHeaderLine('Accept'));

        self::assertSame(200, $res->statusCode);
        self::assertFalse($res->isNoContent());
        self::assertSame(['items' => [['id' => 1]]], $res->toArray());
        self::assertSame(5000, $res->rateLimit->limit);
        self::assertSame(4999, $res->rateLimit->remaining);
        self::assertSame(0, $res->rateLimit->retryAfter);
        self::assertSame('5000', $res->header('x-ratelimit-limit'));
        self::assertNull($res->header('x-non-existent'));
    }

    public function testApplicationTokenAndNoAuthAndWebBaseUrlModes(): void
    {
        $mock = new MockHttpClient()
            ->pushJson(['url' => 'https://furgonetka.pl/panel'])
            ->pushJson(['status' => 'ok'])
            ->pushRaw('', 302, ['Location' => 'https://furgonetka.pl/zwrot-form']);

        $psr17 = new Psr17Factory();
        $config = new FurgonetkaConfig(
            environment: Environment::Sandbox,
            accessToken: 'user-jwt',
            applicationToken: 'app-secret-token',
        );
        $transport = new HttpTransport($mock, $psr17, $psr17, $config);

        $transport->request(
            method: 'POST',
            path: '/account/switch-company',
            body: ['company_id' => 12],
            contentType: 'application/json',
            authMode: AuthMode::ApplicationToken,
        );
        $req1 = $mock->requests()[0];
        self::assertSame('app-secret-token', $req1->getHeaderLine('x-application-token'));
        self::assertFalse($req1->hasHeader('Authorization'));

        $transport->request(
            method: 'POST',
            path: '/account/logout',
            authMode: AuthMode::None,
        );
        $req2 = $mock->requests()[1];
        self::assertFalse($req2->hasHeader('Authorization'));
        self::assertFalse($req2->hasHeader('x-application-token'));

        $redirectRes = $transport->request(
            method: 'GET',
            path: '/zwrot-zakupow/sklep.pl',
            query: ['orderNumber' => 'ORD-1'],
            useWebServer: true,
        );
        $req3 = $mock->requests()[2];
        self::assertSame('https://sandbox.furgonetka.pl/zwrot-zakupow/sklep.pl?orderNumber=ORD-1', (string) $req3->getUri());
        self::assertSame(302, $redirectRes->statusCode);
        self::assertSame('https://furgonetka.pl/zwrot-form', $redirectRes->header('Location'));
    }

    public function testMultipartUploadBuildsValidRfc7578Payload(): void
    {
        $mock = new MockHttpClient()->pushJson(['uuid' => 'u-1']);
        $psr17 = new Psr17Factory();
        $transport = new HttpTransport($mock, $psr17, $psr17, new FurgonetkaConfig(accessToken: 'jwt'));

        $transport->multipart(
            method: 'POST',
            path: '/file-command/u-1',
            fields: [
                'type' => 'packagePhoto',
                'lang' => Language::PlPl,
                'skip' => null,
                'nested' => ['street' => 'Polna 1', 'agreements' => [true, false]],
            ],
            files: [
                'file' => new MultipartFile('photo.png', 'PNGDATA', 'image/png'),
                'files' => [
                    new MultipartFile('a.jpg', 'JPGA', 'image/jpeg'),
                    new MultipartFile('b.jpg', 'JPGB'),
                ],
            ],
            headers: ['X-Custom-Header' => 'custom-val'],
        );

        $req = $mock->lastRequest();
        self::assertSame('custom-val', $req->getHeaderLine('X-Custom-Header'));
        $ct = $req->getHeaderLine('Content-Type');
        self::assertStringStartsWith('multipart/form-data; boundary=', $ct);
        $body = (string) $req->getBody();
        self::assertStringContainsString('name="type"', $body);
        self::assertStringContainsString('packagePhoto', $body);
        self::assertStringContainsString('name="nested[street]"', $body);
        self::assertStringContainsString('name="file"; filename="photo.png"', $body);
        self::assertStringContainsString('Content-Type: image/png', $body);
        self::assertStringContainsString('PNGDATA', $body);
        self::assertStringContainsString('name="files[]"; filename="a.jpg"', $body);
        self::assertStringContainsString('name="files[]"; filename="b.jpg"', $body);
    }

    public function testErrorResponsesMapToSpecificTypedExceptions(): void
    {
        $netErr = new MockNetworkException('Timeout');

        $mock = new MockHttpClient()
            ->pushJson([
                'errors' => [
                    [
                        'path' => 'receiver.postcode',
                        'message' => 'Nieprawidłowy kod pocztowy.',
                        'details' => 'Wymagany format XX-XXX',
                        'code' => 'invalid_postcode',
                    ],
                ],
            ], 400)
            ->pushJson([
                'code' => 'unauthorized',
                'message' => 'Invalid access token',
                'details' => 'Token expired',
            ], 401)
            ->pushJson(['errors' => [['message' => 'Package not found', 'code' => 'not_found']]], 404)
            ->pushJson(['errors' => [['message' => 'Label expired', 'code' => 'gone']]], 410)
            ->pushJson(
                ['message' => 'Too Many Requests'],
                429,
                [
                    'X-RateLimit-Limit' => '5000',
                    'X-RateLimit-Remaining' => '0',
                    'X-RateLimit-Retry-After' => '120',
                ],
            )
            ->pushRaw('Internal Server Error', 500, ['Content-Type' => 'text/plain'])
            ->pushException($netErr);

        $psr17 = new Psr17Factory();
        $transport = new HttpTransport($mock, $psr17, $psr17, new FurgonetkaConfig(accessToken: 'jwt'));

        try {
            $transport->request('POST', '/packages', body: []);
            self::fail('Expected ValidationException');
        } catch (ValidationException $e) {
            self::assertSame(400, $e->statusCode);
            self::assertCount(1, $e->errors);
            self::assertSame('receiver.postcode', $e->errors[0]->path);
            self::assertSame('invalid_postcode', $e->errors[0]->code);
            self::assertSame('Wymagany format XX-XXX', $e->errors[0]->details);
            self::assertSame('Nieprawidłowy kod pocztowy.', $e->getMessage());
        }

        try {
            $transport->request('GET', '/packages');
            self::fail('Expected AuthenticationException');
        } catch (AuthenticationException $e) {
            self::assertSame(401, $e->statusCode);
            self::assertSame('unauthorized', $e->errorCode);
            self::assertSame('Token expired', $e->details);
            self::assertSame('Invalid access token', $e->getMessage());
        }

        try {
            $transport->request('GET', '/packages/999');
            self::fail('Expected NotFoundException');
        } catch (NotFoundException $e) {
            self::assertSame(404, $e->statusCode);
        }

        try {
            $transport->request('GET', '/packages/999/label');
            self::fail('Expected GoneException');
        } catch (GoneException $e) {
            self::assertSame(410, $e->statusCode);
        }

        try {
            $transport->request('GET', '/packages');
            self::fail('Expected RateLimitException');
        } catch (RateLimitException $e) {
            self::assertSame(429, $e->statusCode);
            self::assertSame(120, $e->retryAfter());
            self::assertSame(0, $e->rateLimit->remaining);
        }

        try {
            $transport->request('GET', '/packages');
            self::fail('Expected ApiException');
        } catch (ApiException $e) {
            self::assertSame(500, $e->statusCode);
            self::assertSame('Internal Server Error', $e->rawBody);
        }

        $this->expectException(TransportException::class);
        $transport->request('GET', '/packages');
    }

    public function testBinaryAndNoContentResponsesArePreservedCleanly(): void
    {
        $mock = new MockHttpClient()
            ->pushRaw('%PDF-1.7 binary', 200, ['Content-Type' => 'application/pdf'])
            ->pushRaw('', 204, ['Content-Type' => 'text/plain; charset=utf-8']);

        $psr17 = new Psr17Factory();
        $transport = new HttpTransport($mock, $psr17, $psr17, new FurgonetkaConfig(accessToken: 'jwt'));

        $pdf = $transport->request(
            'POST',
            '/packages/1/label',
            body: new Payment('pay-1'),
            accept: 'application/pdf',
        );
        self::assertSame('{"id":"pay-1"}', (string) $mock->lastRequest()->getBody());
        self::assertSame('%PDF-1.7 binary', $pdf->rawBody);
        self::assertNull($pdf->data);
        self::assertSame([], $pdf->toArray());

        $mock->pushRaw('', 204, ['Content-Type' => 'text/plain; charset=utf-8', 'X-RateLimit-Limit' => 'invalid']);
        $noContent = $transport->request('DELETE', '/packages/1');
        self::assertTrue($noContent->isNoContent());
        self::assertSame([], $noContent->toArray());

        $badLimit = $transport->request('DELETE', '/packages/1');
        self::assertNull($badLimit->rateLimit->limit);
    }

    public function testMultipartHeaderValuesStripCrLfAndEscapeQuotes(): void
    {
        $mock = new MockHttpClient()->pushJson(['ok' => true]);
        $psr17 = new Psr17Factory();
        $transport = new HttpTransport($mock, $psr17, $psr17, new FurgonetkaConfig(accessToken: 'jwt'));

        $transport->multipart(
            'POST',
            '/file-command/test-uuid',
            fields: [
                "meta\r\nX-Meta" => 'value',
            ],
            files: [
                "field\"\r\nInjected: bad" => new MultipartFile(
                    filename: "evil\"\r\nX-Test: 1.pdf",
                    contents: '%PDF',
                    contentType: "application/pdf\r\nX-Header: injected",
                ),
            ],
        );

        $body = (string) $mock->lastRequest()->getBody();
        self::assertStringContainsString('name="metaX-Meta"', $body);
        self::assertStringContainsString('name="field\"Injected: bad"; filename="evil\"X-Test: 1.pdf"', $body);
        self::assertStringContainsString("Content-Type: application/pdfX-Header: injected\r\n\r\n%PDF", $body);
    }
}
