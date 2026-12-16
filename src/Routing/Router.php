<?php

declare(strict_types=1);

namespace Everfrost\Framework\Routing;

use Everfrost\Framework\Http\Request;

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
}
