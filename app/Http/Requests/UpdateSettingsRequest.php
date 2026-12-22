<?php

declare(strict_types=1);

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Xpressengine\Storage\Rules\StorageFileUploadRule;

final class UpdateSettingsRequest extends FormRequest
{
    private const int FAVICON_MAX_KILOBYTES = 9_765;

    public function rules(): array
    {
        return [
            'site_address' => [
                'required',
            ],
            'siteImage' => [
                'nullable',
                'file',
                'image',
                'max:'.self::FAVICON_MAX_KILOBYTES,
                StorageFileUploadRule::make(),
            ],
            'favicon' => $this->hasFile('favicon') ? [
                'file',
                'mimes:ico,png,jpg,jpeg',
                'max:'.self::FAVICON_MAX_KILOBYTES,
                StorageFileUploadRule::make(),
            ] : [
                'sometimes',
            ],
        ];
    }
}
