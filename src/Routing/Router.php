<?php

declare(strict_types=1);

namespace Everfrost\Silverweave\Routing;

use Closure;
use Everfrost\Silverweave\Http\HttpMethod;
use Everfrost\Silverweave\Http\Request;
use Everfrost\Silverweave\Http\Response;
use Everfrost\Silverweave\Middleware\MiddlewareInterface;
use Everfrost\Silverweave\Routing\Exception\MethodNotAllowedException;
use Everfrost\Silverweave\Routing\Exception\RouteNotFoundException;
use InvalidArgumentException;

final class Router
{
    use RouteRegistrarTrait;

    /** @var list<Route> */
    private array $routes = [];

    /** @var array<string, Route> */
    private array $namedRoutes = [];

    /** @var array<string, true> */
    private array $routeSignatures = [];

    public function add(Route $route): void
    {
        $name = $route->name();
        if ($name !== null && isset($this->namedRoutes[$name])) {
            throw new InvalidArgumentException('Duplicate route name: ' . $name);
        }

        $signature = RoutePrecedence::signature($route);
        if (isset($this->routeSignatures[$signature])) {
            throw new InvalidArgumentException('Duplicate route: '. $route->method() . ' ' . $route->path());
        }

        $this->routes[] = $route;
        $this->routeSignatures[$signature] = true;

        if ($name !== null) {
            $this->namedRoutes[$name] = $route;
        }

        usort($this->routes, RoutePrecedence::compare(...));
    }

    /**
     * @param Closure(RouteGroup): void $register
     * @param list<MiddlewareInterface> $middlewares
     */
    public function group(string $prefix, Closure $register, array $middlewares = [], string $namePrefix = ''): void
    {
        $group = new RouteGroup($this, $prefix, $middlewares, $namePrefix);

        $register($group);
    }

    public function named(string $name): ?Route
    {
        return $this->namedRoutes[$name] ?? null;
    }

    /**
     * @param array<string, string|int> $parameters
     */
    public function url(string $name, array $parameters = []): string
    {
        $route = $this->named($name);
        if ($route === null) {
            throw new InvalidArgumentException('Unknown route name: ' . $name);
        }

        return $route->pattern()->generate($parameters);
    }

    public function match(Request $request): ?Route
    {
        return $this->resolve($request)?->route();
    }

    public function resolve(Request $request): ?RouteMatch
    {
        $method = $request->method();

        $match = $this->resolveForMethod($request, $method);
        if ($match !== null) {
            return $match;
        }

        return match ($method) {
            HttpMethod::HEAD->value => $this->resolveForMethod($request, HttpMethod::GET->value),
            HttpMethod::OPTIONS->value => $this->resolveAutomaticOptions($request),
            default => null
        };
    }

    public function resolveOrFail(Request $request): RouteMatch
    {
        $match = $this->resolve($request);
        if ($match !== null) {
            return $match;
        }

        $allowedMethods = $this->allowedMethods($request->path());
        if ($allowedMethods !== []) {
            throw new MethodNotAllowedException($allowedMethods);
        }

        throw new RouteNotFoundException();
    }

    /**
     * @return list<string>
     */
    public function allowedMethods(string $path): array
    {
        $methods = [];

        foreach ($this->routes as $route) {
            if ($route->matchParameters($path) === null) {
                continue;
            }

            $methods[] = $route->method();
        }

        if (in_array(HttpMethod::GET->value, $methods, true)) {
            $methods[] = HttpMethod::HEAD->value;
        }
        if ($methods !== []) {
            $methods[] = HttpMethod::OPTIONS->value;
        }

        $methods = array_unique($methods);
        sort($methods, SORT_STRING);

        return $methods;
    }

    private function resolveForMethod(Request $request, string $method): ?RouteMatch
    {
        foreach ($this->routes as $route) {
            if ($route->method() !== $method) {
                continue;
            }

            $parameters = $route->matchParameters($request->path());
            if ($parameters === null) {
                continue;
            }

            return new RouteMatch($route, $parameters);
        }

        return null;
    }

    private function resolveAutomaticOptions(Request $request): ?RouteMatch
    {
        $path = $request->path();

        foreach ($this->routes as $route) {
            $parameters = $route->matchParameters($path);
            if ($parameters === null) {
                continue;
            }

            $allow = implode(', ', $this->allowedMethods($path));

            $optionsRoute = new Route(
                HttpMethod::OPTIONS,
                $route->path(),
                static fn (Request $request): Response => Response::noContent()->withHeader('Allow', $allow),
                constraints: $route->constraints()
            );

            return new RouteMatch($optionsRoute, $parameters);
        }

        return null;
    }
}
