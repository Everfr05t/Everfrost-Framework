<?php

declare(strict_types=1);

namespace Everfrost\Silverweave\Http;

use InvalidArgumentException;

final readonly class HeaderBag
{
    /** @var array<array-key, array{name: string, values: non-empty-list<string>}> */
    private array $entries;

    /**
     * @param array<array-key, string|list<string>> $headers
     */
    public function __construct(array $headers = [])
    {
        $entries = [];

        foreach ($headers as $name => $values) {
            $name = (string) $name;
            self::validateName($name);

            $values = is_string($values) ? [$values] : $values;
            if ($values === []) {
                throw new InvalidArgumentException('HTTP headers must contain at least one value.');
            }

            foreach ($values as $value) {
                self::validateValue($value);
            }

            $entries[strtolower($name)] = ['name' => $name, 'values' => $values];
        }

        $this->entries = $entries;
    }

    public function has(string $name): bool
    {
        return isset($this->entries[strtolower($name)]);
    }

    public function get(string $name, ?string $default = null): ?string
    {
        return $this->entries[strtolower($name)]['values'][0] ?? $default;
    }

    /**
     * @return list<string>
     */
    public function getAll(string $name): array
    {
        return $this->entries[strtolower($name)]['values'] ?? [];
    }

    /**
     * @return array<array-key, string>
     */
    public function all(): array
    {
        $headers = [];

        foreach ($this->entries as $entry) {
            $headers[$entry['name']] = $entry['values'][0];
        }

        return $headers;
    }

    /**
     * @return array<array-key, non-empty-list<string>>
     */
    public function allValues(): array
    {
        $headers = [];

        foreach ($this->entries as $entry) {
            $headers[$entry['name']] = $entry['values'];
        }

        return $headers;
    }

    public function with(string $name, string $value): self
    {
        return $this->withValues($name, [$value]);
    }

    public function withAdded(string $name, string $value): self
    {
        return $this->withValues($name, [...$this->getAll($name), $value]);
    }

    /**
     * @param non-empty-list<string> $values
     */
    private function withValues(string $name, array $values): self
    {
        $headers = $this->without($name)->allValues();
        $headers[$name] = $values;

        return new self($headers);
    }

    public function without(string $name): self
    {
        $headers = $this->allValues();

        foreach (array_keys($headers) as $headerName) {
            if (strcasecmp((string) $headerName, $name) === 0) {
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
