<?php

declare(strict_types=1);

namespace Everfrost\Framework\Routing;

use Closure;
use Everfrost\Framework\Http\HttpMethod;
use Everfrost\Framework\Http\Request;
use Everfrost\Framework\Http\Response;
use Everfrost\Framework\Middleware\MiddlewareInterface;
use InvalidArgumentException;

final readonly class Route
{
    private string $method;

    /** @var list<MiddlewareInterface> */
    private array $middlewares;

    /**
     * @param Closure(Request): Response $handler
     * @param list<MiddlewareInterface> $middlewares
     */
    public function __construct(string|HttpMethod $method, private string $path, private Closure $handler, array $middlewares = [])
    {
        $this->method = self::normalizeMethod($method);
        $this->middlewares = $middlewares;

        $this->validate();
    }

    public function method(): string
    {
        return $this->method;
    }

    public function httpMethod(): ?HttpMethod
    {
        return HttpMethod::tryFrom($this->method);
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

    public function matches(string|HttpMethod $method, string $path): bool
    {
        return $this->method() === self::normalizeMethod($method) && $this->path() === $path;
    }

    private static function normalizeMethod(string|HttpMethod $method): string
    {
        return $method instanceof HttpMethod ? $method->value : strtoupper($method);
    }

    private function validate(): void
    {
        if (preg_match('/\A[!#$%&\'*+.^_`|~0-9A-Za-z-]+\z/', $this->method) !== 1) {
            throw new InvalidArgumentException('Invalid route HTTP method.');
        }
        if (!str_starts_with($this->path, '/') || str_contains($this->path, '?')
            || str_contains($this->path, '#') || str_contains($this->path, '\\')
            || preg_match('/[\x00-\x20\x7F]/', $this->path) === 1) {
            throw new InvalidArgumentException('Invalid route path.');
        }
    }
}
