<?php

declare(strict_types=1);

namespace Everfrost\Framework\Http;

final class RequestFactory
{
    public function fromGlobals(): Request
    {
        $method = $this->serverString("REQUEST_METHOD", "GET");
        $requestUri = $this->serverString("REQUEST_URI", "/");
        $path = parse_url($requestUri, PHP_URL_PATH);

        if (!is_string($path) || $path === "") {
            $path = "/";
        }

        return new Request(
            method: $method,
            path: $path,
            query: $this->normalizeInput($_GET),
            body: $this->normalizeInput($_POST),
        );
    }

    private function serverString(string $key, string $default): string
    {
        $value = $_SERVER[$key] ?? null;

        return is_string($value) ? $value : $default;
    }

    /**
     * @param array<array-key, mixed> $input
     *
     * @return array<string, mixed>
     */
    private function normalizeInput(array $input): array
    {
        $normalized = [];

        foreach ($input as $key => $value) {
            $normalized[(string) $key] = $value;
        }

        return $normalized;
    }
}
