<?php

declare(strict_types=1);

namespace Everfrost\Silverweave\Http;

final class ResponseEmitter
{
    public function emit(Response $response, ?Request $request = null): void
    {
        $method = $request?->method();
        if ($method === null) {
            $serverMethod = $_SERVER['REQUEST_METHOD'] ?? null;

            $method = is_string($serverMethod) ? $serverMethod : null;
        }

        $response->validateForEmission($method);
        http_response_code($response->status());

        foreach ($response->allHeaderValues() as $name => $values) {
            foreach ($values as $index => $value) {
                $replace = $index === 0 && strcasecmp((string) $name, 'Set-Cookie') !== 0;

                header(sprintf('%s: %s', $name, $value), $replace);
            }
        }

        http_response_code($response->status());

        if (!$response->allowsBody($method)) {
            return;
        }

        foreach ($response->chunks() as $chunk) {
            echo $chunk;
        }
    }
}
