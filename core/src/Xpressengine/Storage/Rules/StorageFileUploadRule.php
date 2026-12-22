<?php

namespace Xpressengine\Storage\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Xpressengine\Storage\Exceptions\InvalidFileException;
use Xpressengine\Storage\Storage;

final class StorageFileUploadRule implements ValidationRule
{
    public function __construct(private readonly Storage $storage, private readonly bool $force = false)
    {
    }

    public static function make(bool $force = false): self
    {
        return new self(app('xe.storage'), $force);
    }

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! $value instanceof UploadedFile) {
            $fail('The '.$attribute.' must be a valid uploaded file.');
            return;
        }

        try {
            $this->storage->validateUpload($value, $this->force);
        } catch (InvalidFileException $error) {
            $fail($error->getMessage());
        }
    }
}
