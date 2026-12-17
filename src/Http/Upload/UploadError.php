<?php

declare(strict_types=1);

namespace Everfrost\Silverweave\Http\Upload;

enum UploadError: int
{
    case OK = UPLOAD_ERR_OK;
    case INT_SIZE = UPLOAD_ERR_INI_SIZE;
    case FORM_SIZE = UPLOAD_ERR_FORM_SIZE;
    case PARTIAL = UPLOAD_ERR_PARTIAL;
    case NO_FILE = UPLOAD_ERR_NO_FILE;
    case NO_TMP_DIR = UPLOAD_ERR_NO_TMP_DIR;
    case CANT_WRITE = UPLOAD_ERR_CANT_WRITE;
    case EXTENSION = UPLOAD_ERR_EXTENSION;

    public function message(): string
    {
        return match($this) {
            self::OK => 'The file was uploaded successfully.',
            self::INT_SIZE => 'The file exceeds the server size limit.',
            self::FORM_SIZE => 'The file exceeds the form size limit.',
            self::PARTIAL => 'The file was only partially uploaded.',
            self::NO_FILE => 'No file was uploaded.',
            self::NO_TMP_DIR => 'The temporary directory is missing.',
            self::CANT_WRITE => 'The file could not be written to disk.',
            self::EXTENSION => 'A PHP extension stopped the upload.',
        };
    }
}
