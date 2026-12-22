<?php

namespace Xpressengine\MediaLibrary\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Xpressengine\MediaLibrary\Actions\ValidateUploadAction;

final class MediaLibraryFileUploadRule implements ValidationRule
{
    public function __construct(private readonly ValidateUploadAction $policy)
    {
    }

    public static function make(): self
    {
        return app(self::class);
    }

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! $value instanceof UploadedFile) {
            $fail(xe_trans('xe::msgInvalidUploadedFile'));
            return;
        }

        $failure = $this->policy->validate($value);
        if ($failure !== null) {
            $fail(xe_trans($failure['messageKey'], $failure['parameters']));
        }
    }
}
