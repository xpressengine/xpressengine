<?php

namespace Xpressengine\MediaLibrary\Actions;

use Symfony\Component\HttpFoundation\File\UploadedFile;

/** Shared by library writes and form validation. */
final class ValidateUploadAction
{
    public function validate(UploadedFile $file): ?array
    {
        $config = config('xe.media.mediaLibrary');
        $maxSize = $config['max_size'] ?? null;
        if ($maxSize !== null && $maxSize !== '' && $file->getSize() > $maxSize * 1024 * 1024) {
            return [
                'statusCode' => 413,
                'messageKey' => 'xe::msgMaxFileSize',
                'parameters' => ['fileMaxSize' => $maxSize, 'uploadFileName' => e($file->getClientOriginalName())],
            ];
        }

        $blocked = $config['disallow_extensions'] ?? '';
        $extensions = array_map(static fn ($value) => strtolower(trim($value)), explode(',', $blocked));
        if (in_array('*', $extensions, true)
            || in_array(strtolower($file->getClientOriginalExtension()), array_filter($extensions), true)) {
            return [
                'statusCode' => 406,
                'messageKey' => 'xe::msgImpossibleUploadingFiles',
                'parameters' => ['extensions' => $blocked, 'uploadFileName' => e($file->getClientOriginalName())],
            ];
        }

        return null;
    }
}
