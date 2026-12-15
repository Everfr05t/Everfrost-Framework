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
        foreach ($this->routes as $route) {
            if ($route->matches($request->method(), $request->path())) {
                return $route;
            }
        }
        return null;
    }
}
