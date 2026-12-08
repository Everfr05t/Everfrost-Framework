<?php

declare(strict_types=1);

namespace Everfrost\Framework\Http;

final class ResponseEmitter
{
    public function emit(Response $response): void
    {
        http_response_code($response->status());
        foreach ($response->headers() as $name => $value) {
            header(sprintf('%s: %s', $name, $value));
        }

        echo $response->body();
    }
}
