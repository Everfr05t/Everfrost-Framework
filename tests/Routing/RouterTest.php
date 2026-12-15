<?php

declare(strict_types=1);

namespace Everfrost\Framework\Tests\Routing;

use Everfrost\Framework\Http\HttpMethod;
use Everfrost\Framework\Http\Request;
use Everfrost\Framework\Http\Response;
use Everfrost\Framework\Routing\Route;
use Everfrost\Framework\Routing\Router;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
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

    public function testItAcceptsTypedHttpMethods(): void
    {
        $route = new Route(
            HttpMethod::GET,
            '/projects',
            static fn (Request $request): Response => Response::text('OK')
        );

        self::assertSame('GET', $route->method());
        self::assertSame(HttpMethod::GET, $route->httpMethod());
    }

    public function testItNormalizesHttpMethods(): void
    {
        $route = new Route(
            'post',
            '/projects',
            static fn (Request $request): Response => Response::text('OK')
        );

        self::assertSame('POST', $route->method());
        self::assertSame(HttpMethod::POST, $route->httpMethod());
    }

    public function testItSupportsExtensionMethods(): void
    {
        $route = new Route(
            'PROPFIND',
            '/resources',
            static fn (Request $request): Response => Response::text('OK')
        );


        self::assertSame('PROPFIND', $route->method());
        self::assertNull($route->httpMethod());
        self::assertTrue($route->matches('PROPFIND', '/resources'));
    }

    public function testItMatchesTypedHttpMethods(): void
    {
        $route = new Route(
            HttpMethod::GET,
            '/projects',
            static fn (Request $request): Response => Response::text('OK')
        );

        self::assertTrue($route->matches(HttpMethod::GET, '/projects'));
        self::assertFalse($route->matches(HttpMethod::POST, '/projects'));
    }

    #[DataProvider('invalidMethodProvider')]
    public function testItRejectsInvalidHttpMethods(string $method): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessageIs('Invalid route HTTP method.');

        new Route(
            $method,
            '/',
            static fn (Request $request): Response => Response::text('OK')
        );
    }

    /**
    * @return array<string, array{string}>
    */
    public static function invalidMethodProvider(): array
    {
        return [
            'empty' => [''],
            'whitespace' => ['INVALID METHOD'],
            'control-character' => ["GET\r\n"],
            'separator' => ['GET/POST'],
            'tab' => ["GET\t"],
        ];
    }

    #[DataProvider('invalidPathProvider')]
    public function testItRejectsInvalidPaths(string $path): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessageIs('Invalid route path.');

        new Route(
            HttpMethod::GET,
            $path,
            static fn (Request $request): Response => Response::text('OK')
        );
    }

    /**
    * @return array<string, array{string}>
    */
    public static function invalidPathProvider(): array
    {
        return [
            'empty' => [''],
            'relative' => ['projects'],
            'query-string' => ['/projects?page=2'],
            'fragment' => ['/projects#details'],
            'whitespace' => ['/my projects'],
            'control-character' => ["/projects\r\n"],
            'backslash' => ['/projects\\details'],
            'absolute-url' => ['https://everfrost.fr/projects'],
        ];
    }

    public function testItAcceptsRootPaths(): void
    {
        $route = new Route(
            HttpMethod::GET,
            '/',
            static fn (Request $request): Response => Response::text('OK')
        );

        self::assertSame('/', $route->path());
        self::assertTrue($route->matches(HttpMethod::GET, '/'));
    }

    public function testItAcceptsRouteParameterSyntax(): void
    {
        $route = new Route(
            HttpMethod::GET,
            '/projects/{id}',
            static fn (Request $request): Response => Response::text('OK')
        );

        self::assertSame('/projects/{id}', $route->path());
    }
}
