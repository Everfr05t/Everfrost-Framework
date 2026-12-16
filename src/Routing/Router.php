<?php

declare(strict_types=1);

namespace Everfrost\Framework\Routing;

use Everfrost\Framework\Http\HttpMethod;
use Everfrost\Framework\Http\Request;
use Everfrost\Framework\Http\Response;
use Everfrost\Framework\Routing\Exception\MethodNotAllowedException;
use Everfrost\Framework\Routing\Exception\RouteNotFoundException;

final class Router
{
    /** @var list<Route> */
    private array $routes = [];

    public function add(Route $route): void
    {
        $this->routes[] = $route;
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
