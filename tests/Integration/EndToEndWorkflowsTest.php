<?php

declare(strict_types=1);

namespace Kwarcek\FurgonetkaApi\Tests\Integration;

use Kwarcek\FurgonetkaApi\Auth\CallbackTokenProvider;
use Kwarcek\FurgonetkaApi\Config\Environment;
use Kwarcek\FurgonetkaApi\Config\FurgonetkaConfig;
use Kwarcek\FurgonetkaApi\Enum\CommandStatus;
use Kwarcek\FurgonetkaApi\Enum\LabelPageFormat;
use Kwarcek\FurgonetkaApi\Enum\UniversalCourierService;
use Kwarcek\FurgonetkaApi\Exception\ApiException;
use Kwarcek\FurgonetkaApi\Exception\AuthenticationException;
use Kwarcek\FurgonetkaApi\Exception\GoneException;
use Kwarcek\FurgonetkaApi\Exception\NotFoundException;
use Kwarcek\FurgonetkaApi\Exception\RateLimitException;
use Kwarcek\FurgonetkaApi\Exception\TransportException;
use Kwarcek\FurgonetkaApi\Exception\ValidationException;
use Kwarcek\FurgonetkaApi\FurgonetkaClient;
use Kwarcek\FurgonetkaApi\OAuth\OAuthClient;
use Kwarcek\FurgonetkaApi\Tests\Support\MockHttpClient;
use Kwarcek\FurgonetkaApi\Tests\Support\MockNetworkException;
use Kwarcek\FurgonetkaApi\UniversalIntegration\Dto\AddOrderIn;
use Kwarcek\FurgonetkaApi\UniversalIntegration\Dto\AddPaymentIn;
use Kwarcek\FurgonetkaApi\UniversalIntegration\Dto\CheckoutProduct;
use Kwarcek\FurgonetkaApi\UniversalIntegration\Dto\OrderOut;
use Kwarcek\FurgonetkaApi\UniversalIntegration\Dto\Product;
use Kwarcek\FurgonetkaApi\UniversalIntegration\Dto\ShippingAddress;
use Kwarcek\FurgonetkaApi\UniversalIntegration\Dto\TrackingDetails;
use Kwarcek\FurgonetkaApi\UniversalIntegration\Dto\TrackingNumberIn;
use Kwarcek\FurgonetkaApi\UniversalIntegration\UniversalIntegrationClient;
use Kwarcek\FurgonetkaApi\UniversalIntegration\UniversalIntegrationHandlerInterface;
use Kwarcek\FurgonetkaApi\UniversalIntegration\UniversalIntegrationOrderNotFoundException;
use Kwarcek\FurgonetkaApi\UniversalIntegration\UniversalIntegrationRouter;
use Nyholm\Psr7\Factory\Psr17Factory;
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\RequestInterface;

final class EndToEndWorkflowsTest extends TestCase
{
    public function testOAuthToShipmentLifecycleEndToEnd(): void
    {
        $mock = new MockHttpClient()
            ->pushJson([
                'token_type' => 'Bearer',
                'expires_in' => 0,
                'access_token' => 'expired-jwt',
                'refresh_token' => 'refresh-1',
            ], 200, ['Content-Type' => 'application/json'])
            ->pushJson([
                'token_type' => 'Bearer',
                'expires_in' => 2678400,
                'access_token' => 'fresh-jwt',
                'refresh_token' => 'refresh-2',
            ], 200, ['Content-Type' => 'application/json'])
            ->pushJson([
                'services_prices' => [
                    ['service' => 'dpd', 'service_id' => 101, 'gross_price' => 16.99],
                ],
            ])
            ->pushJson([
                'package_id' => 987654,
                'state' => 'waiting',
            ])
            ->pushJson([
                'uuid' => 'cmd-uuid-1',
                'status' => CommandStatus::Queueing->value,
            ])
            ->pushJson([
                'uuid' => 'cmd-uuid-1',
                'status' => CommandStatus::Successful->value,
            ])
            ->pushRaw('%PDF-1.7-FURGONETKA-LABEL', 200, ['Content-Type' => 'application/pdf']);

        $psr17 = new Psr17Factory();
        $oauth = new OAuthClient('client-id', 'client-secret', $mock, $psr17, $psr17, Environment::Sandbox);

        $currentToken = $oauth->exchangeAuthorizationCode('auth-code-xyz', 'https://shop.pl/callback');

        $tokenProvider = new CallbackTokenProvider(static function () use (&$currentToken, $oauth): string {
            if ($currentToken->isExpired(leewaySeconds: 30) && $currentToken->refreshToken !== null) {
                $currentToken = $oauth->refreshToken($currentToken->refreshToken);
            }

            return $currentToken->accessToken;
        });

        $client = new FurgonetkaClient(
            $mock,
            $psr17,
            $psr17,
            new FurgonetkaConfig(
                environment: Environment::Sandbox,
                tokenProvider: $tokenProvider,
            ),
        );

        /** @var array{services_prices: list<array{service: string}>} $prices */
        $prices = $client->packages()->calculatePrice([
            'package' => ['weight' => 2.0],
        ])->toArray();
        self::assertSame('dpd', $prices['services_prices'][0]['service']);

        $created = $client->packages()->createPackage([
            'service_id' => 101,
            'type' => 'package',
        ])->toArray();
        self::assertSame(987654, $created['package_id']);

        /** @var array{status: string} $orderCmd */
        $orderCmd = $client->packages()->putOrderCommand('cmd-uuid-1', [
            'packages' => [['id' => 987654]],
        ])->toArray();
        self::assertSame(CommandStatus::Queueing, CommandStatus::from($orderCmd['status']));

        /** @var array{status: string} $orderStatus */
        $orderStatus = $client->packages()->getOrderCommand('cmd-uuid-1')->toArray();
        self::assertSame(CommandStatus::Successful, CommandStatus::from($orderStatus['status']));

        $label = $client->packages()->getLabel(987654, LabelPageFormat::A6);
        self::assertSame('%PDF-1.7-FURGONETKA-LABEL', $label->rawBody);
        self::assertSame('Bearer fresh-jwt', $mock->lastRequest()->getHeaderLine('Authorization'));
    }

