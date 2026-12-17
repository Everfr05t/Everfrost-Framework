<?php

declare(strict_types=1);

namespace Everfrost\Silverweave\Http\Upload;

use InvalidArgumentException;

final class UploadedFileFactory
{
    /**
     * @param array<array-key, mixed> $files
     *
     * @return array<array-key, list<UploadedFile>>
     */
    public function fromArray(array $files): array
    {
        $normalized = [];

        foreach ($files as $field => $data) {
            if (!is_array($data)) {
                throw new InvalidArgumentException('Invalid uploaded file structure');
            }

            $normalized[$field] = $this->normalizeField($data);
        }

        return $normalized;
    }

    /**
     * @param array<array-key, mixed> $data
     *
     * @return list<UploadedFile>
     */
    private function normalizeField(array $data): array
    {
        $name = $data['name'] ?? null;
        $type = $data['type'] ?? null;
        $temporaryPath = $data['tmp_name'] ?? null;
        $size = $data['size'] ?? null;
        $error = $data['error'] ?? null;

        if (!is_array($name)) {
            return [$this->createFile(
                $name,
                $type,
                $temporaryPath,
                $size,
                $error
            )
            ];
        }
        if (!is_array($type) || !is_array($temporaryPath) || !is_array($size) || !is_array($error)) {
            throw new InvalidArgumentException('Invalid multiple upload structure.');
        }

        $keys = array_keys($name);
        if ($keys !== array_keys($type) || $keys !== array_keys($temporaryPath) || $keys !== array_keys($size)
                || $keys !== array_keys($error)) {
            throw new InvalidArgumentException('Inconsistent multiple upload structure.');
        }

        $files = [];

        foreach ($name as $key => $filename) {
            $files[] = $this->createFile($filename, $type[$key], $temporaryPath[$key], $size[$key], $error[$key]);
        }

        return $files;
    }

    private function createFile(mixed $name, mixed $type, mixed $temporaryPath, mixed $size, mixed $error): UploadedFile
    {
        if (!is_string($name) || !is_string($type) || !is_string($temporaryPath) || !is_int($size) || !is_int($error)) {
            throw new InvalidArgumentException('Invalid uploaded file metadata.');
        }

        $uploadError = UploadError::tryFrom($error);
        if ($uploadError === null) {
            throw new InvalidArgumentException('Unknown upload error code.');
        }

        return new UploadedFile(
            clientFilename: $name,
            clientMediaType: $type,
            temporaryPath: $temporaryPath,
            size: $size,
            error: $uploadError
        );
    }
}
