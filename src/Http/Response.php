<?php

declare(strict_types=1);

namespace Everfrost\Framework\Http;

use Everfrost\Framework\Http\Cookie\Cookie;
use InvalidArgumentException;
use JsonException;

final readonly class Response
{
    private HeaderBag $headers;
    private int $status;

    /**
     * @param array<array-key, string|list<string>> $headers
     */
    public function __construct(private string $body = '', int|HttpStatus $status = HttpStatus::OK, array $headers = [])
    {
        $statusCode = $status instanceof HttpStatus ? $status->value : $status;
        if (!HttpStatus::isValid($statusCode)) {
            throw new InvalidArgumentException('Invalid HTTP status code.');
        }

        $this->status = $statusCode;
        $this->headers = new HeaderBag($headers);
    }

    /**
     * @param array<string, mixed> $data
     *
     * @throws JsonException
     */
    public static function json(array $data, int|HttpStatus $status = HttpStatus::OK): self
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
     * @return array<array-key, string>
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
        return new self($this->body, $this->status, $this->headers->with($name, $value)->allValues());
    }

    public function withoutHeader(string $name): self
    {
        return new self($this->body, $this->status, $this->headers->without($name)->allValues());
    }

    public function httpStatus(): ?HttpStatus
    {
        return HttpStatus::tryFrom($this->status);
    }

    public function isInformational(): bool
    {
        return $this->status < 200;
    }

    public function isSuccessful(): bool
    {
        return $this->status >= 200 && $this->status < 300;
    }

    public function isRedirection(): bool
    {
        return $this->status >= 300 && $this->status < 400;
    }

    public function isClientError(): bool
    {
        return $this->status >= 400 && $this->status < 500;
    }

    public function isServerError(): bool
    {
        return $this->status >= 500;
    }

    public function isError(): bool
    {
        return $this->isClientError() || $this->isServerError();
    }

    /**
     * @return list<string>
     */
    public function headerValues(string $name): array
    {
        return $this->headers->getAll($name);
    }

    /**
     * @return array<array-key, non-empty-list<string>>
     */
    public function allHeaderValues(): array
    {
        return $this->headers->allValues();
    }

    public function withAddedHeader(string $name, string $value): self
    {
        return new self($this->body, $this->status, $this->headers->withAdded($name, $value)->allValues());
    }

    public function withCookie(Cookie $cookie): self
    {
        return $this->withAddedHeader('Set-Cookie', $cookie->toHeader());
    }
}
