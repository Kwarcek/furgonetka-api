<?php

declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';
require_once __DIR__ . '/support/ExampleShopHandler.php';

use FurgonetkaExamples\Support\ExampleShopHandler;
use Kwarcek\FurgonetkaApi\Enum\UniversalCourierService;
use Kwarcek\FurgonetkaApi\UniversalIntegration\Dto\AddOrderIn;
use Kwarcek\FurgonetkaApi\UniversalIntegration\Dto\AddPaymentIn;
use Kwarcek\FurgonetkaApi\UniversalIntegration\Dto\ShippingAddress;
use Kwarcek\FurgonetkaApi\UniversalIntegration\Dto\TrackingDetails;
use Kwarcek\FurgonetkaApi\UniversalIntegration\Dto\TrackingNumberIn;
use Kwarcek\FurgonetkaApi\UniversalIntegration\UniversalIntegrationClient;
use Kwarcek\FurgonetkaApi\UniversalIntegration\UniversalIntegrationRouter;
use Psr\Http\Message\RequestInterface;

try {
    $token = exampleEnv('EXAMPLE_UNIVERSAL_TOKEN') ?? 'example-integration-secret';
    $psr17 = examplePsr17Factory();

    $router = new UniversalIntegrationRouter(
        handler: new ExampleShopHandler(),
        authorizationToken: $token,
        responseFactory: $psr17,
        streamFactory: $psr17,
        basePath: '/api/furgonetka',
    );

    $jsonRequest = static function (
        string $method,
        string $uri,
        array $payload = [],
    ) use (
        $psr17,
        $token,
    ): RequestInterface {
        $request = $psr17->createRequest($method, $uri)
            ->withHeader('Authorization', $token)
            ->withHeader('Content-Type', 'application/json');
        if ($payload !== []) {
            $request = $request->withBody($psr17->createStream(json_encode($payload, JSON_THROW_ON_ERROR)));
        }

        return $request;
    };

    $addResponse = $router->handle($jsonRequest('POST', 'https://shop.example/api/furgonetka/orders', [
        'cartId' => 'EXAMPLE-100',
        'datetimeOrder' => date('Y-m-d\TH:i:s'),
        'service' => 'dpd',
        'codAmount' => 49.99,
        'shippingAddress' => [
            'company' => 'ACME',
            'name' => 'Jan Kowalski',
            'street' => 'Polna 1',
            'city' => 'Warszawa',
            'postcode' => '00-001',
            'countryCode' => 'PL',
            'phone' => '500100200',
            'email' => 'jan@example.com',
        ],
        'products' => [],
    ]));
    exampleSay('Router POST /orders: HTTP ' . $addResponse->getStatusCode());

    $listResponse = $router->handle($jsonRequest('GET', 'https://shop.example/api/furgonetka/orders?limit=10'));
    exampleSay('Router GET /orders: HTTP ' . $listResponse->getStatusCode());

    $paymentResponse = $router->handle($jsonRequest(
        'POST',
        'https://shop.example/api/furgonetka/orders/EXAMPLE-100/payments',
        ['paymentStatus' => 'completed', 'paidAmount' => 49.99],
    ));
    exampleSay('Router POST payments: HTTP ' . $paymentResponse->getStatusCode());

    $trackingResponse = $router->handle($jsonRequest(
        'POST',
        'https://shop.example/api/furgonetka/orders/EXAMPLE-100/tracking_number',
        ['tracking' => ['number' => '123456789', 'courierService' => 'dpd']],
    ));
    exampleSay('Router POST tracking_number: HTTP ' . $trackingResponse->getStatusCode());

    $unauthorized = $router->handle($psr17->createRequest('GET', 'https://shop.example/api/furgonetka/orders'));
    exampleSay('Router without Authorization: HTTP ' . $unauthorized->getStatusCode());

    $shopBaseUri = exampleEnv('EXAMPLE_UNIVERSAL_BASE_URI');
    if ($shopBaseUri !== null) {
        $shopClient = new UniversalIntegrationClient(
            baseUri: $shopBaseUri,
            authorizationToken: $token,
            httpClient: exampleHttpClient(),
            requestFactory: $psr17,
            streamFactory: $psr17,
        );
        $orders = $shopClient->getOrders(limit: 10);
        exampleSay('UniversalIntegrationClient::getOrders: ' . count($orders) . ' orders');

        $order = new AddOrderIn(
            cartId: 'EXAMPLE-200',
            service: UniversalCourierService::Inpost,
            shippingAddress: new ShippingAddress(
                street: 'Długa 2',
                city: 'Gdańsk',
                postcode: '80-300',
                countryCode: 'PL',
                phone: '600200300',
                email: 'anna@example.com',
            ),
        );
        $createdOrder = $shopClient->addOrder($order);
        $shopClient->addPayment($createdOrder->sourceOrderId, new AddPaymentIn(
            paymentStatus: 'completed',
            paidAmount: 10.0,
        ));
        $shopClient->addTrackingNumber($createdOrder->sourceOrderId, new TrackingNumberIn(
            tracking: new TrackingDetails(
                number: '987654321',
                courierService: UniversalCourierService::Inpost,
            ),
        ));
        exampleSay('UniversalIntegrationClient full flow: OK');
    } else {
        exampleSay('UniversalIntegrationClient demo skipped (set EXAMPLE_UNIVERSAL_BASE_URI)');
    }

    exampleSay('13-universal-integration.php finished');
} catch (Throwable $e) {
    exampleFailed($e);
}
