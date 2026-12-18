<?php

declare(strict_types=1);

namespace Everfrost\Silverweave\Routing;

use Closure;
use Everfrost\Silverweave\Middleware\MiddlewareInterface;
use InvalidArgumentException;

final readonly class RouteGroup
{
    use RouteRegistrarTrait;

    private string $prefix;

    /**
     * @param list<MiddlewareInterface> $middlewares
     */
    public function __construct(
        private Router $router,
        string $prefix,
        private array $middlewares = [],
        private string $namePrefix = ''
    ) {
        $this->prefix = self::normalizePrefix($prefix);

        self::validateNamePrefix($this->namePrefix);
    }

    public function prefix(): string
    {
        return $this->prefix;
    }

    public function namePrefix(): string
    {
        return $this->namePrefix;
    }

    /**
     * @return list<MiddlewareInterface>
     */
    public function middlewares(): array
    {
        return $this->middlewares;
    }

    public function add(Route $route): void
    {
        $name = $route->name();
        if ($name !== null) {
            $name = self::joinNames($this->namePrefix, $name);
        }

        $this->router->add(
            new Route(
                $route->method(),
                self::joinPaths($this->prefix, $route->path()),
                $route->handler(),
                array_merge($this->middlewares, $route->middlewares()),
                $route->constraints(),
                $name
            )
        );
    }

    /**
     * @param Closure(RouteGroup): void $register
     * @param list<MiddlewareInterface> $middlewares
     */
    public function group(string $prefix, Closure $register, array $middlewares = [], string $namePrefix = ''): void
    {
        $prefix = self::normalizePrefix($prefix);
        self::validateNamePrefix($namePrefix);

        $group = new self($this->router, self::joinPaths($this->prefix, $prefix), array_merge($this->middlewares, $middlewares), self::joinNames($this->namePrefix, $namePrefix));

        $register($group);
    }

    private static function normalizePrefix(string $prefix): string
    {
        $pattern = new RoutePattern($prefix);
        if ($pattern->isDynamic() || str_contains($prefix, '//')) {
            throw new InvalidArgumentException('Invalid route group prefix.');
        }

        return $prefix === '/' ? '/' : rtrim($prefix, '/');
    }

    private static function validateNamePrefix(string $prefix): void
    {
        if ($prefix !== '' && preg_match('~\A[A-Za-z_][A-Za-z-0-9_-]*(?:[.][A-Za-z_][A-Za-z0-9_-]*)*\z~', $prefix) !== 1) {
            throw new InvalidArgumentException('Invalid route group name prefix.');
        }
    }

    private static function joinPaths(string $prefix, string $path): string
    {
        if ($prefix === '/') {
            return $path;
        }
        if ($path === '/') {
            return $prefix;
        }

        return $prefix . $path;
    }

    private static function joinNames(string $prefix, string $name): string
    {
        if ($prefix === '') {
            return $name;
        }
        if ($name === '') {
            return $prefix;
        }

        return $prefix . '.' . $name;
    }
}
