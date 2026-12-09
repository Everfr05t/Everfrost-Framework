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
            headers: $this->extractHeaders(),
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

    /**
     * @return array<string, string>
     */
    private function extractHeaders(): array
    {
        $headers = [];

        foreach ($_SERVER as $key => $value) {
            if (!is_string($value)) {
                continue;
            }

            if ($key === 'HTTP_PROXY') {
                continue;
            }

            if (str_starts_with($key, 'HTTP_')) {
                $name = strtolower(str_replace('_', '-', substr($key, 5)));

                $headers[$name] = $value;
            }
        }

        foreach (['CONTENT_TYPE', 'CONTENT_LENGTH'] as $key) {
            $value = $_SERVER[$key] ?? null;

            if (is_string($value)) {
                $name = strtolower(str_replace('_', '-', $key));
                $headers[$name] = $value;
            }
        }

        return $headers;
    }
}
