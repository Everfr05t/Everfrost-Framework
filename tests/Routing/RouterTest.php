<?php

declare(strict_types=1);

namespace Everfrost\Framework\Tests\Routing;

use Everfrost\Framework\Http\Request;
use Everfrost\Framework\Http\Response;
use Everfrost\Framework\Routing\Route;
use Everfrost\Framework\Routing\Router;
use PHPUnit\Framework\TestCase;

final class RouterTest extends TestCase
{
    public function testItFindsAMatchingRoute(): void
    {
        $route = new Route('GET', '/status', static fn (Request $request): Response => Response::json(['status' => 'ok',]));
        $router = new Router();

        $router->add($route);

        $request = new Request('GET', '/status');
        self::assertSame($route, $router->match($request));
    }

    public function testItReturnsNullWhenNoRouteMatches(): void
    {
        $router = new Router();

        $router->add(new Route('GET', '/status', static fn (Request $request): Response => Response::json(['status' => 'ok',])));
        $request = new Request('GET', '/projects');

        self::assertNull($router->match($request));
    }

    public function testItDistinguishesHttpMethods(): void
    {
        $getRoute = new Route('GET', '/projects', static fn (Request $request): Response => Response::json(['status' => 'ok',]));
        $postRoute = new Route('POST', '/projects', static fn (Request $request): Response => Response::json(['status' => 'ok',]));
        $router = new Router();

        $router->add($getRoute);
        $router->add($postRoute);

        $request = new Request('POST', '/projects');
        self::assertSame($postRoute, $router->match($request));
    }

    public function testItFindsDynamicRoutes(): void
    {
        $router = new Router();

        $route = new Route(
            'GET',
            '/projects/{id}',
            static fn (Request $request): Response => Response::text('OK')
        );

        $router->add($route);

        $request = new Request('GET', '/projects/42');

        self::assertSame($route, $router->match($request));
    }
}
