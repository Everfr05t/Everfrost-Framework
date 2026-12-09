<?php

declare(strict_types=1);

namespace Everfrost\Framework\Http;

use InvalidArgumentException;

final readonly class HeaderBag
{
    /** @var array<string, array{name: string, value: string}> */
    private array $entries;

    /**
     * @param array<string, string> $headers
     */
    public function __construct(array $headers = [])
    {
        $entries = [];

        foreach ($headers as $name => $value) {
            self::validateName($name);
            self::validateValue($value);

            $entries[strtolower($name)] = [
                'name' => $name,
                'value' => $value,
            ];
        }

        $this->entries = $entries;
    }

    public function has(string $name): bool
    {
        return isset($this->entries[strtolower($name)]);
    }

    public function get(string $name, ?string $default = null): ?string
    {
        return $this->entries[strtolower($name)]['value'] ?? $default;
    }

    /**
     * @return array<string, string>
     */
    public function all(): array
    {
        $headers = [];

        foreach ($this->entries as $entry) {
            $headers[$entry['name']] = $entry['value'];
        }

        return $headers;
    }

    public function with(string $name, string $value): self
    {
        $headers = $this->without($name)->all();
        $headers[$name] = $value;

        return new self($headers);
    }

    public function without(string $name): self
    {
        $headers = $this->all();

        foreach ($headers as $headerName => $value) {
            if (strcasecmp($headerName, $name) === 0) {
                unset($headers[$headerName]);
            }
        }

        return new self($headers);
    }

    private static function validateName(string $name): void
    {
        if (preg_match('/\A[!#$%&\'*+.^_`|~0-9A-Za-z-]+\z/', $name) !== 1) {
            throw new InvalidArgumentException('Invalid HTTP header name.');
        }
    }

    private static function validateValue(string $value): void
    {
        if (preg_match('/[\x00-\x08\x0A-\x1F\x7F]/', $value) === 1) {
            throw new InvalidArgumentException('Invalid HTTP header value.');
        }
    }
}
