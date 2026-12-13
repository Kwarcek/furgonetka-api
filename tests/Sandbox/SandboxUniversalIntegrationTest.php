<?php

declare(strict_types=1);

namespace Kwarcek\FurgonetkaApi\Tests\Sandbox;

use Kwarcek\FurgonetkaApi\Enum\UniversalCourierService;
use Kwarcek\FurgonetkaApi\Exception\AuthenticationException;
use Kwarcek\FurgonetkaApi\Exception\NotFoundException;
use Kwarcek\FurgonetkaApi\UniversalIntegration\Dto\AddOrderIn;
use Kwarcek\FurgonetkaApi\UniversalIntegration\Dto\AddPaymentIn;
use Kwarcek\FurgonetkaApi\UniversalIntegration\Dto\CheckoutProduct;
use Kwarcek\FurgonetkaApi\UniversalIntegration\Dto\ShippingAddress;
use Kwarcek\FurgonetkaApi\UniversalIntegration\Dto\TrackingDetails;
use Kwarcek\FurgonetkaApi\UniversalIntegration\Dto\TrackingNumberIn;
use Kwarcek\FurgonetkaApi\UniversalIntegration\UniversalIntegrationClient;

final class SandboxUniversalIntegrationTest extends SandboxTestCase
{
    private const string TOKEN = 'sandbox-universal-token';

    private static string $baseUri = '';
    private static string $stateFile = '';
    private static string $logFile = '';
    private static bool $serverAvailable = false;

    /** @var resource|null */
    private static $serverProcess;

    public static function setUpBeforeClass(): void
    {
        $socket = stream_socket_server('tcp://127.0.0.1:0');
        if ($socket === false) {
            return;
        }
        $certificate = false;
        $address = stream_socket_get_name($socket, $certificate);
        fclose($socket);
        if (!is_string($address)) {
            return;
        }
        $colonPos = strrpos($address, ':');
        if ($colonPos === false) {
            return;
        }
        $port = (int) substr($address, $colonPos + 1);
        self::$baseUri = 'http://127.0.0.1:' . $port . '/api/furgonetka';

        $stateFile = tempnam(sys_get_temp_dir(), 'furgonetka-ui-state-');
        $logFile = tempnam(sys_get_temp_dir(), 'furgonetka-ui-log-');
        if (!is_string($stateFile) || !is_string($logFile)) {
            return;
        }
        self::$stateFile = $stateFile;
        self::$logFile = $logFile;
        @unlink(self::$stateFile);

        $env = getenv();
        $env['UNIVERSAL_EXAMPLE_STATE_FILE'] = self::$stateFile;
        $env['EXAMPLE_UNIVERSAL_TOKEN'] = self::TOKEN;

        $pipes = null;
        $process = proc_open(
            [PHP_BINARY, '-S', '127.0.0.1:' . $port, __DIR__ . '/../Sandbox/Support/universal_router.php'],
            [['pipe', 'r'], ['file', self::$logFile, 'w'], ['file', self::$logFile, 'w']],
            $pipes,
            null,
            $env,
        );
        if ($process === false) {
            return;
        }
        self::$serverProcess = $process;

        for ($attempt = 0; $attempt < 50; $attempt++) {
            $connection = @fsockopen('127.0.0.1', $port, $errno, $errstr, 0.2);
            if ($connection !== false) {
                fclose($connection);
                self::$serverAvailable = true;

                return;
            }
            usleep(100_000);
        }
    }

    public static function tearDownAfterClass(): void
    {
        if (is_resource(self::$serverProcess)) {
            proc_terminate(self::$serverProcess);
            proc_close(self::$serverProcess);
            self::$serverProcess = null;
        }
        if (self::$stateFile !== '') {
            @unlink(self::$stateFile);
        }
        if (self::$logFile !== '') {
            @unlink(self::$logFile);
        }
    }

    protected function setUp(): void
    {
        if (!self::$serverAvailable) {
            $log = is_file(self::$logFile) ? substr((string) file_get_contents(self::$logFile), 0, 400) : '';
            self::markTestSkipped('PHP built-in server for Universal Integration tests unavailable. ' . $log);
        }
    }

