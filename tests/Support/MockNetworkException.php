<?php

declare(strict_types=1);

namespace Kwarcek\FurgonetkaApi\Tests\Support;

use Psr\Http\Client\ClientExceptionInterface;
use RuntimeException;

final class MockNetworkException extends RuntimeException implements ClientExceptionInterface
{
}
