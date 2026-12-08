<?php

declare(strict_types=1);

namespace Everfrost\Framework\Http;

use JsonException;

final readonly class Response
{
    /**
     * @param array<string, string> $headers
     */
    public function __construct(private string $body = '', private int $status = 200, private array $headers = [])
    {
    }

    /**
     * @param array<string, mixed> $data
     *
     * @throws JsonException
     */
    public static function json(array $data, int $status = 200): self
    {
        return new self(json_encode($data, JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES), $status, ['Content-Type' => 'application/json; charset=utf-8']);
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
        return $this->headers;
    }
}
