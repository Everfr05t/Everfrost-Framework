<?php

declare(strict_types=1);

namespace Everfrost\Silverweave\Http;

enum HttpMethod: string
{
    case GET = 'GET';
    case HEAD = 'HEAD';
    case POST = 'POST';
    case PUT = 'PUT';
    case PATCH = 'PATCH';
    case DELETE = 'DELETE';
    case OPTIONS = 'OPTIONS';
    case CONNECT = 'CONNECT';
    case TRACE = 'TRACE';

    public function isSafe(): bool
    {
        return match($this) {
            self::GET,
            self::HEAD,
            self::OPTIONS,
            self::TRACE => true,
            default => false,
        };
    }

    public function isIdempotent(): bool
    {
        return $this->isSafe() || match ($this) {
            self::PUT,
            self::DELETE => true,
            default => false,
        };
    }
}