    public function testUniversalIntegrationClientAndRouterLoopbackFullLifecycle(): void
    {
        $psr17 = new Psr17Factory();

        /** @var array<string, OrderOut> $store */
        $store = [];
        /** @var array<string, AddPaymentIn> $payments */
        $payments = [];
        /** @var array<string, TrackingNumberIn> $trackings */
        $trackings = [];

        $handler = new class ($store, $payments, $trackings) implements UniversalIntegrationHandlerInterface {
            /**
             * @param array<string, OrderOut> $store
             * @param array<string, AddPaymentIn> $payments
             * @param array<string, TrackingNumberIn> $trackings
             */
            public function __construct(
                public array &$store,
                public array &$payments,
                public array &$trackings,
            ) {
            }

            public function getOrders(?string $datetime = null, ?int $limit = null): array
            {
                $values = array_values($this->store);
                if ($limit !== null) {
                    return array_slice($values, 0, $limit);
                }

                return $values;
            }

            public function addOrder(AddOrderIn $order): OrderOut
            {
                $created = new OrderOut(
                    sourceOrderId: 'ORD-501',
                    datetimeOrder: $order->datetimeOrder ?? '2026-12-06T00:00:00',
                    totalPrice: 120.0,
                    totalPaid: 0.0,
                    codAmount: $order->codAmount ?? 0.0,
                    shippingAddress: $order->shippingAddress ?? new ShippingAddress(
                        street: 'Polna 1',
                        city: 'Gdańsk',
                        postcode: '80-300',
                        countryCode: 'PL',
                        phone: '500123456',
                        email: 'jan@example.com',
                    ),
                    products: [
                        new Product(
                            sourceProductId: '11',
                            name: 'Produkt testowy',
                            priceGross: 120.0,
                            quantity: 1.0,
                        ),
                    ],
                    service: $order->service,
                    point: $order->point,
                );
                $this->store[$created->sourceOrderId] = $created;

                return $created;
            }

            public function addPayment(string $sourceOrderId, AddPaymentIn $payment): void
            {
                if (!isset($this->store[$sourceOrderId])) {
                    throw new UniversalIntegrationOrderNotFoundException($sourceOrderId);
                }
                $this->payments[$sourceOrderId] = $payment;
            }

            public function addTrackingNumber(string $id, TrackingNumberIn $trackingNumber): void
            {
                if (!isset($this->store[$id])) {
                    throw new UniversalIntegrationOrderNotFoundException($id);
                }
                $this->trackings[$id] = $trackingNumber;
            }
        };

        $router = new UniversalIntegrationRouter(
            handler: $handler,
            authorizationToken: 'shop-secret-token',
            responseFactory: $psr17,
            streamFactory: $psr17,
            basePath: '/api/furgonetka',
        );

        $bridgeClient = new MockHttpClient()
            ->pushCallback(static fn (RequestInterface $req): \Psr\Http\Message\ResponseInterface => $router->handle($req))
            ->pushCallback(static fn (RequestInterface $req): \Psr\Http\Message\ResponseInterface => $router->handle($req))
            ->pushCallback(static fn (RequestInterface $req): \Psr\Http\Message\ResponseInterface => $router->handle($req))
            ->pushCallback(static fn (RequestInterface $req): \Psr\Http\Message\ResponseInterface => $router->handle($req))
            ->pushCallback(static fn (RequestInterface $req): \Psr\Http\Message\ResponseInterface => $router->handle($req));

        $uiClient = new UniversalIntegrationClient(
            baseUri: 'https://myshop.example.com/api/furgonetka',
            authorizationToken: 'shop-secret-token',
            httpClient: $bridgeClient,
            requestFactory: $psr17,
            streamFactory: $psr17,
        );

        $created = $uiClient->addOrder(new AddOrderIn(
            cartId: '99',
            datetimeOrder: '2026-12-06T00:00:00',
            service: UniversalCourierService::Inpost,
            point: 'KRA01M',
            products: [new CheckoutProduct(sourceProductId: '11', quantity: 1.0)],
        ));
        self::assertSame('ORD-501', $created->sourceOrderId);

        $orders = $uiClient->getOrders('2026-12-05T00:00:00', 100);
        self::assertCount(1, $orders);
        self::assertSame('ORD-501', $orders[0]->sourceOrderId);

        $uiClient->addPayment('ORD-501', new AddPaymentIn('completed', 120.0));
        self::assertSame(120.0, $payments['ORD-501']->paidAmount);

        $uiClient->addTrackingNumber(
            'ORD-501',
            new TrackingNumberIn(new TrackingDetails('620000123456', UniversalCourierService::Inpost)),
        );
        self::assertSame('620000123456', $trackings['ORD-501']->tracking->number);

        try {
            $uiClient->addPayment('MISSING-ORDER', new AddPaymentIn('completed', 10.0));
            self::fail('Expected NotFoundException');
        } catch (NotFoundException $e) {
            self::assertSame(404, $e->statusCode);
        }

        $bearerReq = $psr17->createRequest('GET', 'https://myshop.example.com/api/furgonetka/orders')
            ->withHeader('Authorization', 'Bearer shop-secret-token');
        self::assertSame(200, $router->handle($bearerReq)->getStatusCode());

        $unauthReq = $psr17->createRequest('GET', 'https://myshop.example.com/api/furgonetka/orders')
            ->withHeader('Authorization', 'wrong-token');
        self::assertSame(401, $router->handle($unauthReq)->getStatusCode());

        $badJsonReq = $psr17->createRequest('POST', 'https://myshop.example.com/api/furgonetka/orders')
            ->withHeader('Authorization', 'shop-secret-token')
            ->withBody($psr17->createStream('{invalid-json'));
        self::assertSame(400, $router->handle($badJsonReq)->getStatusCode());

        $scalarJsonReq = $psr17->createRequest('POST', 'https://myshop.example.com/api/furgonetka/orders')
            ->withHeader('Authorization', 'shop-secret-token')
            ->withBody($psr17->createStream('"not-an-object"'));
        self::assertSame(400, $router->handle($scalarJsonReq)->getStatusCode());

        $rootRouter = new UniversalIntegrationRouter($handler, 'shop-secret-token', $psr17, $psr17, '/');
        $rootReq = $psr17->createRequest('GET', 'https://myshop.example.com/orders')
            ->withHeader('Authorization', 'shop-secret-token');
        self::assertSame(200, $rootRouter->handle($rootReq)->getStatusCode());

        $unknownRouteReq = $psr17->createRequest('DELETE', 'https://myshop.example.com/api/furgonetka/unknown')
            ->withHeader('Authorization', 'shop-secret-token');
        self::assertSame(404, $router->handle($unknownRouteReq)->getStatusCode());

        $boundaryBypassReq = $psr17->createRequest('GET', 'https://myshop.example.com/api/furgonetka-extra/orders')
            ->withHeader('Authorization', 'shop-secret-token');
        self::assertSame(404, $router->handle($boundaryBypassReq)->getStatusCode());

        $listJsonReq = $psr17->createRequest('POST', 'https://myshop.example.com/api/furgonetka/orders')
            ->withHeader('Authorization', 'shop-secret-token')
            ->withBody($psr17->createStream('[1,2,3]'));
        self::assertSame(400, $router->handle($listJsonReq)->getStatusCode());

        $netErr = new MockNetworkException('Network down');
        $errMock = new MockHttpClient()
            ->pushRaw('null', 200, ['Content-Type' => 'application/json'])
            ->pushRaw('Validation error', 400)
            ->pushRaw('', 401)
            ->pushRaw('Gone', 410)
            ->pushRaw('Too Many Requests', 429, ['X-RateLimit-Retry-After' => '30'])
            ->pushRaw('Server error', 500)
            ->pushException($netErr);

        $errClient = new UniversalIntegrationClient('https://shop.pl', 'bad', $errMock, $psr17, $psr17);
        self::assertSame([], $errClient->getOrders());

        try {
            $errClient->getOrders();
            self::fail('Expected ValidationException');
        } catch (ValidationException $e) {
            self::assertSame(400, $e->statusCode);
        }

        try {
            $errClient->getOrders();
            self::fail('Expected AuthenticationException');
        } catch (AuthenticationException $e) {
            self::assertSame(401, $e->statusCode);
        }

        try {
            $errClient->getOrders();
            self::fail('Expected GoneException');
        } catch (GoneException $e) {
            self::assertSame(410, $e->statusCode);
        }

        try {
            $errClient->getOrders();
            self::fail('Expected RateLimitException');
        } catch (RateLimitException $e) {
            self::assertSame(429, $e->statusCode);
            self::assertSame(30, $e->retryAfter());
        }

        try {
            $errClient->getOrders();
            self::fail('Expected ApiException');
        } catch (ApiException $e) {
            self::assertSame(500, $e->statusCode);
        }

        $this->expectException(TransportException::class);
        $errClient->getOrders();
    }
}
