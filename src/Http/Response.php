<?php

declare(strict_types=1);

namespace Everfrost\Framework\Http;

use JsonException;

final readonly class Response
{
    private HeaderBag $headers;

    /**
     * @param array<string, string> $headers
     */
    public function __construct(private string $body = '', private int $status = 200, array $headers = [])
    {
        $this->headers = new HeaderBag($headers);
    }

    /**
     * @param array<string, mixed> $data
     *
     * @throws JsonException
     */
    public static function json(array $data, int $status = 200): self
    {
        return new self(
            json_encode($data, JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES),
            $status,
            ['Content-Type' => 'application/json; charset=utf-8']
        );
    }

    public function body(): string
    {
        return $this->body;
    }

    public function status(): int
    {
        return $this->status;
    }

    /**
     * @return array<string, string>
     */
    public function headers(): array
    {
        return $this->headers->all();
    }

    public function header(string $name, ?string $default = null): ?string
    {
        return $this->headers->get($name, $default);
    }

    public function hasHeader(string $name): bool
    {
        return $this->headers->has($name);
    }

    public function withHeader(string $name, string $value): self
    {
        return new self($this->body, $this->status, $this->headers->with($name, $value)->all());
    }

    public function withoutHeader(string $name): self
    {
        return new self($this->body, $this->status, $this->headers->without($name)->all());
    }
}
