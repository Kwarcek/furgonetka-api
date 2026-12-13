<?php

declare(strict_types=1);

use Kwarcek\FurgonetkaApi\Tests\Sandbox\Support\UniversalShopStateHandler;
use Kwarcek\FurgonetkaApi\UniversalIntegration\UniversalIntegrationRouter;
use Nyholm\Psr7\Factory\Psr17Factory;
use Nyholm\Psr7\ServerRequest;

require_once dirname(__DIR__, 3) . '/vendor/autoload.php';

$stateFile = getenv('UNIVERSAL_EXAMPLE_STATE_FILE') ?: sys_get_temp_dir() . '/furgonetka-universal-state.json';
$token = getenv('EXAMPLE_UNIVERSAL_TOKEN') ?: 'sandbox-universal-token';

$psr17 = new Psr17Factory();
$router = new UniversalIntegrationRouter(
    handler: new UniversalShopStateHandler($stateFile),
    authorizationToken: $token,
    responseFactory: $psr17,
    streamFactory: $psr17,
    basePath: '/api/furgonetka',
);

$headers = [];
foreach ($_SERVER as $key => $value) {
    if (!is_string($value)) {
        continue;
    }
    if (str_starts_with($key, 'HTTP_')) {
        $headers[strtolower(str_replace('_', '-', substr($key, 5)))] = [$value];
    } elseif ($key === 'CONTENT_TYPE') {
        $headers['content-type'] = [$value];
    }
}

$body = file_get_contents('php://input');
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
$uri = $_SERVER['REQUEST_URI'] ?? '/';
$request = new ServerRequest(
    method: is_string($method) && $method !== '' ? $method : 'GET',
    uri: is_string($uri) && $uri !== '' ? $uri : '/',
    headers: $headers,
    body: $psr17->createStream(is_string($body) ? $body : ''),
    version: '1.1',
    serverParams: $_SERVER,
);

$response = $router->handle($request);
http_response_code($response->getStatusCode());
foreach ($response->getHeaders() as $name => $values) {
    foreach ($values as $value) {
        header($name . ': ' . $value, false);
    }
}
echo (string) $response->getBody();
