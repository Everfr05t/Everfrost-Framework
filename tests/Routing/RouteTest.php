<?php

declare(strict_types=1);

namespace Everfrost\Framework\Tests\Routing;

use Everfrost\Framework\Http\Request;
use Everfrost\Framework\Http\Response;
use Everfrost\Framework\Routing\Route;
use PHPUnit\Framework\TestCase;

final class RouteTest extends TestCase
{
    public function testItStoresItsState(): void
    {
        $handler = static fn (Request $request): Response => Response::json(['status' => 'ok',]);
        $route = new Route('GET', '/status', $handler);

        self::assertSame('GET', $route->method());
        self::assertSame('/status', $route->path());
        self::assertSame($handler, $route->handler());
    }

    public function testItMatchesMethodAndPath(): void
    {
        $route = new Route('GET', '/status', static fn (Request $request): Response => Response::json(['status' => 'ok',]));
        self::assertTrue($route->matches('get', '/status'));
    }

    public function testItDoesNotMatchAnotherMethod(): void
    {
        $route = new Route('GET', '/status', static fn (Request $request): Response => Response::json(['status' => 'ok',]));
        self::assertFalse($route->matches('POST', '/status'));
    }

    public function testItDoesNotMatchAnotherPath(): void
    {
        $route = new Route('GET', '/status', static fn (Request $request): Response => Response::json(['status' => 'ok',]));
        self::assertFalse($route->matches('GET', '/projects'));
    }
}
