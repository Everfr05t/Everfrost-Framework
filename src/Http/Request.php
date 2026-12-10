<?php

declare(strict_types=1);

namespace Everfrost\Framework\Http;

final readonly class Request
{
    private HeaderBag $headers;

    /**
     * @param array<array-key, mixed> $query
     * @param array<array-key, mixed> $body
     * @param array<string, mixed> $attributes
     * @param array<string, string> $headers
     */
    public function __construct(
        private string|HttpMethod $method,
        private string $path,
        private array $query = [],
        private array $body = [],
        private array $attributes = [],
        array $headers = []
    ) {
        $this->headers = new HeaderBag($headers);
    }

    public function method(): string
    {
        return $this->method instanceof HttpMethod
            ? $this->method->value
            : strtoupper($this->method);
    }

    public function path(): string
    {
        return $this->path;
    }

    public function query(string $key, mixed $default = null): mixed
    {
        return $this->query[$key] ?? $default;
    }

    public function input(string|int $key, mixed $default = null): mixed
    {
        return array_key_exists($key, $this->body) ? $this->body[$key] : $default;
    }

    public function attribute(string $name, mixed $default = null): mixed
    {
        return array_key_exists($name, $this->attributes) ? $this->attributes[$name] : $default;
    }

    public function withAttribute(string $name, mixed $value): self
    {
        $attributes = $this->attributes;
        $attributes[$name] = $value;

        return new self(
            $this->method,
            $this->path,
            $this->query,
            $this->body,
            $attributes,
            headers: $this->headers->all()
        );
    }

    public function bodyField(string $name): mixed
    {
        return $this->body[$name] ?? null;
    }

    public function header(string $name, ?string $default = null): ?string
    {
        return $this->headers->get($name, $default);
    }

    public function hasHeader(string $name): bool
    {
        return $this->headers->has($name);
    }

    /**
     * @return array<string, string>
     */
    public function headers(): array
    {
        return $this->headers->all();
    }

    public function withHeader(string $name, string $value): self
    {
        return new self(
            $this->method,
            $this->path,
            $this->query,
            $this->body,
            $this->attributes,
            $this->headers->with($name, $value)->all()
        );
    }

    public function httpMethod(): ?HttpMethod
    {
        return HttpMethod::tryFrom($this->method());
    }

    public function isMethod(string|HttpMethod $method): bool
    {
        $value = $method instanceof HttpMethod ? $method->value : strtoupper($method);

        return $this->method() === $value;
    }

    public function isSafe(): bool
    {
        return $this->httpMethod()?->isSafe() ?? false;
    }

    public function isIdempotent(): bool
    {
        return $this->httpMethod()?->isIdempotent() ?? false;
    }

    /**
     * @return array<array-key, mixed>
     */
    public function body(): array
    {
        return $this->body;
    }
}
