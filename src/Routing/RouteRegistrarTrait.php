<?php

declare(strict_types=1);

namespace Everfrost\Silverweave\Routing;

use Closure;
use Everfrost\Silverweave\Http\HttpMethod;
use Everfrost\Silverweave\Http\Request;
use Everfrost\Silverweave\Http\Response;
use Everfrost\Silverweave\Middleware\MiddlewareInterface;

trait RouteRegistrarTrait
{
    abstract public function add(Route $route): void;

    /**
     * @param Closure(Request): Response $handler
     * @param list<MiddlewareInterface> $middlewares
     * @param array<string, string> $constraints
     */
    public function register(string|HttpMethod $method, string $path, Closure $handler, array $middlewares = [], array $constraints = [], ?string $name = null): void
    {
        $this->add(new Route($method, $path, $handler, $middlewares, $constraints, $name));
    }

    /**
     * @param Closure(Request): Response $handler
     * @param list<MiddlewareInterface> $middlewares
     * @param array<string, string> $constraints
     */
    public function get(string $path, Closure $handler, array $middlewares = [], array $constraints = [], ?string $name = null): void
    {
        $this->register(HttpMethod::GET, $path, $handler, $middlewares, $constraints, $name);
    }

    /**
     * @param Closure(Request): Response $handler
     * @param list<MiddlewareInterface> $middlewares
     * @param array<string, string> $constraints
     */
    public function post(string $path, Closure $handler, array $middlewares = [], array $constraints = [], ?string $name = null): void
    {
        $this->register(HttpMethod::POST, $path, $handler, $middlewares, $constraints, $name);
    }

    /**
     * @param Closure(Request): Response $handler
     * @param list<MiddlewareInterface> $middlewares
     * @param array<string, string> $constraints
     */
    public function put(string $path, Closure $handler, array $middlewares = [], array $constraints = [], ?string $name = null): void
    {
        $this->register(HttpMethod::PUT, $path, $handler, $middlewares, $constraints, $name);
    }

    /**
     * @param Closure(Request): Response $handler
     * @param list<MiddlewareInterface> $middlewares
     * @param array<string, string> $constraints
     */
    public function patch(string $path, Closure $handler, array $middlewares = [], array $constraints = [], ?string $name = null): void
    {
        $this->register(HttpMethod::PATCH, $path, $handler, $middlewares, $constraints, $name);
    }

    /**
     * @param Closure(Request): Response $handler
     * @param list<MiddlewareInterface> $middlewares
     * @param array<string, string> $constraints
     */
    public function delete(string $path, Closure $handler, array $middlewares = [], array $constraints = [], ?string $name = null): void
    {
        $this->register(HttpMethod::DELETE, $path, $handler, $middlewares, $constraints, $name);
    }

    /**
     * @param Closure(Request): Response $handler
     * @param list<MiddlewareInterface> $middlewares
     * @param array<string, string> $constraints
     */
    public function head(string $path, Closure $handler, array $middlewares = [], array $constraints = [], ?string $name = null): void
    {
        $this->register(HttpMethod::HEAD, $path, $handler, $middlewares, $constraints, $name);
    }

    /**
     * @param Closure(Request): Response $handler
     * @param list<MiddlewareInterface> $middlewares
     * @param array<string, string> $constraints
     */
    public function options(string $path, Closure $handler, array $middlewares = [], array $constraints = [], ?string $name = null): void
    {
        $this->register(HttpMethod::OPTIONS, $path, $handler, $middlewares, $constraints, $name);
    }
}
