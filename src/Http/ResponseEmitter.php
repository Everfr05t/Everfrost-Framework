<?php

declare(strict_types=1);

namespace Everfrost\Framework\Http;

final class ResponseEmitter
{
    public function emit(Response $response): void
    {
        http_response_code($response->status());

        foreach ($response->allHeaderValues() as $name => $values) {
            foreach ($values as $index => $value) {
                $replace = $index === 0 && strcasecmp((string) $name, 'Set-Cookie') !== 0;

                header(sprintf('%s: %s', $name, $value), $replace);
            }
        }
        echo $response->body();
    }
}
