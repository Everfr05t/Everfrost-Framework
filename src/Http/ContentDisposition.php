<?php

declare(strict_types=1);

namespace Everfrost\Silverweave\Http;

use InvalidArgumentException;

final class ContentDisposition
{
    public static function attachment(string $filename): string
    {
        return self::build('attachment', $filename);
    }

    public static function inline(string $filename): string
    {
        return self::build('inline', $filename);
    }

    private static function build(string $type, string $filename): string
    {
        self::validateFilename($filename);

        $fallback = preg_replace('/[^A-Za-z0-9._ -]+/u', '_', $filename) ?? 'download';
        $fallback = trim($fallback, ' .');
        if ($fallback === '') {
            $fallback = 'download';
        }

        return sprintf('%s; filename="%s"; filename*=UTF-8\'\'%s', $type, $fallback, rawurlencode($filename));
    }

    private static function validateFilename(string $filename): void
    {
        if (trim($filename, ' .') === '' || str_contains($filename, '/') || str_contains($filename, '\\')
            || preg_match('//u', $filename) !== 1 || preg_match('/\p{C}/u', $filename) === 1) {
            throw new InvalidArgumentException('Invalid download filename.');
        }
    }
}