    public function testFullLifecycleOverRealHttp(): void
    {
        $client = $this->universalClient();
        $orderId = 'SANDBOX-HTTP-' . bin2hex(random_bytes(4));

        $created = $client->addOrder(new AddOrderIn(
            cartId: $orderId,
            datetimeOrder: date('Y-m-d\TH:i:s'),
            service: UniversalCourierService::Inpost,
            codAmount: 25.5,
            shippingAddress: new ShippingAddress(
                street: 'Polna 1',
                city: 'Warszawa',
                postcode: '00-001',
                countryCode: 'PL',
                phone: '500100200',
                email: 'jan@example.com',
            ),
            products: [new CheckoutProduct(sourceProductId: '11', quantity: 2.0)],
        ));
        self::assertSame($orderId, $created->sourceOrderId);
        self::assertSame(25.5, $created->codAmount);
        self::assertSame(UniversalCourierService::Inpost, $created->service);

        $orders = $client->getOrders(limit: 50);
        $ids = array_map(static fn (\Kwarcek\FurgonetkaApi\UniversalIntegration\Dto\OrderOut $order): string => $order->sourceOrderId, $orders);
        self::assertContains($orderId, $ids);

        $client->addPayment($orderId, new AddPaymentIn(
            paymentStatus: 'completed',
            paidAmount: 25.5,
        ));
        $client->addTrackingNumber($orderId, new TrackingNumberIn(
            tracking: new TrackingDetails(
                number: '123456789',
                courierService: UniversalCourierService::Inpost,
            ),
        ));
        $this->addToAssertionCount(2);
    }

    public function testUnknownOrderPaymentAndTrackingReturn404(): void
    {
        $client = $this->universalClient();
        $missingId = 'SANDBOX-MISSING-' . bin2hex(random_bytes(4));

        try {
            $client->addPayment($missingId, new AddPaymentIn(paymentStatus: 'completed', paidAmount: 1.0));
            self::fail('Expected NotFoundException for payment of unknown order.');
        } catch (NotFoundException $e) {
            self::assertSame(404, $e->statusCode);
        }

        try {
            $client->addTrackingNumber($missingId, new TrackingNumberIn(
                tracking: new TrackingDetails(number: '111', courierService: 'dpd'),
            ));
            self::fail('Expected NotFoundException for tracking of unknown order.');
        } catch (NotFoundException $e) {
            self::assertSame(404, $e->statusCode);
        }
    }

    public function testUnauthorizedClientIsRejectedOverHttp(): void
    {
        $client = $this->universalClient(token: 'wrong-token');

        try {
            $client->getOrders();
            self::fail('Expected AuthenticationException for wrong token.');
        } catch (AuthenticationException $e) {
            self::assertSame(401, $e->statusCode);
        }
    }

    public function testMalformedJsonAndUnknownRouteOverHttp(): void
    {
        $http = $this->httpClient();
        $psr17 = $this->psr17Factory();

        $malformed = $psr17->createRequest('POST', self::$baseUri . '/orders')
            ->withHeader('Authorization', self::TOKEN)
            ->withHeader('Content-Type', 'application/json')
            ->withBody($psr17->createStream('{invalid-json'));
        self::assertSame(400, $http->sendRequest($malformed)->getStatusCode());

        $unknownRoute = $psr17->createRequest('GET', self::$baseUri . '/unknown')
            ->withHeader('Authorization', self::TOKEN);
        self::assertSame(404, $http->sendRequest($unknownRoute)->getStatusCode());
    }

    private function universalClient(string $token = self::TOKEN): UniversalIntegrationClient
    {
        $psr17 = $this->psr17Factory();

        return new UniversalIntegrationClient(
            baseUri: self::$baseUri,
            authorizationToken: $token,
            httpClient: $this->httpClient(),
            requestFactory: $psr17,
            streamFactory: $psr17,
        );
    }
}
