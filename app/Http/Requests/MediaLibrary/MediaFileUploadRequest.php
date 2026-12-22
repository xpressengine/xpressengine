<?php

declare(strict_types=1);

namespace App\Http\Requests\MediaLibrary;

use Illuminate\Foundation\Http\FormRequest;
use Xpressengine\MediaLibrary\Rules\MediaLibraryFileUploadRule;
use Xpressengine\Storage\Rules\StorageFileUploadRule;

final class MediaFileUploadRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'file' => [
                'required',
                'file',
                StorageFileUploadRule::make(),
                MediaLibraryFileUploadRule::make(),
            ],
        ];
    }
}
