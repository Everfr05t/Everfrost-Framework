<?php

declare(strict_types=1);

namespace Everfrost\Framework\Routing;

use Closure;
use Everfrost\Framework\Http\Request;
use Everfrost\Framework\Http\Response;
use Everfrost\Framework\Middleware\MiddlewareInterface;

final readonly class Route
{
    /** @var list<MiddlewareInterface> */
    private array $middlewares;

    /**
     * @param Closure(Request): Response $handler
     * @param list<MiddlewareInterface> $middlewares
     */
    public function __construct(private string $method, private string $path, private Closure $handler, array $middlewares = [])
    {
        $this->middlewares = $middlewares;
    }

    public function method(): string
    {
        return strtoupper($this->method);
    }

    public function path(): string
    {
        return $this->path;
    }

    /**
     * @return Closure(Request): Response
     */
    public function handler(): Closure
    {
        return $this->handler;
    }

    /**
     * @return list<MiddlewareInterface>
     */
    public function middlewares(): array
    {
        return $this->middlewares;
    }

    public function matches(string $method, string $path): bool
    {
        return $this->method() === strtoupper($method) && $this->path() === $path;
    }
}
