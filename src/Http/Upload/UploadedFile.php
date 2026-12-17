<?php

declare(strict_types=1);

namespace Everfrost\Silverweave\Http\Upload;

use InvalidArgumentException;
use RuntimeException;

final readonly class UploadedFile
{
    public function __construct(
        private string $clientFilename,
        private string $clientMediaType,
        private string $temporaryPath,
        private int $size,
        private UploadError $error
    ) {
        if ($size < 0) {
            throw new InvalidArgumentException('The file size cannot be negative.');
        }
        if ($error === UploadError::OK && $temporaryPath === '') {
            throw new InvalidArgumentException('A succesful upload requires a temporary path.');
        }
    }

    public function clientFileName(): string
    {
        return $this->clientFilename;
    }

    public function clientMediaType(): string
    {
        return $this->clientMediaType;
    }

    public function temporaryPath(): string
    {
        return $this->temporaryPath;
    }

    public function size(): int
    {
        return $this->size;
    }

    public function error(): UploadError
    {
        return $this->error;
    }

    public function isSuccessful(): bool
    {
        return $this->error === UploadError::OK;
    }

    public function isUploadedFile(): bool
    {
        return $this->isSuccessful() && is_uploaded_file($this->temporaryPath);
    }

    public function moveTo(string $destination): void
    {
        if (!$this->isSuccessful()) {
            throw new RuntimeException($this->error->message());
        }
        if (!$this->isUploadedFile()) {
            throw new RuntimeException('The file is not a valid HTTP upload.');
        }
        if ($destination === '') {
            throw new InvalidArgumentException('The destination path cannot be empty.');
        }
        if (file_exists($destination) || is_link($destination)) {
            throw new RuntimeException('The destination already exists');
        }
        if (!move_uploaded_file($this->temporaryPath, $destination)) {
            throw new RuntimeException('Unable to move the uploaded file.');
        }
    }
}
