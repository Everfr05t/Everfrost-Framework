<?php

declare(strict_types=1);

namespace Everfrost\Framework\Routing;

use Everfrost\Framework\Http\Request;
use Everfrost\Framework\Routing\Exception\MethodNotAllowedException;
use Everfrost\Framework\Routing\Exception\RouteNotFoundException;

final class Router
{
    /**
     * @var list<Route>
     */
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
        foreach ($this->routes as $route) {
            if ($route->method() !== $request->method()) {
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

        $methods = array_unique($methods);
        sort($methods, SORT_STRING);

        return $methods;
    }
}
